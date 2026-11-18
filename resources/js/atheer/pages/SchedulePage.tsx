"use client";
import { useEffect, useMemo, useState } from "react";
import { useParams } from "next/navigation";
import { createClient } from "@/lib/supabase/client";
import * as XLSX from "xlsx";
import { parseScenes, stripColor, type Scene } from "@/lib/scenes";
import { useI18n } from "@/lib/i18n/context";
import { Calendar, List, Columns2, Plus, MapPin, Clock, Film, ChevronLeft, ChevronRight, X, Pencil, ChevronUp, ChevronDown, Download, Printer } from "lucide-react";

type ShootDay = { id: string; day_number: number; shoot_date: string | null; location: string | null; location_address: string | null; parking: string | null; general_call: string | null; estimated_hours: number | null; notes: string | null };
type Strip = { id: string; shoot_day_id: string | null; scene_id: string; sort_order: number };
type CharTag = { element_id: string; scene_id: string | null };
type CharEl = { id: string; name: string; cast_member_id: string | null };

const MONTHS = ["January", "February", "March", "April", "May", "June", "July", "August", "September", "October", "November", "December"];
const DOW = ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"];

export default function SchedulePage() {
  const { projectId } = useParams<{ projectId: string }>();
  const supabase = createClient();
  const { t } = useI18n();
  const [view, setView] = useState<"strip" | "list" | "calendar">("strip");
  const [days, setDays] = useState<ShootDay[]>([]);
  const [scenes, setScenes] = useState<Scene[]>([]);
  const [strips, setStrips] = useState<Strip[]>([]);
  const [charTags, setCharTags] = useState<CharTag[]>([]);
  const [chars, setChars] = useState<CharEl[]>([]);
  const [calDate, setCalDate] = useState(new Date());
  const [addOpen, setAddOpen] = useState(false);
  const [editDay, setEditDay] = useState<ShootDay | null>(null);
  const [form, setForm] = useState({ shoot_date: "", location: "", location_address: "", parking: "", general_call: "07:00", estimated_hours: "8" });
  const [dragScene, setDragScene] = useState<string | null>(null);
  const [picked, setPicked] = useState<string | null>(null);
  const [orderMode, setOrderMode] = useState<"shooting" | "chrono">("shooting");
  const [projectTitle, setProjectTitle] = useState("Schedule");

  async function load() {
    const [{ data: d }, { data: sp }, { data: st }, { data: tg }, { data: el }, { data: proj }] = await Promise.all([
      supabase.from("majarra_shoot_days").select("*").eq("project_id", projectId).order("day_number"),
      supabase.from("majarra_screenplay").select("blocks").eq("project_id", projectId).single(),
      supabase.from("majarra_strips").select("*").eq("project_id", projectId).order("sort_order"),
      supabase.from("majarra_element_tags").select("element_id,scene_id").eq("project_id", projectId),
      supabase.from("majarra_elements").select("id,name,cast_member_id").eq("project_id", projectId).eq("category", "cast"),
      supabase.from("majarra_projects").select("title").eq("id", projectId).single(),
    ]);
    if (proj?.title) setProjectTitle(proj.title);
    setDays((d as ShootDay[]) ?? []);
    setScenes(parseScenes(sp?.blocks as any));
    setStrips((st as Strip[]) ?? []);
    setCharTags((tg as CharTag[]) ?? []);
    setChars((el as CharEl[]) ?? []);
  }
  useEffect(() => { load(); }, [projectId]);

  const sceneMap = useMemo(() => Object.fromEntries(scenes.map((s) => [s.id, s])), [scenes]);
  const charMap = useMemo(() => Object.fromEntries(chars.map((c) => [c.id, c])), [chars]);
  const stripByScene = useMemo(() => Object.fromEntries(strips.map((s) => [s.scene_id, s])), [strips]);

  function castNames(sceneId: string): string[] {
    const ids = Array.from(new Set(charTags.filter((t) => t.scene_id === sceneId).map((t) => t.element_id)));
    return ids.map((id) => charMap[id]?.name).filter(Boolean) as string[];
  }
  function castInScene(sceneId: string): string[] {
    return castNames(sceneId).map((n) => n.slice(0, 1).toUpperCase());
  }

  const unscheduled = scenes.filter((s) => !stripByScene[s.id] || !stripByScene[s.id].shoot_day_id);

  // scenes for a day, ordered per mode (shooting = strip sort_order; chrono = scene number)
  function dayItems(dayId: string): { scene: Scene; strip: Strip }[] {
    const items = strips
      .filter((s) => s.shoot_day_id === dayId)
      .map((s) => ({ scene: sceneMap[s.scene_id], strip: s }))
      .filter((x) => x.scene);
    items.sort((a, b) => orderMode === "chrono" ? a.scene.number - b.scene.number : a.strip.sort_order - b.strip.sort_order);
    return items;
  }
  const scenesForDay = (dayId: string) => dayItems(dayId).map((x) => x.scene);

  async function moveInDay(dayId: string, sceneId: string, dir: "up" | "down") {
    const items = strips.filter((s) => s.shoot_day_id === dayId).sort((a, b) => a.sort_order - b.sort_order);
    const idx = items.findIndex((s) => s.scene_id === sceneId);
    const j = dir === "up" ? idx - 1 : idx + 1;
    if (idx < 0 || j < 0 || j >= items.length) return;
    [items[idx], items[j]] = [items[j], items[idx]];
    const updates = items.map((s, i) => ({ id: s.id, sort_order: i }));
    setStrips((prev) => prev.map((s) => { const u = updates.find((u) => u.id === s.id); return u ? { ...s, sort_order: u.sort_order } : s; }));
    for (const u of updates) await supabase.from("majarra_strips").update({ sort_order: u.sort_order }).eq("id", u.id);
  }

  function openAdd() {
    setEditDay(null);
    setForm({ shoot_date: "", location: "", location_address: "", parking: "", general_call: "07:00", estimated_hours: "8" });
    setAddOpen(true);
  }
  function openEdit(day: ShootDay) {
    setEditDay(day);
    setForm({
      shoot_date: day.shoot_date?.slice(0, 10) ?? "",
      location: day.location ?? "",
      location_address: day.location_address ?? "",
      parking: day.parking ?? "",
      general_call: day.general_call ?? "07:00",
      estimated_hours: String(day.estimated_hours ?? 8),
    });
    setAddOpen(true);
  }
  async function saveDay(e: React.FormEvent) {
    e.preventDefault();
    const fields = {
      shoot_date: form.shoot_date || null,
      location: form.location || null,
      location_address: form.location_address || null,
      parking: form.parking || null,
      general_call: form.general_call || null,
      estimated_hours: parseFloat(form.estimated_hours) || 8,
    };
    if (editDay) {
      await supabase.from("majarra_shoot_days").update(fields).eq("id", editDay.id);
    } else {
      await supabase.from("majarra_shoot_days").insert({ project_id: projectId, day_number: days.length + 1, ...fields });
    }
    setAddOpen(false); setEditDay(null);
    setForm({ shoot_date: "", location: "", location_address: "", parking: "", general_call: "07:00", estimated_hours: "8" });
    load();
  }

  async function assignSceneToDay(sceneId: string, dayId: string | null) {
    setPicked(null);
    const existing = stripByScene[sceneId];
    // optimistic update
    setStrips((prev) => {
      if (dayId === null) return prev.filter((s) => s.scene_id !== sceneId);
      if (existing) return prev.map((s) => s.scene_id === sceneId ? { ...s, shoot_day_id: dayId } : s);
      return [...prev, { id: `tmp-${sceneId}`, scene_id: sceneId, shoot_day_id: dayId, sort_order: Date.now() % 100000 }];
    });
    if (dayId === null) {
      if (existing) await supabase.from("majarra_strips").delete().eq("id", existing.id);
    } else if (existing) {
      await supabase.from("majarra_strips").update({ shoot_day_id: dayId }).eq("id", existing.id);
    } else {
      await supabase.from("majarra_strips").insert({ project_id: projectId, scene_id: sceneId, shoot_day_id: dayId, sort_order: Date.now() % 100000 });
    }
    load();
  }

  async function removeDay(dayId: string) {
    if (!window.confirm(t("scDeleteDayConfirm"))) return;
    await supabase.from("majarra_shoot_days").delete().eq("id", dayId);
    load();
  }

  function exportXlsx() {
    const rows: Record<string, string | number>[] = [];
    days.forEach((day) => {
      dayItems(day.id).forEach((x, i) => {
        rows.push({
          Day: day.day_number,
          Date: day.shoot_date ? new Date(day.shoot_date).toLocaleDateString("en-US") : "",
          "Day Location": day.location ?? "",
          Order: i + 1,
          "Scene #": x.scene.number,
          "INT/EXT": x.scene.int_ext ?? "",
          Set: x.scene.location,
          "Day/Night": x.scene.day_night ?? "",
          Cast: castNames(x.scene.id).join(", "),
        });
      });
    });
    const ws = XLSX.utils.json_to_sheet(rows.length ? rows : [{ Day: "", Date: "", "Day Location": "", Order: "", "Scene #": "", "INT/EXT": "", Set: "", "Day/Night": "", Cast: "" }]);
    ws["!cols"] = [{ wch: 6 }, { wch: 14 }, { wch: 20 }, { wch: 6 }, { wch: 8 }, { wch: 8 }, { wch: 24 }, { wch: 10 }, { wch: 30 }];
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, "Schedule");
    XLSX.writeFile(wb, `${projectTitle.replace(/[^a-zA-Z0-9؀-ۿ]+/g, "_")}_schedule.xlsx`);
  }

  function printSchedule() {
    const esc = (s: string) => (s ?? "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
    const body = days.map((day) => {
      const items = dayItems(day.id);
      const rows = items.map((x, i) => {
        const color = stripColor(x.scene.int_ext, x.scene.day_night);
        return `<tr>
          <td class="ord">${i + 1}</td>
          <td><span class="dot" style="background:${color}"></span>${x.scene.number}</td>
          <td>${esc(x.scene.int_ext ?? "")}</td>
          <td>${esc(x.scene.location || x.scene.heading)}</td>
          <td>${esc(x.scene.day_night ?? "")}</td>
          <td>${esc(castNames(x.scene.id).join(", "))}</td>
        </tr>`;
      }).join("");
      return `<section class="day">
        <div class="dh">
          <span class="dn">Day ${String(day.day_number).padStart(2, "0")}</span>
          <span class="dd">${day.shoot_date ? new Date(day.shoot_date).toLocaleDateString("en-US", { weekday: "long", month: "long", day: "numeric" }) : "Date TBD"}</span>
          ${day.location ? `<span class="dl">📍 ${esc(day.location)}</span>` : ""}
          ${day.general_call ? `<span class="dc">Call ${esc(day.general_call)}</span>` : ""}
        </div>
        ${items.length ? `<table><thead><tr><th>#</th><th>Sc.</th><th>I/E</th><th>Set</th><th>D/N</th><th>Cast</th></tr></thead><tbody>${rows}</tbody></table>` : `<p class="empty">No scenes scheduled.</p>`}
      </section>`;
    }).join("");
    const html = `<!doctype html><html><head><meta charset="utf-8"><title>${esc(projectTitle)} — Schedule</title>
      <style>
        @page{size:A4;margin:0.6in;} *{box-sizing:border-box;} body{font-family:"Helvetica Neue",Arial,sans-serif;color:#131a28;}
        h1{font-size:18pt;border-bottom:2px solid #6b93c9;padding-bottom:8px;margin:0 0 4px;}
        .sub{font-size:9pt;color:#888;margin-bottom:14px;}
        .day{break-inside:avoid;margin-bottom:16px;}
        .dh{display:flex;align-items:baseline;gap:12px;background:#131a28;color:#f0f3fa;padding:6px 10px;border-radius:4px;}
        .dn{font-size:13pt;font-weight:700;color:#6b93c9;} .dd{font-size:10pt;} .dl{font-size:9pt;color:#bbb;} .dc{font-size:9pt;color:#bbb;margin-left:auto;}
        table{width:100%;border-collapse:collapse;margin-top:4px;}
        th{font-size:8pt;text-transform:uppercase;letter-spacing:.06em;color:#888;text-align:left;border-bottom:1px solid #ccc;padding:4px 6px;}
        td{font-size:9.5pt;border-bottom:1px solid #eee;padding:5px 6px;vertical-align:top;}
        td.ord{color:#aaa;width:24px;} .dot{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:5px;}
        .empty{font-size:9pt;color:#aaa;padding:6px;}
      </style></head><body>
      <h1>${esc(projectTitle)} — Shooting Schedule</h1>
      <div class="sub">${orderMode === "chrono" ? "Chronological (story) order" : "Shooting order"} · ${days.length} days · ${scenes.length - unscheduled.length}/${scenes.length} scenes scheduled</div>
      ${body}
      <script>window.onload=function(){window.focus();window.print();}</script></body></html>`;
    const w = window.open("", "_blank", "width=900,height=1000");
    if (!w) { alert("Allow pop-ups to print."); return; }
    w.document.open(); w.document.write(html); w.document.close();
  }

  const tab = (v: typeof view, Icon: any, label: string) => (
    <button onClick={() => setView(v)} style={{ display: "flex", alignItems: "center", gap: 5, padding: "5px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", color: view === v ? "var(--c-aab4cc)" : "var(--c-586b8a)", cursor: "pointer", borderRadius: 5, border: `1px solid ${view === v ? "var(--c-233149)" : "transparent"}`, background: view === v ? "var(--c-182032)" : "transparent" }}>
      <Icon size={13} /> {label}
    </button>
  );

  function StripCard({ sc, move }: { sc: Scene; move?: { up: () => void; down: () => void; canUp: boolean; canDown: boolean } }) {
    const color = stripColor(sc.int_ext, sc.day_night);
    const cast = castInScene(sc.id);
    const isPicked = picked === sc.id;
    const showArrows = move && orderMode === "shooting";
    return (
      <div draggable
        onDragStart={() => setDragScene(sc.id)} onDragEnd={() => setDragScene(null)}
        onClick={(e) => { e.stopPropagation(); setPicked((p) => p === sc.id ? null : sc.id); }}
        style={{ display: "flex", borderRadius: 5, overflow: "hidden", border: `1px solid ${isPicked ? "var(--c-6b93c9)" : "var(--c-233149)"}`, cursor: "pointer", background: isPicked ? "var(--c-221d12)" : "var(--c-161d2e)", opacity: dragScene === sc.id ? 0.4 : 1, userSelect: "none", boxShadow: isPicked ? "0 0 0 1px color-mix(in srgb, var(--c-6b93c9) 33%, transparent)" : "none" }}>
        <div style={{ width: 5, background: color, flexShrink: 0 }} />
        <div style={{ flex: 1, padding: "6px 8px", minWidth: 0 }}>
          <div style={{ display: "flex", alignItems: "center", gap: 5, marginBottom: 2 }}>
            <span style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-6b93c9)", fontWeight: 600, minWidth: 18 }}>{sc.number}</span>
            <span style={{ fontSize: 9, fontFamily: "DM Mono, monospace", padding: "1px 4px", borderRadius: 2, background: sc.int_ext === "EXT" ? "var(--c-1a2030)" : "var(--c-1a2236)", color: sc.int_ext === "EXT" ? "var(--c-6b9ae8)" : "var(--c-6b93c9)" }}>{sc.int_ext ?? "—"}</span>
            <span style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-aab4cc)", whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }}>{sc.location || sc.heading}</span>
          </div>
          <div style={{ display: "flex", alignItems: "center", gap: 4 }}>
            <span style={{ fontSize: 9, fontFamily: "DM Mono, monospace", color: "var(--c-586b8a)", flex: 1 }}>{sc.day_night ?? ""}</span>
            <div style={{ display: "flex" }}>
              {cast.slice(0, 5).map((i, k) => (
                <div key={k} style={{ width: 14, height: 14, borderRadius: "50%", background: "var(--c-2a1a1a)", color: "var(--c-e86a6a)", fontSize: 7, fontWeight: 700, display: "flex", alignItems: "center", justifyContent: "center", border: "1px solid var(--c-161d2e)", marginLeft: k ? -3 : 0 }}>{i}</div>
              ))}
            </div>
          </div>
        </div>
        {showArrows && (
          <div style={{ display: "flex", flexDirection: "column", borderLeft: "1px solid var(--c-233149)" }}>
            <button onClick={(e) => { e.stopPropagation(); move!.up(); }} disabled={!move!.canUp}
              style={{ flex: 1, background: "transparent", border: "none", color: move!.canUp ? "var(--c-7e8aa6)" : "var(--c-233149)", cursor: move!.canUp ? "pointer" : "default", padding: "0 4px", display: "flex", alignItems: "center" }}><ChevronUp size={12} /></button>
            <button onClick={(e) => { e.stopPropagation(); move!.down(); }} disabled={!move!.canDown}
              style={{ flex: 1, background: "transparent", border: "none", color: move!.canDown ? "var(--c-7e8aa6)" : "var(--c-233149)", cursor: move!.canDown ? "pointer" : "default", padding: "0 4px", display: "flex", alignItems: "center", borderTop: "1px solid var(--c-233149)" }}><ChevronDown size={12} /></button>
          </div>
        )}
      </div>
    );
  }

  return (
    <div style={{ display: "flex", flexDirection: "column", height: "100%", background: "var(--c-0a0e17)" }}>
      <div style={{ height: 48, background: "var(--c-0e131f)", borderBottom: "1px solid var(--c-182032)", display: "flex", alignItems: "center", padding: "0 16px", gap: 10, flexShrink: 0 }}>
        <div style={{ fontFamily: "Anton, sans-serif", fontSize: 17, letterSpacing: ".06em", color: "var(--c-e6ebf5)", flex: 1 }}>{t("schedule")}</div>
        <button onClick={printSchedule} disabled={!days.length} style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "5px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)", cursor: days.length ? "pointer" : "not-allowed", opacity: days.length ? 1 : 0.4, display: "flex", alignItems: "center", gap: 5 }}><Printer size={12} /> {t("cPrint")}</button>
        <button onClick={exportXlsx} disabled={!days.length} style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "5px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)", cursor: days.length ? "pointer" : "not-allowed", opacity: days.length ? 1 : 0.4, display: "flex", alignItems: "center", gap: 5 }}><Download size={12} /> {t("cExport")}</button>
        <button onClick={openAdd} style={{ background: "var(--c-6b93c9)", color: "var(--c-0a0e17)", border: "none", borderRadius: 6, padding: "6px 14px", fontSize: 11, fontFamily: "DM Mono, monospace", fontWeight: 500, cursor: "pointer", display: "flex", alignItems: "center", gap: 5 }}><Plus size={13} /> {t("scAddDay")}</button>
      </div>

      <div style={{ height: 40, background: "var(--c-0e131f)", borderBottom: "1px solid var(--c-182032)", display: "flex", alignItems: "center", padding: "0 16px", gap: 8, flexShrink: 0 }}>
        <div style={{ display: "flex", gap: 3 }}>
          {tab("strip", Columns2, t("scStripBoard"))}
          {tab("list", List, t("scList"))}
          {tab("calendar", Calendar, t("scCalendar"))}
        </div>
        {view !== "calendar" && (
          <div style={{ display: "flex", gap: 0, marginLeft: 12, border: "1px solid var(--c-233149)", borderRadius: 6, overflow: "hidden" }}>
            {([["shooting", t("scShooting")], ["chrono", t("scChrono")]] as const).map(([m, label]) => (
              <button key={m} onClick={() => setOrderMode(m)}
                style={{ padding: "5px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", cursor: "pointer", border: "none", background: orderMode === m ? "var(--c-141d2e)" : "transparent", color: orderMode === m ? "var(--c-6b93c9)" : "var(--c-586b8a)" }}>{label}</button>
            ))}
          </div>
        )}
        {view === "calendar" && (
          <div style={{ marginLeft: "auto", display: "flex", alignItems: "center", gap: 8, fontFamily: "DM Mono, monospace", fontSize: 12, color: "var(--c-7e8aa6)" }}>
            <button onClick={() => setCalDate(new Date(calDate.getFullYear(), calDate.getMonth() - 1, 1))} style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 5, padding: "3px 8px", color: "var(--c-61708e)", cursor: "pointer" }}><ChevronLeft size={13} /></button>
            <span style={{ color: "var(--c-aab4cc)", minWidth: 100, textAlign: "center" }}>{MONTHS[calDate.getMonth()]} {calDate.getFullYear()}</span>
            <button onClick={() => setCalDate(new Date(calDate.getFullYear(), calDate.getMonth() + 1, 1))} style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 5, padding: "3px 8px", color: "var(--c-61708e)", cursor: "pointer" }}><ChevronRight size={13} /></button>
          </div>
        )}
      </div>

      {view === "strip" && (
        <div style={{ flex: 1, display: "flex", flexDirection: "column", overflow: "hidden" }}>
        {picked && (
          <div style={{ background: "var(--c-141d2e)", borderBottom: "1px solid var(--c-233450)", padding: "8px 16px", display: "flex", alignItems: "center", gap: 10, flexShrink: 0 }}>
            <span style={{ fontSize: 12, color: "var(--c-6b93c9)", fontFamily: "DM Mono, monospace" }}>
              {t("scSceneWord")} {sceneMap[picked]?.number} {t("scPicked")}
            </span>
            <button onClick={() => setPicked(null)} style={{ marginLeft: "auto", background: "transparent", border: "1px solid var(--c-233450)", color: "var(--c-6b93c9)", borderRadius: 5, padding: "3px 10px", fontSize: 11, fontFamily: "DM Mono, monospace", cursor: "pointer" }}>{t("cCancel")}</button>
          </div>
        )}
        <div style={{ flex: 1, overflowX: "auto", overflowY: "hidden", background: "var(--c-131315)", padding: 16, display: "flex", gap: 10, alignItems: "flex-start" }}>
          <div style={{ width: 200, flexShrink: 0, display: "flex", flexDirection: "column", maxHeight: "100%" }}
            onClick={() => { if (picked) assignSceneToDay(picked, null); }}
            onDragOver={(e) => e.preventDefault()} onDrop={() => { if (dragScene) assignSceneToDay(dragScene, null); }}>
            <div style={{ background: "var(--c-141b2b)", border: `1px solid ${picked ? "color-mix(in srgb, var(--c-6b93c9) 33%, transparent)" : "var(--c-233149)"}`, borderRadius: 8, padding: "10px 12px", marginBottom: 6 }}>
              <div style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-586b8a)", textTransform: "uppercase", letterSpacing: ".1em" }}>{t("scUnscheduled")}</div>
              <div style={{ fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)", marginTop: 2 }}>{unscheduled.length} {t("scScenesWord")}</div>
            </div>
            <div style={{ flex: 1, overflowY: "auto", display: "flex", flexDirection: "column", gap: 4, paddingRight: 2 }}>
              {unscheduled.map((sc) => <StripCard key={sc.id} sc={sc} />)}
              {scenes.length === 0 && <p style={{ fontSize: 10, color: "var(--c-3d4c66)", fontFamily: "DM Mono, monospace", padding: 6 }}>{t("scNoScenes")}</p>}
            </div>
          </div>

          {days.map((day) => {
            const dayScenes = scenesForDay(day.id);
            return (
              <div key={day.id} style={{ width: 200, flexShrink: 0, display: "flex", flexDirection: "column", maxHeight: "100%" }}
                onClick={() => { if (picked) assignSceneToDay(picked, day.id); }}
                onDragOver={(e) => e.preventDefault()} onDrop={() => { if (dragScene) assignSceneToDay(dragScene, day.id); }}>
                <div style={{ background: "var(--c-141b2b)", border: `1px solid ${picked ? "color-mix(in srgb, var(--c-6b93c9) 33%, transparent)" : "var(--c-233149)"}`, borderRadius: 8, padding: "10px 12px", marginBottom: 6 }}>
                  <div style={{ display: "flex", justifyContent: "space-between", alignItems: "flex-start" }}>
                    <div style={{ fontFamily: "Anton, sans-serif", fontSize: 18, letterSpacing: ".06em", color: "var(--c-e6ebf5)", lineHeight: 1 }}>{t("scDay")} {String(day.day_number).padStart(2, "0")}</div>
                    <div style={{ display: "flex", gap: 4 }}>
                      <button onClick={(e) => { e.stopPropagation(); openEdit(day); }} title="Edit day" style={{ background: "transparent", border: "none", color: "var(--c-586b8a)", cursor: "pointer", padding: 0 }}><Pencil size={12} /></button>
                      <button onClick={(e) => { e.stopPropagation(); removeDay(day.id); }} title="Delete day" style={{ background: "transparent", border: "none", color: "var(--c-364563)", cursor: "pointer", padding: 0 }}><X size={13} /></button>
                    </div>
                  </div>
                  <div style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-61708e)", marginTop: 2 }}>{day.shoot_date ? new Date(day.shoot_date).toLocaleDateString("en-US", { weekday: "short", month: "short", day: "numeric" }) : t("scNoDate")}</div>
                  {day.location && <div style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)", marginTop: 3, whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }}>📍 {day.location}</div>}
                  <div style={{ display: "flex", gap: 8, marginTop: 8, paddingTop: 8, borderTop: "1px solid var(--c-1d2740)" }}>
                    <span style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-586b8a)", display: "flex", alignItems: "center", gap: 3 }}><Film size={11} /> {dayScenes.length}</span>
                    {day.general_call && <span style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-586b8a)", display: "flex", alignItems: "center", gap: 3 }}><Clock size={11} /> {day.general_call}</span>}
                  </div>
                </div>
                <div style={{ flex: 1, overflowY: "auto", display: "flex", flexDirection: "column", gap: 4, minHeight: 60, padding: 2, borderRadius: 6, border: dragScene ? "1px dashed color-mix(in srgb, var(--c-6b93c9) 27%, transparent)" : "1px dashed transparent" }}>
                  {dayItems(day.id).map((x, i, arr) => (
                    <StripCard key={x.scene.id} sc={x.scene}
                      move={{ up: () => moveInDay(day.id, x.scene.id, "up"), down: () => moveInDay(day.id, x.scene.id, "down"), canUp: i > 0, canDown: i < arr.length - 1 }} />
                  ))}
                </div>
              </div>
            );
          })}

          <div style={{ width: 170, flexShrink: 0 }}>
            <div onClick={() => setAddOpen(true)} style={{ border: "1px dashed var(--c-1d2740)", borderRadius: 8, padding: "20px 12px", textAlign: "center", cursor: "pointer", color: "var(--c-2d3b57)", display: "flex", flexDirection: "column", alignItems: "center", gap: 6 }}
              onMouseEnter={(e) => { e.currentTarget.style.borderColor = "var(--c-364563)"; e.currentTarget.style.color = "var(--c-586b8a)"; }}
              onMouseLeave={(e) => { e.currentTarget.style.borderColor = "var(--c-1d2740)"; e.currentTarget.style.color = "var(--c-2d3b57)"; }}>
              <Plus size={20} /><span style={{ fontSize: 10, fontFamily: "DM Mono, monospace", textTransform: "uppercase", letterSpacing: ".08em" }}>{t("scAddShootDay")}</span>
            </div>
          </div>
        </div>
        </div>
      )}

      {view === "list" && (
        <div style={{ flex: 1, overflowY: "auto", padding: 16, display: "flex", flexDirection: "column", gap: 10 }}>
          {days.length === 0 ? (
            <div style={{ padding: "60px 0", textAlign: "center" }}><p style={{ color: "var(--c-586b8a)", fontFamily: "DM Mono, monospace", fontSize: 13 }}>{t("scNoDays")}</p></div>
          ) : days.map((day) => {
            const dayScenes = scenesForDay(day.id);
            return (
              <div key={day.id} style={{ background: "var(--c-0f1521)", border: "1px solid var(--c-1d2740)", borderRadius: 10, overflow: "hidden" }}>
                <div style={{ display: "flex", alignItems: "center", gap: 12, padding: "12px 14px", borderBottom: dayScenes.length ? "1px solid var(--c-182032)" : "none" }}>
                  <div style={{ fontFamily: "Anton, sans-serif", fontSize: 20, letterSpacing: ".06em", color: "var(--c-e6ebf5)", minWidth: 60 }}>{t("scDay")} {String(day.day_number).padStart(2, "0")}</div>
                  <div style={{ fontSize: 12, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)", flex: 1 }}>{day.shoot_date ? new Date(day.shoot_date).toLocaleDateString("en-US", { weekday: "long", month: "long", day: "numeric" }) : t("scNoDateSet")}</div>
                  {day.location && <div style={{ fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-586b8a)", display: "flex", alignItems: "center", gap: 4 }}><MapPin size={11} />{day.location}</div>}
                  <div style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-586b8a)", display: "flex", alignItems: "center", gap: 3 }}><Film size={11} /> {dayScenes.length} sc</div>
                </div>
                {dayScenes.length > 0 && (
                  <div style={{ padding: "10px 14px", display: "flex", flexWrap: "wrap", gap: 6 }}>
                    {dayScenes.map((sc) => (
                      <span key={sc.id} style={{ display: "flex", alignItems: "center", gap: 5, padding: "4px 8px", borderRadius: 5, fontSize: 11, fontFamily: "DM Mono, monospace", border: "1px solid var(--c-233149)", color: "var(--c-aab4cc)" }}>
                        <span style={{ width: 5, height: 5, borderRadius: "50%", background: stripColor(sc.int_ext, sc.day_night) }} /> {sc.number}. {sc.location || sc.heading}
                      </span>
                    ))}
                  </div>
                )}
              </div>
            );
          })}
        </div>
      )}

      {view === "calendar" && (() => {
        const year = calDate.getFullYear(), month = calDate.getMonth();
        const firstDay = new Date(year, month, 1).getDay();
        const daysInMonth = new Date(year, month + 1, 0).getDate();
        const byDate: Record<string, ShootDay> = {};
        days.forEach((d) => { if (d.shoot_date) byDate[d.shoot_date.slice(0, 10)] = d; });
        return (
          <div style={{ flex: 1, display: "flex", flexDirection: "column", overflow: "hidden" }}>
            <div style={{ display: "grid", gridTemplateColumns: "repeat(7,1fr)", background: "var(--c-0e131f)", borderBottom: "1px solid var(--c-182032)" }}>
              {DOW.map((d) => <div key={d} style={{ padding: "8px 0", textAlign: "center", fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-3d4c66)", textTransform: "uppercase" }}>{d}</div>)}
            </div>
            <div style={{ flex: 1, display: "grid", gridTemplateColumns: "repeat(7,1fr)", gridTemplateRows: "repeat(6,1fr)" }}>
              {Array.from({ length: firstDay }).map((_, i) => <div key={`e${i}`} style={{ borderRight: "1px solid var(--c-141b2b)", borderBottom: "1px solid var(--c-141b2b)", opacity: 0.3 }} />)}
              {Array.from({ length: daysInMonth }).map((_, i) => {
                const dd = i + 1;
                const ds = `${year}-${String(month + 1).padStart(2, "0")}-${String(dd).padStart(2, "0")}`;
                const sd = byDate[ds];
                return (
                  <div key={dd} style={{ borderRight: "1px solid var(--c-141b2b)", borderBottom: "1px solid var(--c-141b2b)", padding: 6, background: sd ? "var(--c-0f1521)" : "transparent" }}>
                    <div style={{ fontSize: 11, fontFamily: "DM Mono, monospace", color: sd ? "var(--c-6b93c9)" : "var(--c-586b8a)", marginBottom: 4 }}>{dd}</div>
                    {sd && <span style={{ background: "var(--c-6b93c9)", color: "var(--c-0a0e17)", fontSize: 9, fontFamily: "DM Mono, monospace", padding: "2px 5px", borderRadius: 3, fontWeight: 500 }}>{t("scDay")} {sd.day_number} · {scenesForDay(sd.id).length}sc</span>}
                  </div>
                );
              })}
            </div>
          </div>
        );
      })()}

      <div style={{ height: 32, background: "var(--c-121824)", borderTop: "1px solid var(--c-293550)", display: "flex", alignItems: "center", padding: "0 16px", flexShrink: 0 }}>
        {[`${days.length} ${t("scShootDays")}`, `${scenes.length} ${t("scScenesWord")}`, `${unscheduled.length} ${t("scUnscheduledCount")}`].map((l, i) => (
          <div key={i} style={{ fontSize: 11, color: i === 2 && unscheduled.length ? "var(--c-e86a6a)" : "var(--c-7e8aa6)", fontFamily: "DM Mono, monospace", padding: "0 12px", borderRight: "1px solid var(--c-233149)", height: "100%", display: "flex", alignItems: "center", whiteSpace: "nowrap" }}>{l}</div>
        ))}
      </div>

      {addOpen && (
        <div style={{ position: "fixed", inset: 0, background: "rgba(0,0,0,0.7)", display: "flex", alignItems: "center", justifyContent: "center", zIndex: 50 }}>
          <div style={{ background: "var(--c-0e131f)", border: "1px solid var(--c-233149)", borderRadius: 12, width: 420, padding: 24 }}>
            <div style={{ fontFamily: "Anton, sans-serif", fontSize: 20, letterSpacing: ".08em", color: "var(--c-e6ebf5)", marginBottom: 18 }}>{editDay ? `${t("scEditDay")} ${String(editDay.day_number).padStart(2, "0")}` : t("scAddDayTitle")}</div>
            <form onSubmit={saveDay} style={{ display: "flex", flexDirection: "column", gap: 14 }}>
              {[[t("scDate"), "date", "shoot_date"], [t("scLocationName"), "text", "location"], [t("scAddress"), "text", "location_address"], [t("scParking"), "text", "parking"], [t("scGeneralCall"), "time", "general_call"], [t("scEstHours"), "number", "estimated_hours"]].map(([label, type, key]) => (
                <div key={key}>
                  <div style={{ fontSize: 10, color: "var(--c-586b8a)", textTransform: "uppercase", letterSpacing: ".1em", fontFamily: "DM Mono, monospace", marginBottom: 4 }}>{label}</div>
                  <input type={type} value={(form as any)[key]} onChange={(e) => setForm((p) => ({ ...p, [key]: e.target.value }))} style={{ width: "100%", background: "var(--c-0a0e17)", border: "1px solid var(--c-233149)", borderRadius: 4, padding: "8px 12px", fontSize: 13, color: "var(--c-e6ebf5)", fontFamily: "DM Mono, monospace" }} />
                </div>
              ))}
              <div style={{ display: "flex", justifyContent: "flex-end", gap: 10 }}>
                <button type="button" onClick={() => { setAddOpen(false); setEditDay(null); }} style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "7px 14px", fontSize: 12, color: "var(--c-61708e)", cursor: "pointer", fontFamily: "DM Mono, monospace" }}>{t("cCancel")}</button>
                <button type="submit" style={{ background: "var(--c-6b93c9)", color: "var(--c-0a0e17)", border: "none", borderRadius: 6, padding: "7px 16px", fontSize: 12, fontWeight: 500, cursor: "pointer", fontFamily: "DM Mono, monospace" }}>{editDay ? t("cSave") : t("scAddDayBtn")}</button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
