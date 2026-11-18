"use client";
import { useEffect, useMemo, useState } from "react";
import { useParams } from "next/navigation";
import { createClient } from "@/lib/supabase/client";
import * as XLSX from "xlsx";
import { Plus, Trash2, Download, Printer, Layers, List } from "lucide-react";
import { useI18n } from "@/lib/i18n/context";

type Line = { id: string; name: string; department: string | null; above_below: string; estimated: number; actual: number };

const CATEGORIES = ["Cast", "Crew", "Camera", "Lighting & Grip", "Sound", "Art / Set", "Wardrobe", "Hair & Makeup", "Locations", "Transport", "Catering", "Post", "Equipment", "Insurance", "Contingency", "Other"];
const num = (n: number) => (n || 0).toLocaleString("en-US", { maximumFractionDigits: 0 });

export default function BudgetPage() {
  const { projectId } = useParams<{ projectId: string }>();
  const supabase = createClient();
  const { t } = useI18n();
  const [lines, setLines] = useState<Line[]>([]);
  const [tab, setTab] = useState<"standard" | "indie">("standard");
  const [title, setTitle] = useState("Project");

  async function load() {
    const [{ data }, { data: pr }] = await Promise.all([
      supabase.from("majarra_budget").select("id,name,department,above_below,estimated,actual").eq("project_id", projectId).order("created_at", { ascending: true }),
      supabase.from("majarra_projects").select("title").eq("id", projectId).single(),
    ]);
    setLines((data as Line[]) ?? []);
    if (pr?.title) setTitle(pr.title);
  }
  useEffect(() => { load(); }, [projectId]);

  function patch(id: string, fields: Partial<Line>) {
    setLines((ls) => ls.map((l) => l.id === id ? { ...l, ...fields } : l));
    supabase.from("majarra_budget").update(fields).eq("id", id).then(({ error }) => { if (error) console.error(error.message); });
  }
  async function addLine(section: "atl" | "btl") {
    const { data } = await supabase.from("majarra_budget")
      .insert({ project_id: projectId, name: "", department: null, above_below: section, estimated: 0, actual: 0 })
      .select("id,name,department,above_below,estimated,actual").single();
    if (data) setLines((ls) => [...ls, data as Line]);
  }
  async function del(id: string) {
    await supabase.from("majarra_budget").delete().eq("id", id);
    setLines((ls) => ls.filter((l) => l.id !== id));
  }

  const totals = useMemo(() => {
    const est = lines.reduce((a, l) => a + (l.estimated || 0), 0);
    const act = lines.reduce((a, l) => a + (l.actual || 0), 0);
    const atlEst = lines.filter((l) => l.above_below === "atl").reduce((a, l) => a + (l.estimated || 0), 0);
    const btlEst = lines.filter((l) => l.above_below !== "atl").reduce((a, l) => a + (l.estimated || 0), 0);
    return { est, act, variance: act - est, atlEst, btlEst };
  }, [lines]);

  function exportXlsx() {
    const rows = lines.map((l) => ({ Section: l.above_below === "atl" ? "Above the Line" : "Below the Line", Item: l.name, Category: l.department ?? "", Estimated: l.estimated || 0, Actual: l.actual || 0, Variance: (l.actual || 0) - (l.estimated || 0) }));
    const ws = XLSX.utils.json_to_sheet(rows.length ? rows : [{ Section: "", Item: "", Category: "", Estimated: "", Actual: "", Variance: "" }]);
    ws["!cols"] = [{ wch: 18 }, { wch: 30 }, { wch: 18 }, { wch: 12 }, { wch: 12 }, { wch: 12 }];
    const wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, "Budget");
    XLSX.writeFile(wb, `${title.replace(/[^a-zA-Z0-9؀-ۿ]+/g, "_")}_budget.xlsx`);
  }
  function printBudget() {
    const esc = (s: string) => (s ?? "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
    const sec = (label: string, ls: Line[]) => {
      if (!ls.length) return "";
      const rows = ls.map((l) => { const v = (l.actual || 0) - (l.estimated || 0); return `<tr><td>${esc(l.name)}</td><td>${esc(l.department ?? "")}</td><td class=n>${num(l.estimated)}</td><td class=n>${num(l.actual)}</td><td class=n>${v ? (v > 0 ? "+" : "") + num(v) : "—"}</td></tr>`; }).join("");
      const e = ls.reduce((a, l) => a + (l.estimated || 0), 0), a2 = ls.reduce((x, l) => x + (l.actual || 0), 0);
      return `<h2>${esc(label)}</h2><table><thead><tr><th>Item</th><th>Category</th><th class=n>Estimated</th><th class=n>Actual</th><th class=n>Variance</th></tr></thead><tbody>${rows}<tr class=tot><td colspan=2>Subtotal</td><td class=n>${num(e)}</td><td class=n>${num(a2)}</td><td class=n>${num(a2 - e)}</td></tr></tbody></table>`;
    };
    const standard = tab === "standard";
    const body = standard
      ? sec("Above the Line", lines.filter((l) => l.above_below === "atl")) + sec("Below the Line", lines.filter((l) => l.above_below !== "atl"))
      : sec("Budget", lines);
    const html = `<!doctype html><html><head><meta charset="utf-8"><title>${esc(title)} — Budget</title>
      <style>@page{size:A4;margin:0.7in;}*{box-sizing:border-box;}body{font-family:"Helvetica Neue",Arial,sans-serif;color:#131a28;}
      h1{font-size:18pt;border-bottom:2px solid #6b93c9;padding-bottom:8px;}h2{font-size:10pt;text-transform:uppercase;letter-spacing:.1em;color:#3a5d8c;margin:16px 0 4px;}
      table{width:100%;border-collapse:collapse;margin-bottom:6px;}th{font-size:8pt;text-transform:uppercase;color:#999;text-align:left;border-bottom:1px solid #ccc;padding:4px 6px;}
      td{font-size:9.5pt;border-bottom:1px solid #eee;padding:5px 6px;}.n{text-align:right;font-variant-numeric:tabular-nums;}.tot td{font-weight:700;border-top:1px solid #ccc;}
      .grand{margin-top:14px;font-size:12pt;font-weight:700;text-align:right;}</style></head><body>
      <h1>${esc(title)} — Budget</h1>${body}
      <div class="grand">Total Estimated: ${num(totals.est)} &nbsp;·&nbsp; Actual: ${num(totals.act)} &nbsp;·&nbsp; Variance: ${num(totals.variance)}</div>
      <script>window.onload=function(){window.focus();window.print();}</script></body></html>`;
    const w = window.open("", "_blank", "width=900,height=1000");
    if (!w) { alert("Allow pop-ups to print."); return; }
    w.document.open(); w.document.write(html); w.document.close();
  }

  const inp = (extra?: React.CSSProperties): React.CSSProperties => ({ background: "transparent", border: "1px solid transparent", borderRadius: 4, padding: "5px 7px", fontSize: 12, color: "var(--c-e6ebf5)", outline: "none", fontFamily: "DM Sans, sans-serif", ...extra });

  function Row({ l }: { l: Line }) {
    const v = (l.actual || 0) - (l.estimated || 0);
    return (
      <div style={{ display: "flex", alignItems: "center", gap: 8, padding: "4px 12px", borderBottom: "1px solid var(--c-121824)" }}>
        <input defaultValue={l.name} key={`n${l.id}`} onBlur={(e) => patch(l.id, { name: e.target.value })} placeholder={t("bdLineItem")} style={{ ...inp(), flex: 1, borderColor: "var(--c-1d2740)" }} />
        <select value={l.department ?? ""} onChange={(e) => patch(l.id, { department: e.target.value || null })} style={{ ...inp({ width: 150, borderColor: "var(--c-1d2740)" }), fontFamily: "DM Mono, monospace", fontSize: 11, color: "var(--c-7e8aa6)" }}>
          <option value="">—</option>
          {CATEGORIES.map((c) => <option key={c}>{c}</option>)}
        </select>
        <input defaultValue={l.estimated || ""} key={`e${l.id}`} type="number" onBlur={(e) => patch(l.id, { estimated: parseFloat(e.target.value) || 0 })} placeholder="0" style={{ ...inp({ width: 90, textAlign: "right", borderColor: "var(--c-1d2740)" }), fontFamily: "DM Mono, monospace" }} />
        <input defaultValue={l.actual || ""} key={`a${l.id}`} type="number" onBlur={(e) => patch(l.id, { actual: parseFloat(e.target.value) || 0 })} placeholder="0" style={{ ...inp({ width: 90, textAlign: "right", borderColor: "var(--c-1d2740)" }), fontFamily: "DM Mono, monospace" }} />
        <div style={{ width: 80, textAlign: "right", fontSize: 11, fontFamily: "DM Mono, monospace", color: v > 0 ? "var(--c-e86a6a)" : v < 0 ? "var(--c-6aaa6a)" : "var(--c-586b8a)" }}>{v ? (v > 0 ? "+" : "") + num(v) : "—"}</div>
        <button onClick={() => del(l.id)} style={{ background: "transparent", border: "none", color: "var(--c-2d3b57)", cursor: "pointer", width: 20 }} onMouseEnter={(e) => (e.currentTarget.style.color = "var(--c-e86a6a)")} onMouseLeave={(e) => (e.currentTarget.style.color = "var(--c-2d3b57)")}><Trash2 size={13} /></button>
      </div>
    );
  }

  function Header() {
    return (
      <div style={{ display: "flex", alignItems: "center", gap: 8, padding: "6px 12px", background: "var(--c-0c111b)", borderBottom: "1px solid var(--c-141b2b)" }}>
        {[[t("bdItem"), null], [t("bdCategory"), 150], [t("bdEstimated"), 90], [t("bdActual"), 90], [t("bdVariance"), 80], ["", 20]].map(([h, w], i) => (
          <span key={i} style={{ fontSize: 9, fontFamily: "DM Mono, monospace", color: "var(--c-364563)", textTransform: "uppercase", letterSpacing: ".1em", ...(w ? { width: w as number, flexShrink: 0, textAlign: i >= 2 && i <= 4 ? "right" as const : "left" as const } : { flex: 1 }) }}>{h}</span>
        ))}
      </div>
    );
  }

  function Section({ label, section }: { label: string; section: "atl" | "btl" }) {
    const ls = lines.filter((l) => section === "atl" ? l.above_below === "atl" : l.above_below !== "atl");
    const e = ls.reduce((a, l) => a + (l.estimated || 0), 0), a = ls.reduce((x, l) => x + (l.actual || 0), 0);
    return (
      <div style={{ background: "var(--c-0f1521)", border: "1px solid var(--c-1d2740)", borderRadius: 10, overflow: "hidden", marginBottom: 16 }}>
        <div style={{ display: "flex", alignItems: "center", gap: 10, padding: "10px 14px", background: "var(--c-121824)", borderBottom: "1px solid var(--c-182032)" }}>
          <span style={{ fontSize: 11, fontWeight: 600, color: "var(--c-aab4cc)", fontFamily: "DM Mono, monospace", textTransform: "uppercase", letterSpacing: ".06em", flex: 1 }}>{label}</span>
          <span style={{ fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)" }}>{t("bdEstShort")} {num(e)} · {t("bdActShort")} {num(a)}</span>
        </div>
        <Header />
        {ls.map((l) => <Row key={l.id} l={l} />)}
        <div onClick={() => addLine(section)} style={{ display: "flex", alignItems: "center", gap: 6, padding: "8px 14px", fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-3d4c66)", cursor: "pointer" }}
          onMouseEnter={(e) => (e.currentTarget.style.color = "var(--c-7e8aa6)")} onMouseLeave={(e) => (e.currentTarget.style.color = "var(--c-3d4c66)")}><Plus size={12} /> {t("bdAddLine")}</div>
      </div>
    );
  }

  return (
    <div style={{ display: "flex", flexDirection: "column", height: "100%", background: "var(--c-0a0e17)" }}>
      {/* Topbar */}
      <div style={{ height: 48, background: "var(--c-0e131f)", borderBottom: "1px solid var(--c-182032)", display: "flex", alignItems: "center", padding: "0 16px", gap: 10, flexShrink: 0 }}>
        <div style={{ fontFamily: "Anton, sans-serif", fontSize: 17, letterSpacing: ".06em", color: "var(--c-e6ebf5)", flex: 1 }}>{t("budget")}</div>
        <button onClick={printBudget} disabled={!lines.length} style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "5px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)", cursor: lines.length ? "pointer" : "not-allowed", opacity: lines.length ? 1 : 0.4, display: "flex", alignItems: "center", gap: 5 }}><Printer size={12} /> {t("cPrint")}</button>
        <button onClick={exportXlsx} disabled={!lines.length} style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "5px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)", cursor: lines.length ? "pointer" : "not-allowed", opacity: lines.length ? 1 : 0.4, display: "flex", alignItems: "center", gap: 5 }}><Download size={12} /> {t("cExport")}</button>
      </div>

      {/* Toolbar: tabs */}
      <div style={{ height: 40, background: "var(--c-0e131f)", borderBottom: "1px solid var(--c-182032)", display: "flex", alignItems: "center", padding: "0 16px", gap: 4, flexShrink: 0 }}>
        {([["standard", Layers, t("bdStandard")], ["indie", List, t("bdIndie")]] as const).map(([tk, Icon, label]) => (
          <button key={tk} onClick={() => setTab(tk)} style={{ display: "flex", alignItems: "center", gap: 6, padding: "5px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", color: tab === tk ? "var(--c-aab4cc)" : "var(--c-586b8a)", cursor: "pointer", borderRadius: 5, border: `1px solid ${tab === tk ? "var(--c-233149)" : "transparent"}`, background: tab === tk ? "var(--c-182032)" : "transparent" }}>
            <Icon size={13} /> {label}
          </button>
        ))}
      </div>

      {/* Summary */}
      <div style={{ display: "flex", gap: 12, padding: "14px 16px", flexShrink: 0 }}>
        {[
          { label: t("bdTotalEst"), value: num(totals.est), color: "var(--c-e6ebf5)" },
          { label: t("bdTotalAct"), value: num(totals.act), color: "var(--c-6b93c9)" },
          { label: t("bdVariance"), value: (totals.variance >= 0 ? "+" : "") + num(totals.variance), color: totals.variance > 0 ? "var(--c-e86a6a)" : totals.variance < 0 ? "var(--c-6aaa6a)" : "var(--c-7e8aa6)" },
        ].map((s) => (
          <div key={s.label} style={{ flex: 1, background: "var(--c-0f1521)", border: "1px solid var(--c-1d2740)", borderRadius: 10, padding: "12px 16px" }}>
            <div style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-586b8a)", textTransform: "uppercase", letterSpacing: ".08em", marginBottom: 6 }}>{s.label}</div>
            <div style={{ fontFamily: "Anton, sans-serif", fontSize: 24, letterSpacing: ".03em", color: s.color }}>{s.value}</div>
          </div>
        ))}
      </div>

      {/* Body */}
      <div style={{ flex: 1, overflowY: "auto", padding: "0 16px 16px" }}>
        {tab === "standard" ? (
          <>
            <Section label={t("bdATL")} section="atl" />
            <Section label={t("bdBTL")} section="btl" />
          </>
        ) : (
          <div style={{ background: "var(--c-0f1521)", border: "1px solid var(--c-1d2740)", borderRadius: 10, overflow: "hidden" }}>
            <Header />
            {lines.map((l) => <Row key={l.id} l={l} />)}
            <div onClick={() => addLine("btl")} style={{ display: "flex", alignItems: "center", gap: 6, padding: "8px 14px", fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-3d4c66)", cursor: "pointer" }}
              onMouseEnter={(e) => (e.currentTarget.style.color = "var(--c-7e8aa6)")} onMouseLeave={(e) => (e.currentTarget.style.color = "var(--c-3d4c66)")}><Plus size={12} /> {t("bdAddLine")}</div>
            {lines.length === 0 && <p style={{ padding: "20px 14px", fontSize: 12, color: "var(--c-586b8a)", fontFamily: "DM Mono, monospace" }}>{t("bdNoLines")}</p>}
          </div>
        )}
      </div>

      {/* Status bar */}
      <div style={{ height: 32, background: "var(--c-121824)", borderTop: "1px solid var(--c-293550)", display: "flex", alignItems: "center", padding: "0 16px", flexShrink: 0 }}>
        {[`${lines.length} ${t("bdLines")}`, `ATL ${num(totals.atlEst)}`, `BTL ${num(totals.btlEst)}`].map((l, i) => (
          <div key={i} style={{ fontSize: 11, color: "var(--c-7e8aa6)", fontFamily: "DM Mono, monospace", padding: "0 12px", borderRight: "1px solid var(--c-233149)", height: "100%", display: "flex", alignItems: "center", whiteSpace: "nowrap" }}>{l}</div>
        ))}
      </div>
    </div>
  );
}
