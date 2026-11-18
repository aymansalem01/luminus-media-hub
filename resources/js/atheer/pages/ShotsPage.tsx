"use client";
import { useEffect, useMemo, useState } from "react";
import { useParams } from "next/navigation";
import { createClient } from "@/lib/supabase/client";
import * as XLSX from "xlsx";
import { parseScenes, type Scene } from "@/lib/scenes";
import { useI18n } from "@/lib/i18n/context";
import { Plus, X, Download, Printer, Search } from "lucide-react";

const STATUS_KEY: Record<string, "shPending" | "shApproved" | "shFilmed"> = { pending: "shPending", approved: "shApproved", filmed: "shFilmed" };

type Shot = { id: string; shot_number: string; description: string | null; shot_type: string | null; lens: string | null; movement: string | null; angle: string | null; status: string; scene_id: string | null; characters: string[] | null; notes: string | null };
type CharEl = { id: string; name: string };

// Cinematography shot sizes + types (code shown on the badge, full name in the picker)
const SHOT_TYPES: { code: string; label: string; group: "wide" | "medium" | "close" | "special" }[] = [
  { code: "EWS",    label: "Extreme Wide Shot",   group: "wide" },
  { code: "VWS",    label: "Very Wide Shot",      group: "wide" },
  { code: "WS",     label: "Wide Shot",           group: "wide" },
  { code: "FS",     label: "Full Shot",           group: "wide" },
  { code: "MWS",    label: "Medium Wide Shot",    group: "wide" },
  { code: "MS",     label: "Medium Shot",         group: "medium" },
  { code: "MCU",    label: "Medium Close-Up",     group: "medium" },
  { code: "CU",     label: "Close-Up",            group: "close" },
  { code: "BCU",    label: "Big Close-Up",        group: "close" },
  { code: "ECU",    label: "Extreme Close-Up",    group: "close" },
  { code: "OTS",    label: "Over-the-Shoulder",   group: "special" },
  { code: "TWO",    label: "Two-Shot",            group: "special" },
  { code: "POV",    label: "Point of View",       group: "special" },
  { code: "INSERT", label: "Insert",              group: "special" },
  { code: "CUTAWAY",label: "Cutaway",             group: "special" },
  { code: "MASTER", label: "Master",              group: "wide" },
  { code: "EST",    label: "Establishing",        group: "wide" },
  { code: "AERIAL", label: "Aerial / Drone",      group: "special" },
];
const MOVEMENTS = ["Static", "Pan", "Tilt", "Dolly In", "Dolly Out", "Track", "Handheld", "Steadicam", "Gimbal", "Crane / Jib", "Drone", "Rack Focus", "Whip Pan", "Push In", "Pull Out", "Zoom", "Tilt Up", "Tilt Down", "Arc"];
const ANGLES = ["Eye Level", "High Angle", "Low Angle", "Overhead / Top", "Bird's Eye", "Worm's Eye", "Dutch / Canted", "Shoulder Level", "Hip Level", "Ground Level"];

const GROUP_STYLE: Record<string, React.CSSProperties> = {
  wide:    { background: "var(--c-1a2030)", color: "var(--c-6b9ae8)", border: "1px solid var(--c-2a3a5e)" },
  medium:  { background: "var(--c-2a1808)", color: "var(--c-6b93c9)", border: "1px solid var(--c-3d2a10)" },
  close:   { background: "var(--c-1a2a1a)", color: "var(--c-6aaa6a)", border: "1px solid var(--c-2a4a2a)" },
  special: { background: "var(--c-1e1a2e)", color: "var(--c-a06ae8)", border: "1px solid var(--c-3a2a5e)" },
};
const groupOf = (code: string | null) => SHOT_TYPES.find((t) => t.code === code)?.group ?? "special";
const typeStyle = (code: string | null): React.CSSProperties => GROUP_STYLE[groupOf(code)];
const STATUS_S: Record<string, React.CSSProperties> = {
  pending: { background: "var(--c-1d2740)", color: "var(--c-586b8a)", border: "1px solid var(--c-233149)" },
  approved: { background: "var(--c-1a2236)", color: "var(--c-6b93c9)", border: "1px solid var(--c-233450)" },
  filmed: { background: "var(--c-1a2a1a)", color: "var(--c-6aaa6a)", border: "1px solid var(--c-2a4a2a)" },
};
const FRAME_SVGS: Record<string, string> = {
  WS: `<rect x="0" y="18" width="50" height="8" fill="var(--c-1d2740)"/><rect x="5" y="8" width="8" height="12" fill="var(--c-1d2740)"/><rect x="22" y="6" width="6" height="14" fill="var(--c-1d2740)"/><rect x="36" y="9" width="8" height="11" fill="var(--c-1d2740)"/>`,
  MS: `<rect x="16" y="8" width="18" height="16" rx="1" fill="var(--c-233149)"/><rect x="19" y="4" width="12" height="7" rx="6" fill="var(--c-233149)"/>`,
  CU: `<rect x="10" y="4" width="30" height="22" rx="2" fill="var(--c-233149)"/><circle cx="25" cy="13" r="5" fill="var(--c-2d3b57)"/><rect x="15" y="20" width="20" height="4" rx="1" fill="var(--c-2d3b57)"/>`,
  ECU: `<rect x="5" y="2" width="40" height="26" rx="1" fill="var(--c-233149)"/><circle cx="25" cy="14" r="8" fill="var(--c-2d3b57)"/><circle cx="25" cy="14" r="4" fill="var(--c-364563)"/>`,
  INSERT: `<rect x="14" y="8" width="22" height="14" rx="1" fill="var(--c-233149)"/><rect x="17" y="11" width="16" height="8" rx="1" fill="var(--c-2d3b57)"/>`,
};
const FRAME_FOR: Record<string, string> = {
  EWS: "WS", VWS: "WS", WS: "WS", FS: "WS", MASTER: "WS", EST: "WS", AERIAL: "WS",
  MWS: "MS", MS: "MS", MCU: "MS", OTS: "MS", TWO: "MS", POV: "MS",
  CU: "CU", BCU: "CU", ECU: "ECU", INSERT: "INSERT", CUTAWAY: "INSERT",
};
const frameSvg = (t: string | null) => FRAME_SVGS[FRAME_FOR[t ?? "MS"] ?? "MS"] ?? FRAME_SVGS.MS;

const empty = { shot_number: "", description: "", shot_type: "WS", lens: "", movement: "Static", angle: "Eye Level", status: "pending", scene_id: "", characters: [] as string[], notes: "" };

export default function ShotsPage() {
  const { projectId } = useParams<{ projectId: string }>();
  const supabase = createClient();
  const { t } = useI18n();
  const [shots, setShots] = useState<Shot[]>([]);
  const [scenes, setScenes] = useState<Scene[]>([]);
  const [chars, setChars] = useState<CharEl[]>([]);
  const [title, setTitle] = useState("Project");
  const [activeScene, setActiveScene] = useState<string | null>(null);
  const [addOpen, setAddOpen] = useState(false);
  const [editId, setEditId] = useState<string | null>(null);
  const [form, setForm] = useState(empty);
  const [loading, setLoading] = useState(false);
  const [search, setSearch] = useState("");

  async function load() {
    const [{ data: sh }, { data: sp }, { data: pr }, { data: el }] = await Promise.all([
      supabase.from("majarra_shots").select("*").eq("project_id", projectId).order("shot_number"),
      supabase.from("majarra_screenplay").select("blocks").eq("project_id", projectId).single(),
      supabase.from("majarra_projects").select("title").eq("id", projectId).single(),
      supabase.from("majarra_elements").select("id,name").eq("project_id", projectId).eq("category", "cast"),
    ]);
    setShots((sh as Shot[]) ?? []);
    setScenes(parseScenes(sp?.blocks as any));
    setChars((el as CharEl[]) ?? []);
    if (pr?.title) setTitle(pr.title);
  }
  useEffect(() => { load(); }, [projectId]);

  const sceneMap = useMemo(() => Object.fromEntries(scenes.map((s) => [s.id, s])), [scenes]);
  const charName = useMemo(() => Object.fromEntries(chars.map((c) => [c.id, c.name])), [chars]);
  const shotsForScene = (sid: string) => shots.filter((s) => s.scene_id === sid)
    .sort((a, b) => a.shot_number.localeCompare(b.shot_number, undefined, { numeric: true }));

  async function save(e: React.FormEvent) {
    e.preventDefault(); setLoading(true);
    const fields = {
      shot_number: form.shot_number, description: form.description || null,
      shot_type: form.shot_type || null, lens: form.lens || null, movement: form.movement || null,
      angle: form.angle || null, status: form.status, scene_id: form.scene_id || null,
      characters: form.characters, notes: form.notes || null,
    };
    const { error } = editId
      ? await supabase.from("majarra_shots").update(fields).eq("id", editId)
      : await supabase.from("majarra_shots").insert({ project_id: projectId, ...fields });
    setLoading(false);
    if (error) { alert("Could not save shot: " + error.message); return; }
    setAddOpen(false); setEditId(null); setForm({ ...empty, scene_id: form.scene_id }); load();
  }
  function openEdit(sh: Shot) {
    setEditId(sh.id);
    setForm({ shot_number: sh.shot_number, description: sh.description ?? "", shot_type: sh.shot_type ?? "WS", lens: sh.lens ?? "", movement: sh.movement ?? "Static", angle: sh.angle ?? "Eye Level", status: sh.status, scene_id: sh.scene_id ?? "", characters: sh.characters ?? [], notes: sh.notes ?? "" });
    setAddOpen(true);
  }
  function updateStatus(id: string, status: string) {
    setShots((p) => p.map((s) => s.id === id ? { ...s, status } : s));
    supabase.from("majarra_shots").update({ status }).eq("id", id).then(() => {});
  }
  async function del(id: string) {
    await supabase.from("majarra_shots").delete().eq("id", id);
    load();
  }
  function openAddForScene(sid: string) { setEditId(null); setForm({ ...empty, scene_id: sid }); setAddOpen(true); }

  const visibleScenes = (activeScene ? scenes.filter((s) => s.id === activeScene) : scenes)
    .filter((s) => {
      if (!search) return true;
      const q = search.toLowerCase();
      return s.heading.toLowerCase().includes(q) || shotsForScene(s.id).some((sh) => (sh.description ?? "").toLowerCase().includes(q));
    });

  const filmed = shots.filter((s) => s.status === "filmed").length;

  function exportXlsx() {
    const rows: Record<string, string | number>[] = [];
    scenes.forEach((sc) => shotsForScene(sc.id).forEach((sh) => rows.push({
      "Scene #": sc.number, Set: sc.location || sc.heading, Shot: sh.shot_number,
      "Shot Size": sh.shot_type ?? "", Angle: sh.angle ?? "", Lens: sh.lens ?? "", Movement: sh.movement ?? "",
      Description: sh.description ?? "", Characters: (sh.characters ?? []).map((id) => charName[id]).filter(Boolean).join(", "),
      "Comments / Dialogue": sh.notes ?? "", Status: sh.status,
    })));
    const ws = XLSX.utils.json_to_sheet(rows.length ? rows : [{ "Scene #": "", Set: "", Shot: "", "Shot Size": "", Angle: "", Lens: "", Movement: "", Description: "", Characters: "", "Comments / Dialogue": "", Status: "" }]);
    ws["!cols"] = [{ wch: 8 }, { wch: 22 }, { wch: 8 }, { wch: 10 }, { wch: 14 }, { wch: 8 }, { wch: 12 }, { wch: 36 }, { wch: 20 }, { wch: 36 }, { wch: 10 }];
    const wb = XLSX.utils.book_new(); XLSX.utils.book_append_sheet(wb, ws, "Shot List");
    XLSX.writeFile(wb, `${title.replace(/[^a-zA-Z0-9؀-ۿ]+/g, "_")}_shotlist.xlsx`);
  }

  function printList() {
    const esc = (s: string) => (s ?? "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
    const body = scenes.filter((sc) => shotsForScene(sc.id).length).map((sc) => {
      const rows = shotsForScene(sc.id).map((sh) => `<tr><td>${esc(sh.shot_number)}</td><td>${esc(sh.shot_type ?? "")}</td><td>${esc(sh.angle ?? "")}</td><td>${esc(sh.lens ?? "")}</td><td>${esc(sh.movement ?? "")}</td><td>${esc(sh.description ?? "")}${sh.notes ? `<br><i style="color:#888">“${esc(sh.notes)}”</i>` : ""}${(sh.characters ?? []).length ? `<br><span style="font-size:8pt;color:#a05">${(sh.characters ?? []).map((id) => esc(charName[id])).filter(Boolean).join(", ")}</span>` : ""}</td></tr>`).join("");
      return `<section class="sc"><h2>Sc. ${sc.number} — ${esc(sc.location || sc.heading)} ${sc.int_ext ? `(${esc(sc.int_ext)}${sc.day_night ? " / " + esc(sc.day_night) : ""})` : ""}</h2>
        <table><thead><tr><th>Shot</th><th>Size</th><th>Angle</th><th>Lens</th><th>Move</th><th>Description</th></tr></thead><tbody>${rows}</tbody></table></section>`;
    }).join("");
    const html = `<!doctype html><html><head><meta charset="utf-8"><title>${esc(title)} — Shot List</title>
      <style>@page{size:A4;margin:0.6in;}*{box-sizing:border-box;}body{font-family:"Helvetica Neue",Arial,sans-serif;color:#131a28;}
      h1{font-size:18pt;border-bottom:2px solid #6b93c9;padding-bottom:8px;margin:0 0 14px;}
      .sc{break-inside:avoid;margin-bottom:14px;} h2{font-size:10pt;background:#131a28;color:#6b93c9;padding:5px 10px;border-radius:4px;margin:0 0 4px;}
      table{width:100%;border-collapse:collapse;}th{font-size:8pt;text-transform:uppercase;color:#999;text-align:left;border-bottom:1px solid #ccc;padding:4px 6px;}
      td{font-size:9.5pt;border-bottom:1px solid #eee;padding:5px 6px;vertical-align:top;}</style></head><body>
      <h1>${esc(title)} — Shot List</h1>${body || "<p>No shots yet.</p>"}
      <script>window.onload=function(){window.focus();window.print();}</script></body></html>`;
    const w = window.open("", "_blank", "width=900,height=1000");
    if (!w) { alert("Allow pop-ups to print."); return; }
    w.document.open(); w.document.write(html); w.document.close();
  }

  return (
    <div style={{ display: "flex", flexDirection: "column", height: "100%", background: "var(--c-0a0e17)" }}>
      {/* Topbar */}
      <div style={{ height: 48, background: "var(--c-0e131f)", borderBottom: "1px solid var(--c-182032)", display: "flex", alignItems: "center", padding: "0 16px", gap: 10, flexShrink: 0 }}>
        <div style={{ fontFamily: "Anton, sans-serif", fontSize: 17, letterSpacing: ".06em", color: "var(--c-e6ebf5)", flex: 1 }}>{t("shotList")}</div>
        <button onClick={printList} disabled={!shots.length} style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "5px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)", cursor: shots.length ? "pointer" : "not-allowed", opacity: shots.length ? 1 : 0.4, display: "flex", alignItems: "center", gap: 5 }}><Printer size={12} /> {t("cPrint")}</button>
        <button onClick={exportXlsx} disabled={!shots.length} style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "5px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)", cursor: shots.length ? "pointer" : "not-allowed", opacity: shots.length ? 1 : 0.4, display: "flex", alignItems: "center", gap: 5 }}><Download size={12} /> {t("cExport")}</button>
        <button onClick={() => { setEditId(null); setForm(empty); setAddOpen(true); }} style={{ background: "var(--c-6b93c9)", color: "var(--c-0a0e17)", border: "none", borderRadius: 6, padding: "6px 14px", fontSize: 11, fontFamily: "DM Mono, monospace", fontWeight: 500, cursor: "pointer", display: "flex", alignItems: "center", gap: 5 }}><Plus size={13} /> {t("shAddShot")}</button>
      </div>

      <div style={{ flex: 1, display: "flex", overflow: "hidden" }}>
        {/* Scene navigator */}
        <div style={{ width: 180, background: "var(--c-0e131f)", borderRight: "1px solid var(--c-182032)", display: "flex", flexDirection: "column", flexShrink: 0 }}>
          <div style={{ padding: "10px 12px", borderBottom: "1px solid var(--c-182032)", fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-586b8a)", textTransform: "uppercase", letterSpacing: ".1em" }}>{t("shScenesNav")}</div>
          <div style={{ flex: 1, overflowY: "auto" }}>
            <div onClick={() => setActiveScene(null)} style={{ display: "flex", alignItems: "center", gap: 8, padding: "8px 12px", cursor: "pointer", borderLeft: `2px solid ${activeScene === null ? "var(--c-6b93c9)" : "transparent"}`, background: activeScene === null ? "var(--c-141d2e)" : "transparent" }}>
              <div style={{ flex: 1 }}><div style={{ fontSize: 11, color: "var(--c-aab4cc)" }}>{t("shAllScenes")}</div><div style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-3d4c66)" }}>{shots.length} {t("shShotsWord")}</div></div>
            </div>
            {scenes.map((sc) => {
              const count = shotsForScene(sc.id).length;
              return (
                <div key={sc.id} onClick={() => setActiveScene(sc.id)} style={{ display: "flex", alignItems: "center", gap: 8, padding: "8px 12px", cursor: "pointer", borderLeft: `2px solid ${activeScene === sc.id ? "var(--c-6b93c9)" : "transparent"}`, background: activeScene === sc.id ? "var(--c-141d2e)" : "transparent" }}>
                  <div style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-6b93c9)", minWidth: 20 }}>{sc.number}</div>
                  <div style={{ flex: 1, minWidth: 0 }}>
                    <div style={{ fontSize: 11, color: "var(--c-aab4cc)", whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }}>{sc.location || sc.heading}</div>
                    <div style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-3d4c66)" }}>{sc.int_ext ?? ""}{sc.day_night ? ` · ${sc.day_night}` : ""}</div>
                  </div>
                  <div style={{ fontSize: 10, fontFamily: "DM Mono, monospace", background: "var(--c-182032)", color: count ? "var(--c-7e8aa6)" : "var(--c-364563)", padding: "1px 5px", borderRadius: 3 }}>{count}</div>
                </div>
              );
            })}
            {scenes.length === 0 && <p style={{ fontSize: 10, color: "var(--c-3d4c66)", fontFamily: "DM Mono, monospace", padding: 12 }}>Write scene headings in the Screenplay.</p>}
          </div>
        </div>

        {/* Shot tables */}
        <div style={{ flex: 1, display: "flex", flexDirection: "column", overflow: "hidden" }}>
          <div style={{ height: 44, borderBottom: "1px solid var(--c-182032)", display: "flex", alignItems: "center", padding: "0 16px", flexShrink: 0 }}>
            <div style={{ display: "flex", alignItems: "center", gap: 8, background: "var(--c-141b2b)", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "6px 12px", width: 260 }}>
              <Search size={14} color="var(--c-586b8a)" /><input value={search} onChange={(e) => setSearch(e.target.value)} placeholder={t("shSearch")} style={{ background: "transparent", border: "none", outline: "none", fontSize: 12, fontFamily: "DM Mono, monospace", color: "var(--c-aab4cc)", width: "100%" }} />
            </div>
          </div>
          <div style={{ flex: 1, overflowY: "auto", padding: 16, display: "flex", flexDirection: "column", gap: 16 }}>
            {visibleScenes.length === 0 ? (
              <div style={{ padding: "60px 0", textAlign: "center" }}><p style={{ color: "var(--c-586b8a)", fontFamily: "DM Mono, monospace", fontSize: 13 }}>{t("shNoScenes")}</p></div>
            ) : visibleScenes.map((sc) => {
              const list = shotsForScene(sc.id);
              return (
                <div key={sc.id} style={{ background: "var(--c-0f1521)", border: "1px solid var(--c-1d2740)", borderRadius: 10, overflow: "hidden" }}>
                  <div style={{ display: "flex", alignItems: "center", gap: 10, padding: "10px 14px", background: "var(--c-121824)", borderBottom: "1px solid var(--c-182032)" }}>
                    <span style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-0a0e17)", background: "var(--c-6b93c9)", padding: "2px 7px", borderRadius: 3, fontWeight: 600 }}>{sc.number}</span>
                    <span style={{ fontSize: 13, color: "var(--c-e6ebf5)", textTransform: "uppercase", letterSpacing: ".02em", flex: 1 }}>{sc.int_ext ? `${sc.int_ext}. ` : ""}{sc.location || sc.heading}{sc.day_night ? ` — ${sc.day_night}` : ""}</span>
                    <span style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-586b8a)" }}>{list.length} {t("shShotsWord")}</span>
                    <button onClick={() => openAddForScene(sc.id)} style={{ display: "flex", alignItems: "center", gap: 4, fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)", cursor: "pointer", padding: "3px 8px", border: "1px solid var(--c-233149)", borderRadius: 4, background: "transparent" }}><Plus size={10} /> {t("shShotBtn")}</button>
                  </div>
                  {list.length === 0 ? (
                    <div onClick={() => openAddForScene(sc.id)} style={{ padding: "14px", fontSize: 11, color: "var(--c-3d4c66)", fontFamily: "DM Mono, monospace", cursor: "pointer" }}>{t("shAddFirst")}</div>
                  ) : (
                    <div>
                      <div style={{ display: "flex", alignItems: "center", gap: 8, padding: "7px 14px", background: "var(--c-0c111b)", borderBottom: "1px solid var(--c-141b2b)" }}>
                        {[["#", 34], [t("shColFrame"), 48], [t("shColSize"), 70], [t("shColAngle"), 84], [t("shColLens"), 54], [t("shColMove"), 76], [t("shColDesc"), null], [t("shColStatus"), 80], ["", 22]].map(([h, w], i) => (
                          <span key={i} style={{ fontSize: 9, fontFamily: "DM Mono, monospace", color: "var(--c-364563)", textTransform: "uppercase", letterSpacing: ".1em", ...(w ? { width: w as number, flexShrink: 0 } : { flex: 1 }) }}>{h}</span>
                        ))}
                      </div>
                      {list.map((sh) => (
                        <div key={sh.id} onClick={() => openEdit(sh)} style={{ display: "flex", alignItems: "center", gap: 8, padding: "9px 14px", borderBottom: "1px solid var(--c-121824)", cursor: "pointer" }}
                          onMouseEnter={(e) => (e.currentTarget.style.background = "var(--c-121824)")} onMouseLeave={(e) => (e.currentTarget.style.background = "transparent")}>
                          <div style={{ width: 34, flexShrink: 0, fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-6b93c9)", fontWeight: 600 }}>{sh.shot_number}</div>
                          <div style={{ width: 50, height: 30, background: "var(--c-141b2b)", borderRadius: 3, flexShrink: 0, border: "1px solid var(--c-233149)", overflow: "hidden" }}>
                            <svg viewBox="0 0 50 30" width={50} height={30}><rect width="50" height="30" fill="var(--c-141b2b)" /><rect x="2" y="2" width="46" height="26" fill="none" stroke="var(--c-233149)" strokeWidth="0.5" /><g dangerouslySetInnerHTML={{ __html: frameSvg(sh.shot_type) }} /></svg>
                          </div>
                          <div style={{ width: 70, flexShrink: 0 }}>{sh.shot_type && <span style={{ fontSize: 9, fontFamily: "DM Mono, monospace", padding: "2px 6px", borderRadius: 3, fontWeight: 500, ...typeStyle(sh.shot_type) }}>{sh.shot_type}</span>}</div>
                          <div style={{ width: 84, flexShrink: 0, fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-61708e)" }}>{sh.angle ?? "—"}</div>
                          <div style={{ width: 54, flexShrink: 0, fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)" }}>{sh.lens ?? "—"}</div>
                          <div style={{ width: 76, flexShrink: 0, fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-61708e)" }}>{sh.movement ?? "—"}</div>
                          <div style={{ flex: 1, minWidth: 0 }}>
                            <div style={{ fontSize: 11, color: "var(--c-aab4cc)" }}>{sh.description ?? "—"}</div>
                            {sh.notes && <div style={{ fontSize: 10, color: "var(--c-8a7a5a)", fontStyle: "italic", marginTop: 2 }}>“{sh.notes}”</div>}
                            {(sh.characters ?? []).length > 0 && (
                              <div style={{ display: "flex", flexWrap: "wrap", gap: 3, marginTop: 4 }}>
                                {(sh.characters ?? []).map((id) => charName[id] && (
                                  <span key={id} style={{ fontSize: 9, fontFamily: "DM Mono, monospace", background: "var(--c-2a1a1a)", color: "var(--c-e86a6a)", border: "1px solid color-mix(in srgb, var(--c-5e2a1a) 27%, transparent)", borderRadius: 3, padding: "1px 5px" }}>{charName[id]}</span>
                                ))}
                              </div>
                            )}
                          </div>
                          <div style={{ width: 80, flexShrink: 0 }}>
                            <select value={sh.status} onClick={(e) => e.stopPropagation()} onChange={(e) => updateStatus(sh.id, e.target.value)} style={{ background: "transparent", border: "none", outline: "none", fontSize: 9, fontFamily: "DM Mono, monospace", cursor: "pointer", padding: "2px 4px", borderRadius: 3, ...STATUS_S[sh.status] }}>
                              {["pending", "approved", "filmed"].map((s) => <option key={s} value={s}>{t(STATUS_KEY[s])}</option>)}
                            </select>
                          </div>
                          <div style={{ width: 24, flexShrink: 0 }}><button onClick={(e) => { e.stopPropagation(); del(sh.id); }} style={{ background: "transparent", border: "none", color: "var(--c-2d3b57)", cursor: "pointer" }} onMouseEnter={(e) => (e.currentTarget.style.color = "var(--c-e86a6a)")} onMouseLeave={(e) => (e.currentTarget.style.color = "var(--c-2d3b57)")}><X size={13} /></button></div>
                        </div>
                      ))}
                    </div>
                  )}
                </div>
              );
            })}
          </div>
        </div>
      </div>

      {/* Status bar */}
      <div style={{ height: 32, background: "var(--c-121824)", borderTop: "1px solid var(--c-293550)", display: "flex", alignItems: "center", padding: "0 16px", flexShrink: 0 }}>
        {[`${shots.length} ${t("shShotsWord")}`, `${filmed} ${t("shFilmed")}`, `${shots.filter((s) => s.status === "approved").length} ${t("shApproved")}`, `${shots.filter((s) => s.status === "pending").length} ${t("shPending")}`].map((l, i) => (
          <div key={i} style={{ fontSize: 11, color: "var(--c-7e8aa6)", fontFamily: "DM Mono, monospace", padding: "0 12px", borderRight: "1px solid var(--c-233149)", height: "100%", display: "flex", alignItems: "center", whiteSpace: "nowrap" }}>{l}</div>
        ))}
      </div>

      {/* Add modal */}
      {addOpen && (
        <div style={{ position: "fixed", inset: 0, background: "rgba(0,0,0,0.7)", display: "flex", alignItems: "center", justifyContent: "center", zIndex: 50 }}>
          <div style={{ background: "var(--c-0e131f)", border: "1px solid var(--c-233149)", borderRadius: 12, width: 480, padding: 24 }}>
            <div style={{ display: "flex", justifyContent: "space-between", marginBottom: 18 }}>
              <span style={{ fontFamily: "Anton, sans-serif", fontSize: 20, letterSpacing: ".08em", color: "var(--c-e6ebf5)" }}>{editId ? t("shEditTitle") : t("shAddTitle")}</span>
              <button onClick={() => { setAddOpen(false); setEditId(null); }} style={{ background: "transparent", border: "none", color: "var(--c-586b8a)", cursor: "pointer" }}><X size={18} /></button>
            </div>
            <form onSubmit={save} style={{ display: "flex", flexDirection: "column", gap: 14 }}>
              <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: 12 }}>
                <div><div style={lbl}>{t("shShotNum")}</div><input value={form.shot_number} onChange={(e) => setForm((p) => ({ ...p, shot_number: e.target.value }))} required placeholder="1A" style={inp} /></div>
                <div><div style={lbl}>{t("shScene")}</div>
                  <select value={form.scene_id} onChange={(e) => setForm((p) => ({ ...p, scene_id: e.target.value }))} style={inp}>
                    <option value="">—</option>
                    {scenes.map((sc) => <option key={sc.id} value={sc.id}>Sc.{sc.number} {sc.location || sc.heading}</option>)}
                  </select>
                </div>
              </div>
              <div><div style={lbl}>{t("shColDesc")}</div><input value={form.description} onChange={(e) => setForm((p) => ({ ...p, description: e.target.value }))} placeholder="Hero walks into frame…" style={inp} /></div>
              <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: 12 }}>
                <div><div style={lbl}>{t("shSize")}</div><select value={form.shot_type} onChange={(e) => setForm((p) => ({ ...p, shot_type: e.target.value }))} style={inp}>{SHOT_TYPES.map((st) => <option key={st.code} value={st.code}>{st.code} — {st.label}</option>)}</select></div>
                <div><div style={lbl}>{t("shColLens")}</div><input value={form.lens} onChange={(e) => setForm((p) => ({ ...p, lens: e.target.value }))} placeholder="35mm" style={inp} /></div>
                <div><div style={lbl}>{t("shMovement")}</div><select value={form.movement} onChange={(e) => setForm((p) => ({ ...p, movement: e.target.value }))} style={inp}>{MOVEMENTS.map((m) => <option key={m}>{m}</option>)}</select></div>
                <div><div style={lbl}>{t("shAngle")}</div><select value={form.angle} onChange={(e) => setForm((p) => ({ ...p, angle: e.target.value }))} style={inp}>{ANGLES.map((a) => <option key={a}>{a}</option>)}</select></div>
              </div>
              <div>
                <div style={lbl}>{t("shCharacters")}</div>
                <div style={{ display: "flex", flexWrap: "wrap", gap: 6 }}>
                  {chars.length === 0 ? (
                    <span style={{ fontSize: 11, color: "var(--c-586b8a)", fontFamily: "DM Mono, monospace" }}>{t("shNoChars")}</span>
                  ) : chars.map((c) => {
                    const on = form.characters.includes(c.id);
                    return (
                      <button type="button" key={c.id}
                        onClick={() => setForm((p) => ({ ...p, characters: on ? p.characters.filter((x) => x !== c.id) : [...p.characters, c.id] }))}
                        style={{ fontSize: 11, fontFamily: "DM Mono, monospace", padding: "4px 9px", borderRadius: 6, cursor: "pointer", background: on ? "var(--c-2a1a1a)" : "transparent", color: on ? "var(--c-e86a6a)" : "var(--c-61708e)", border: `1px solid ${on ? "var(--c-5e2a1a)" : "var(--c-233149)"}` }}>
                        {c.name}
                      </button>
                    );
                  })}
                </div>
              </div>
              <div>
                <div style={lbl}>{t("shComments")}</div>
                <textarea value={form.notes} onChange={(e) => setForm((p) => ({ ...p, notes: e.target.value }))} placeholder={t("shCommentsPh")}
                  style={{ ...inp, minHeight: 64, resize: "vertical", fontFamily: "DM Sans, sans-serif", lineHeight: 1.5 }} />
              </div>
              <div style={{ display: "flex", justifyContent: "flex-end", gap: 10 }}>
                <button type="button" onClick={() => { setAddOpen(false); setEditId(null); }} style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "7px 14px", fontSize: 12, color: "var(--c-61708e)", cursor: "pointer", fontFamily: "DM Mono, monospace" }}>{t("cCancel")}</button>
                <button type="submit" disabled={loading} style={{ background: "var(--c-6b93c9)", color: "var(--c-0a0e17)", border: "none", borderRadius: 6, padding: "7px 16px", fontSize: 12, fontWeight: 500, cursor: "pointer", fontFamily: "DM Mono, monospace" }}>{loading ? t("cSaving") : editId ? t("cSave") : t("shAddShot")}</button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}

const inp: React.CSSProperties = { width: "100%", background: "var(--c-0a0e17)", border: "1px solid var(--c-233149)", borderRadius: 4, padding: "8px 12px", fontSize: 13, color: "var(--c-e6ebf5)", outline: "none" };
const lbl: React.CSSProperties = { fontSize: 10, color: "var(--c-586b8a)", textTransform: "uppercase", letterSpacing: ".1em", fontFamily: "DM Mono, monospace", marginBottom: 4 };
