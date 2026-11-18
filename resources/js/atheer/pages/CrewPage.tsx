"use client";
import { useEffect, useMemo, useState } from "react";
import { useParams } from "next/navigation";
import { createClient } from "@/lib/supabase/client";
import * as XLSX from "xlsx";
import { Plus, X, Mail, Phone, Search, Download, Printer, ShieldAlert } from "lucide-react";
import { useI18n } from "@/lib/i18n/context";

type Member = {
  id: string; name: string; name_ar: string | null; role: string | null; department: string | null;
  email: string | null; phone: string | null; status: string | null;
  emergency_contact: string | null; notes: string | null;
};

// Departments in call-sheet order, each with standard positions
const DEPARTMENTS: { name: string; color: string; roles: string[] }[] = [
  { name: "Production",      color: "var(--c-6b93c9)", roles: ["Producer", "Line Producer", "Production Manager", "Production Coordinator", "Production Assistant"] },
  { name: "Direction",       color: "var(--c-e8a86a)", roles: ["Director", "1st AD", "2nd AD", "Script Supervisor"] },
  { name: "Camera",          color: "var(--c-a06ae8)", roles: ["Director of Photography", "Camera Operator", "1st AC", "2nd AC", "DIT", "Stills Photographer"] },
  { name: "Grip & Electric", color: "var(--c-6b9ae8)", roles: ["Gaffer", "Best Boy Electric", "Key Grip", "Grip"] },
  { name: "Sound",           color: "var(--c-6aaa6a)", roles: ["Production Sound Mixer", "Boom Operator"] },
  { name: "Art",             color: "var(--c-e8886a)", roles: ["Production Designer", "Art Director", "Set Decorator", "Props Master"] },
  { name: "Wardrobe",        color: "var(--c-6ae8b0)", roles: ["Costume Designer", "Wardrobe Supervisor"] },
  { name: "Hair & Makeup",   color: "var(--c-6ac8e8)", roles: ["Hair & Makeup Artist", "Key Makeup", "Key Hair"] },
  { name: "Locations",       color: "var(--c-e8c86a)", roles: ["Location Manager", "Location Scout"] },
  { name: "Transport",       color: "var(--c-b0a86a)", roles: ["Transport Captain", "Driver"] },
  { name: "Post",            color: "var(--c-c86ae8)", roles: ["Editor", "Colorist", "Sound Designer", "Composer"] },
  { name: "Catering",        color: "var(--c-e86ab0)", roles: ["Catering"] },
  { name: "Other",           color: "var(--c-7e8aa6)", roles: [] },
];
const DEPT_ORDER = DEPARTMENTS.map((d) => d.name);
const deptColor = (name: string | null) => DEPARTMENTS.find((d) => d.name === name)?.color ?? "var(--c-7e8aa6)";
const rolesFor = (name: string) => DEPARTMENTS.find((d) => d.name === name)?.roles ?? [];

const STATUS = [
  { key: "confirmed", labelKey: "cConfirmed", color: "var(--c-6aaa6a)" },
  { key: "pending",   labelKey: "cPending",   color: "var(--c-6b93c9)" },
  { key: "declined",  labelKey: "cDeclined",  color: "var(--c-e86a6a)" },
] as const;
const stat = (k: string | null) => STATUS.find((s) => s.key === k) ?? STATUS[0];

const empty = { name: "", name_ar: "", department: "Production", role: "", roleCustom: "", email: "", phone: "", status: "confirmed", emergency_contact: "", notes: "" };

export default function CrewPage() {
  const { projectId } = useParams<{ projectId: string }>();
  const supabase = createClient();
  const { t } = useI18n();
  const [crew, setCrew] = useState<Member[]>([]);
  const [projectTitle, setProjectTitle] = useState("Crew");
  const [selectedId, setSelectedId] = useState<string | null>(null);
  const [addOpen, setAddOpen] = useState(false);
  const [form, setForm] = useState(empty);
  const [search, setSearch] = useState("");
  const [deptFilter, setDeptFilter] = useState("All");
  const [loading, setLoading] = useState(false);

  async function load() {
    const [{ data }, { data: proj }] = await Promise.all([
      supabase.from("majarra_crew").select("*").eq("project_id", projectId).neq("department", "Cast"),
      supabase.from("majarra_projects").select("title").eq("id", projectId).single(),
    ]);
    setCrew((data as Member[]) ?? []);
    if (proj?.title) setProjectTitle(proj.title);
  }
  useEffect(() => { load(); }, [projectId]);

  const selected = crew.find((m) => m.id === selectedId) || null;

  function patch(id: string, fields: Partial<Member>) {
    setCrew((cs) => cs.map((m) => m.id === id ? { ...m, ...fields } : m));
    supabase.from("majarra_crew").update(fields).eq("id", id).then(({ error }) => {
      if (error) alert("Save failed: " + error.message);
    });
  }

  async function save(e: React.FormEvent) {
    e.preventDefault(); setLoading(true);
    const role = form.role === "__custom__" ? form.roleCustom.trim() : form.role;
    const { error } = await supabase.from("majarra_crew").insert({
      project_id: projectId, name: form.name, name_ar: form.name_ar || null,
      department: form.department, role: role || null, email: form.email || null,
      phone: form.phone || null, status: form.status, emergency_contact: form.emergency_contact || null, notes: form.notes || null,
    });
    setLoading(false);
    if (error) { alert("Could not add: " + error.message); return; }
    setAddOpen(false); setForm(empty); load();
  }

  async function del(id: string) {
    await supabase.from("majarra_crew").delete().eq("id", id);
    if (selectedId === id) setSelectedId(null);
    load();
  }

  const filtered = crew.filter((m) => {
    const ms = !search || m.name.toLowerCase().includes(search.toLowerCase()) || (m.role ?? "").toLowerCase().includes(search.toLowerCase());
    const md = deptFilter === "All" || m.department === deptFilter;
    return ms && md;
  });
  const byDept = useMemo(() => {
    const groups: Record<string, Member[]> = {};
    filtered.forEach((m) => { const d = m.department ?? "Other"; (groups[d] ??= []).push(m); });
    return DEPT_ORDER.filter((d) => groups[d]?.length).map((d) => ({ dept: d, members: groups[d] }));
  }, [filtered]);

  const initials = (n: string) => n.split(" ").map((w) => w[0]).join("").toUpperCase().slice(0, 2);
  const confirmed = crew.filter((m) => (m.status ?? "confirmed") === "confirmed").length;

  function exportXlsx() {
    const rows = [...crew].sort((a, b) => DEPT_ORDER.indexOf(a.department ?? "Other") - DEPT_ORDER.indexOf(b.department ?? "Other"))
      .map((m) => ({ Department: m.department, Name: m.name, Role: m.role, Phone: m.phone, Email: m.email, "Emergency Contact": m.emergency_contact, Status: t(stat(m.status).labelKey), Notes: m.notes }));
    const ws = XLSX.utils.json_to_sheet(rows.length ? rows : [{ Department: "", Name: "", Role: "", Phone: "", Email: "", "Emergency Contact": "", Status: "", Notes: "" }]);
    ws["!cols"] = [{ wch: 16 }, { wch: 22 }, { wch: 22 }, { wch: 18 }, { wch: 24 }, { wch: 22 }, { wch: 12 }, { wch: 24 }];
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Crew");
    XLSX.writeFile(wb, `${projectTitle.replace(/[^a-zA-Z0-9؀-ۿ]+/g, "_")}_crew.xlsx`);
  }

  function printContactSheet() {
    const esc = (s: string) => (s ?? "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
    const sections = byDept.map(({ dept, members }) => `
      <h2>${esc(dept)}</h2>
      <table>
        <thead><tr><th>Name</th><th>Role</th><th>Phone</th><th>Email</th><th>Emergency</th></tr></thead>
        <tbody>${members.map((m) => `<tr><td>${esc(m.name)}</td><td>${esc(m.role ?? "")}</td><td>${esc(m.phone ?? "")}</td><td>${esc(m.email ?? "")}</td><td>${esc(m.emergency_contact ?? "")}</td></tr>`).join("")}</tbody>
      </table>`).join("");
    const html = `<!doctype html><html><head><meta charset="utf-8"><title>${esc(projectTitle)} — Crew</title>
      <style>
        @page{size:A4;margin:0.7in;} *{box-sizing:border-box;} body{font-family:"Helvetica Neue",Arial,sans-serif;color:#131a28;}
        h1{font-size:18pt;border-bottom:2px solid #6b93c9;padding-bottom:8px;margin:0 0 14px;}
        h2{font-size:10pt;text-transform:uppercase;letter-spacing:.12em;color:#3a5d8c;margin:16px 0 4px;}
        table{width:100%;border-collapse:collapse;margin-bottom:6px;}
        th{font-size:8pt;text-transform:uppercase;letter-spacing:.08em;color:#888;text-align:left;border-bottom:1px solid #ccc;padding:4px 6px;}
        td{font-size:9.5pt;border-bottom:1px solid #eee;padding:5px 6px;}
        tr{break-inside:avoid;}
      </style></head><body>
      <h1>${esc(projectTitle)} — Crew Contact Sheet</h1>${sections}
      <script>window.onload=function(){window.focus();window.print();}</script></body></html>`;
    const w = window.open("", "_blank", "width=900,height=1000");
    if (!w) { alert("Allow pop-ups to print."); return; }
    w.document.open(); w.document.write(html); w.document.close();
  }

  const inputStyle: React.CSSProperties = { width: "100%", background: "var(--c-0a0e17)", border: "1px solid var(--c-233149)", borderRadius: 4, padding: "8px 12px", fontSize: 13, color: "var(--c-e6ebf5)", outline: "none" };
  const labelStyle: React.CSSProperties = { fontSize: 10, color: "var(--c-586b8a)", textTransform: "uppercase", letterSpacing: ".1em", fontFamily: "DM Mono, monospace", marginBottom: 4 };

  return (
    <div style={{ display: "flex", flexDirection: "column", height: "100%", background: "var(--c-0a0e17)" }}>
      {/* Topbar */}
      <div style={{ height: 48, background: "var(--c-0e131f)", borderBottom: "1px solid var(--c-182032)", display: "flex", alignItems: "center", padding: "0 16px", gap: 10, flexShrink: 0 }}>
        <div style={{ fontFamily: "Anton, sans-serif", fontSize: 17, letterSpacing: ".06em", color: "var(--c-e6ebf5)", flex: 1 }}>{t("crew")}</div>
        <button onClick={printContactSheet} disabled={!crew.length} style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "5px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)", cursor: crew.length ? "pointer" : "not-allowed", opacity: crew.length ? 1 : 0.4, display: "flex", alignItems: "center", gap: 5 }}><Printer size={12} /> {t("cPrint")}</button>
        <button onClick={exportXlsx} disabled={!crew.length} style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "5px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)", cursor: crew.length ? "pointer" : "not-allowed", opacity: crew.length ? 1 : 0.4, display: "flex", alignItems: "center", gap: 5 }}><Download size={12} /> {t("cExport")}</button>
        <button onClick={() => { setForm(empty); setAddOpen(true); }} style={{ background: "var(--c-6b93c9)", color: "var(--c-0a0e17)", border: "none", borderRadius: 6, padding: "6px 14px", fontSize: 11, fontFamily: "DM Mono, monospace", fontWeight: 500, cursor: "pointer", display: "flex", alignItems: "center", gap: 5 }}><Plus size={13} /> {t("crAddMember")}</button>
      </div>

      {/* Toolbar */}
      <div style={{ height: 48, background: "var(--c-0e131f)", borderBottom: "1px solid var(--c-182032)", display: "flex", alignItems: "center", padding: "0 16px", gap: 10, flexShrink: 0 }}>
        <div style={{ display: "flex", alignItems: "center", gap: 8, background: "var(--c-141b2b)", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "6px 12px", flex: 1, maxWidth: 260 }}>
          <Search size={14} color="var(--c-586b8a)" />
          <input value={search} onChange={(e) => setSearch(e.target.value)} placeholder={t("cSearch")} style={{ background: "transparent", border: "none", outline: "none", fontSize: 12, fontFamily: "DM Mono, monospace", color: "var(--c-aab4cc)", width: "100%" }} />
        </div>
        <div style={{ display: "flex", gap: 3, flexWrap: "wrap" }}>
          {["All", ...DEPT_ORDER.slice(0, 6)].map((d) => (
            <button key={d} onClick={() => setDeptFilter(d)}
              style={{ padding: "5px 10px", fontSize: 11, fontFamily: "DM Mono, monospace", borderRadius: 5, cursor: "pointer", border: `1px solid ${deptFilter === d ? "var(--c-233149)" : "transparent"}`, background: deptFilter === d ? "var(--c-182032)" : "transparent", color: deptFilter === d ? "var(--c-aab4cc)" : "var(--c-586b8a)" }}>{d === "All" ? t("cAll") : d}</button>
          ))}
        </div>
      </div>

      <div style={{ flex: 1, display: "flex", overflow: "hidden" }}>
        {/* List */}
        <div style={{ flex: 1, overflowY: "auto", padding: 16, display: "flex", flexDirection: "column", gap: 14 }}>
          {byDept.length === 0 ? (
            <div style={{ padding: "60px 0", textAlign: "center" }}><p style={{ color: "var(--c-586b8a)", fontFamily: "DM Mono, monospace", fontSize: 13 }}>{t("crNoCrew")}</p></div>
          ) : byDept.map(({ dept, members }) => (
            <div key={dept}>
              <div style={{ display: "flex", alignItems: "center", gap: 10, marginBottom: 8, padding: "0 4px" }}>
                <span style={{ width: 8, height: 8, borderRadius: 2, background: deptColor(dept) }} />
                <span style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)", textTransform: "uppercase", letterSpacing: ".12em" }}>{dept}</span>
                <div style={{ flex: 1, height: 1, background: "var(--c-182032)" }} />
                <span style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-364563)" }}>{members.length}</span>
              </div>
              <div style={{ display: "grid", gridTemplateColumns: "repeat(auto-fill, minmax(230px, 1fr))", gap: 10 }}>
                {members.map((m) => {
                  const c = deptColor(m.department); const s = stat(m.status);
                  return (
                    <div key={m.id} onClick={() => setSelectedId(m.id)}
                      style={{ background: "var(--c-0f1521)", border: `1px solid ${selectedId === m.id ? "var(--c-6b93c9)" : "var(--c-1d2740)"}`, borderRadius: 10, padding: 14, cursor: "pointer", transition: "border-color .15s" }}
                      onMouseEnter={(e) => { if (selectedId !== m.id) e.currentTarget.style.borderColor = "var(--c-364563)"; }}
                      onMouseLeave={(e) => { if (selectedId !== m.id) e.currentTarget.style.borderColor = "var(--c-1d2740)"; }}>
                      <div style={{ display: "flex", alignItems: "center", gap: 10, marginBottom: 10 }}>
                        <div style={{ width: 38, height: 38, borderRadius: "50%", display: "flex", alignItems: "center", justifyContent: "center", fontSize: 13, fontWeight: 600, flexShrink: 0, background: `${c}22`, color: c }}>{initials(m.name)}</div>
                        <div style={{ flex: 1, minWidth: 0 }}>
                          <div style={{ fontSize: 13, fontWeight: 500, color: "var(--c-e6ebf5)", whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }}>{m.name}</div>
                          {m.role && <div style={{ fontSize: 11, color: "var(--c-6b93c9)", fontFamily: "DM Mono, monospace", whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }}>{m.role}</div>}
                        </div>
                        <span style={{ width: 7, height: 7, borderRadius: "50%", background: s.color, flexShrink: 0 }} title={t(s.labelKey)} />
                      </div>
                      <div style={{ display: "flex", flexDirection: "column", gap: 3 }}>
                        {m.phone && <div style={{ display: "flex", alignItems: "center", gap: 6, fontSize: 11, color: "var(--c-61708e)", fontFamily: "DM Mono, monospace" }}><Phone size={11} color="var(--c-3d4c66)" />{m.phone}</div>}
                        {m.email && <div style={{ display: "flex", alignItems: "center", gap: 6, fontSize: 11, color: "var(--c-61708e)", fontFamily: "DM Mono, monospace", whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }}><Mail size={11} color="var(--c-3d4c66)" />{m.email}</div>}
                      </div>
                    </div>
                  );
                })}
              </div>
            </div>
          ))}
        </div>

        {/* Detail panel (editable) */}
        {selected && (
          <div style={{ width: 290, background: "var(--c-0e131f)", borderLeft: "1px solid var(--c-182032)", display: "flex", flexDirection: "column", flexShrink: 0 }}>
            <div style={{ padding: 16, borderBottom: "1px solid var(--c-182032)", display: "flex", alignItems: "center", gap: 12 }}>
              <div style={{ width: 44, height: 44, borderRadius: "50%", display: "flex", alignItems: "center", justifyContent: "center", fontSize: 15, fontWeight: 600, flexShrink: 0, background: `${deptColor(selected.department)}22`, color: deptColor(selected.department) }}>{initials(selected.name)}</div>
              <div style={{ flex: 1, minWidth: 0 }}>
                <div style={{ fontSize: 14, fontWeight: 500, color: "var(--c-e6ebf5)" }}>{selected.name}</div>
                <div style={{ fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)", marginTop: 2 }}>{selected.department}{selected.role ? ` · ${selected.role}` : ""}</div>
              </div>
              <button onClick={() => del(selected.id)} title={t("cRemove")} style={{ background: "transparent", border: "1px solid var(--c-5e2a1a)", borderRadius: 5, padding: "5px 8px", color: "var(--c-e86a6a)", cursor: "pointer", display: "flex" }}><X size={14} /></button>
            </div>
            <div style={{ flex: 1, overflowY: "auto", padding: 14, display: "flex", flexDirection: "column", gap: 14 }}>
              {/* status */}
              <div>
                <div style={labelStyle}>{t("cStatus")}</div>
                <div style={{ display: "flex", gap: 5 }}>
                  {STATUS.map((s) => (
                    <button key={s.key} onClick={() => patch(selected.id, { status: s.key })}
                      style={{ flex: 1, fontSize: 10, fontFamily: "DM Mono, monospace", padding: "6px 0", borderRadius: 6, cursor: "pointer", background: selected.status === s.key ? `${s.color}22` : "transparent", color: selected.status === s.key ? s.color : "var(--c-61708e)", border: `1px solid ${selected.status === s.key ? s.color + "66" : "var(--c-233149)"}` }}>{t(s.labelKey)}</button>
                  ))}
                </div>
              </div>
              {/* role + dept */}
              <div>
                <div style={labelStyle}>{t("crDepartment")}</div>
                <select value={selected.department ?? ""} onChange={(e) => patch(selected.id, { department: e.target.value })} style={inputStyle}>
                  {DEPT_ORDER.map((d) => <option key={d}>{d}</option>)}
                </select>
              </div>
              <div>
                <div style={labelStyle}>{t("cRole")}</div>
                <input defaultValue={selected.role ?? ""} key={`role-${selected.id}`} onBlur={(e) => patch(selected.id, { role: e.target.value || null })} placeholder={t("crPosition")} style={inputStyle} />
              </div>
              {/* contact */}
              <div>
                <div style={labelStyle}>{t("cPhone")}</div>
                <input defaultValue={selected.phone ?? ""} key={`ph-${selected.id}`} onBlur={(e) => patch(selected.id, { phone: e.target.value || null })} style={inputStyle} />
              </div>
              <div>
                <div style={labelStyle}>{t("cEmail")}</div>
                <input defaultValue={selected.email ?? ""} key={`em-${selected.id}`} type="email" onBlur={(e) => patch(selected.id, { email: e.target.value || null })} style={inputStyle} />
              </div>
              {/* emergency */}
              <div>
                <div style={{ ...labelStyle, display: "flex", alignItems: "center", gap: 5 }}><ShieldAlert size={11} color="var(--c-e86a6a)" /> {t("crEmergency")}</div>
                <input defaultValue={selected.emergency_contact ?? ""} key={`ec-${selected.id}`} onBlur={(e) => patch(selected.id, { emergency_contact: e.target.value || null })} placeholder="Name · phone" style={inputStyle} />
              </div>
              {/* notes */}
              <div>
                <div style={labelStyle}>{t("cNotes")}</div>
                <textarea defaultValue={selected.notes ?? ""} key={`nt-${selected.id}`} onBlur={(e) => patch(selected.id, { notes: e.target.value || null })} placeholder="Agency, deal terms…" style={{ ...inputStyle, minHeight: 70, resize: "vertical", fontFamily: "DM Sans, sans-serif", lineHeight: 1.5 }} />
              </div>
            </div>
          </div>
        )}
      </div>

      {/* Status bar */}
      <div style={{ height: 32, background: "var(--c-121824)", borderTop: "1px solid var(--c-293550)", display: "flex", alignItems: "center", padding: "0 16px", flexShrink: 0 }}>
        {[`${crew.length} ${t("crCrew")}`, `${confirmed} ${t("crConfirmedCount")}`, `${crew.filter((m) => m.status === "pending").length} ${t("crPendingCount")}`].map((l, i) => (
          <div key={i} style={{ fontSize: 11, color: "var(--c-7e8aa6)", fontFamily: "DM Mono, monospace", padding: "0 12px", borderRight: "1px solid var(--c-233149)", height: "100%", display: "flex", alignItems: "center", whiteSpace: "nowrap" }}>{l}</div>
        ))}
      </div>

      {/* Add modal */}
      {addOpen && (
        <div style={{ position: "fixed", inset: 0, background: "rgba(0,0,0,0.7)", display: "flex", alignItems: "center", justifyContent: "center", zIndex: 50 }}>
          <div style={{ background: "var(--c-0e131f)", border: "1px solid var(--c-233149)", borderRadius: 12, width: 480, maxHeight: "90vh", overflowY: "auto", padding: 24 }}>
            <div style={{ display: "flex", justifyContent: "space-between", marginBottom: 18 }}>
              <span style={{ fontFamily: "Anton, sans-serif", fontSize: 20, letterSpacing: ".08em", color: "var(--c-e6ebf5)" }}>{t("crAddCrew")}</span>
              <button onClick={() => setAddOpen(false)} style={{ background: "transparent", border: "none", color: "var(--c-586b8a)", cursor: "pointer" }}><X size={18} /></button>
            </div>
            <form onSubmit={save} style={{ display: "flex", flexDirection: "column", gap: 12 }}>
              <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: 12 }}>
                <div><div style={labelStyle}>{t("crNameEn")}</div><input value={form.name} onChange={(e) => setForm((p) => ({ ...p, name: e.target.value }))} required placeholder="Ahmed Hassan" style={inputStyle} /></div>
                <div><div style={labelStyle}>{t("crNameAr")}</div><input value={form.name_ar} onChange={(e) => setForm((p) => ({ ...p, name_ar: e.target.value }))} placeholder="أحمد حسن" dir="rtl" style={inputStyle} /></div>
              </div>
              <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: 12 }}>
                <div>
                  <div style={labelStyle}>{t("crDepartment")}</div>
                  <select value={form.department} onChange={(e) => setForm((p) => ({ ...p, department: e.target.value, role: "" }))} style={inputStyle}>
                    {DEPT_ORDER.map((d) => <option key={d}>{d}</option>)}
                  </select>
                </div>
                <div>
                  <div style={labelStyle}>{t("cRole")}</div>
                  <select value={form.role} onChange={(e) => setForm((p) => ({ ...p, role: e.target.value }))} style={inputStyle}>
                    <option value="">— select —</option>
                    {rolesFor(form.department).map((r) => <option key={r} value={r}>{r}</option>)}
                    <option value="__custom__">Custom…</option>
                  </select>
                </div>
              </div>
              {form.role === "__custom__" && (
                <div><div style={labelStyle}>{t("crCustomRole")}</div><input value={form.roleCustom} onChange={(e) => setForm((p) => ({ ...p, roleCustom: e.target.value }))} placeholder={t("crNamePh")} style={inputStyle} /></div>
              )}
              <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: 12 }}>
                <div><div style={labelStyle}>Email</div><input type="email" value={form.email} onChange={(e) => setForm((p) => ({ ...p, email: e.target.value }))} placeholder="ahmed@studio.com" style={inputStyle} /></div>
                <div><div style={labelStyle}>Phone</div><input value={form.phone} onChange={(e) => setForm((p) => ({ ...p, phone: e.target.value }))} placeholder="+962 79 000 0000" style={inputStyle} /></div>
              </div>
              <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: 12 }}>
                <div>
                  <div style={labelStyle}>{t("cStatus")}</div>
                  <select value={form.status} onChange={(e) => setForm((p) => ({ ...p, status: e.target.value }))} style={inputStyle}>
                    {STATUS.map((s) => <option key={s.key} value={s.key}>{t(s.labelKey)}</option>)}
                  </select>
                </div>
                <div><div style={{ ...labelStyle, display: "flex", alignItems: "center", gap: 4 }}><ShieldAlert size={11} color="var(--c-e86a6a)" /> {t("crEmergencyShort")}</div><input value={form.emergency_contact} onChange={(e) => setForm((p) => ({ ...p, emergency_contact: e.target.value }))} placeholder="Name · phone" style={inputStyle} /></div>
              </div>
              <div><div style={labelStyle}>{t("cNotes")}</div><textarea value={form.notes} onChange={(e) => setForm((p) => ({ ...p, notes: e.target.value }))} placeholder={t("crAgency")} style={{ ...inputStyle, minHeight: 56, resize: "vertical", fontFamily: "DM Sans, sans-serif" }} /></div>
              <div style={{ display: "flex", justifyContent: "flex-end", gap: 10, marginTop: 4 }}>
                <button type="button" onClick={() => setAddOpen(false)} style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "7px 14px", fontSize: 12, color: "var(--c-61708e)", cursor: "pointer", fontFamily: "DM Mono, monospace" }}>{t("cCancel")}</button>
                <button type="submit" disabled={loading} style={{ background: "var(--c-6b93c9)", color: "var(--c-0a0e17)", border: "none", borderRadius: 6, padding: "7px 16px", fontSize: 12, fontWeight: 500, cursor: "pointer", fontFamily: "DM Mono, monospace" }}>{loading ? t("cSaving") : t("crAddMember")}</button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
