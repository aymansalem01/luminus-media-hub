"use client";
import { useEffect, useMemo, useState } from "react";
import { useParams } from "next/navigation";
import { createClient } from "@/lib/supabase/client";
import { parseScenes, stripColor, type Scene } from "@/lib/scenes";
import { CATEGORIES } from "@/lib/breakdown";
import { MapPin, Printer, FileDown } from "lucide-react";

type ShootDay = { id: string; day_number: number; shoot_date: string | null; location: string | null; location_address: string | null; parking: string | null; general_call: string | null; estimated_hours: number | null; notes: string | null };

const mapsUrl = (q: string) => `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(q)}`;
type Strip = { shoot_day_id: string | null; scene_id: string; sort_order: number };
type Tag = { element_id: string; scene_id: string | null };
type El = { id: string; name: string; category: string; cast_member_id: string | null };
type Crew = { id: string; name: string; name_ar: string | null; role: string | null; department: string | null; email: string | null; phone: string | null; status: string | null };

export default function CallSheetsPage() {
  const { projectId } = useParams<{ projectId: string }>();
  const supabase = createClient();
  const [days, setDays] = useState<ShootDay[]>([]);
  const [scenes, setScenes] = useState<Scene[]>([]);
  const [strips, setStrips] = useState<Strip[]>([]);
  const [tags, setTags] = useState<Tag[]>([]);
  const [els, setEls] = useState<El[]>([]);
  const [crew, setCrew] = useState<Crew[]>([]);
  const [title, setTitle] = useState("Project");
  const [selDay, setSelDay] = useState<string | null>(null);
  const [lang, setLang] = useState<"EN" | "AR" | "Both">("EN");

  async function load() {
    const [{ data: d }, { data: sp }, { data: st }, { data: tg }, { data: el }, { data: cr }, { data: pr }] = await Promise.all([
      supabase.from("majarra_shoot_days").select("*").eq("project_id", projectId).order("day_number"),
      supabase.from("majarra_screenplay").select("blocks").eq("project_id", projectId).single(),
      supabase.from("majarra_strips").select("shoot_day_id,scene_id,sort_order").eq("project_id", projectId).order("sort_order"),
      supabase.from("majarra_element_tags").select("element_id,scene_id").eq("project_id", projectId),
      supabase.from("majarra_elements").select("id,name,category,cast_member_id").eq("project_id", projectId),
      supabase.from("majarra_crew").select("*").eq("project_id", projectId),
      supabase.from("majarra_projects").select("title").eq("id", projectId).single(),
    ]);
    setDays((d as ShootDay[]) ?? []);
    setScenes(parseScenes(sp?.blocks as any));
    setStrips((st as Strip[]) ?? []);
    setTags((tg as Tag[]) ?? []);
    setEls((el as El[]) ?? []);
    setCrew((cr as Crew[]) ?? []);
    if (pr?.title) setTitle(pr.title);
    if (d && d.length && !selDay) setSelDay((d as ShootDay[])[0].id);
  }
  useEffect(() => { load(); }, [projectId]);

  const sceneMap = useMemo(() => Object.fromEntries(scenes.map((s) => [s.id, s])), [scenes]);
  const elMap = useMemo(() => Object.fromEntries(els.map((e) => [e.id, e])), [els]);
  const charMap = useMemo(() => Object.fromEntries(els.filter((e) => e.category === "cast").map((c) => [c.id, c])), [els]);
  const crewMap = useMemo(() => Object.fromEntries(crew.map((c) => [c.id, c])), [crew]);

  const day = days.find((d) => d.id === selDay) || null;

  function daySceneList(dayId: string): Scene[] {
    return strips.filter((s) => s.shoot_day_id === dayId).sort((a, b) => a.sort_order - b.sort_order)
      .map((s) => sceneMap[s.scene_id]).filter(Boolean) as Scene[];
  }

  // cast needed on the day: characters tagged in the day's scenes → actor + which scenes
  function dayCast(dayId: string) {
    const sceneIds = new Set(daySceneList(dayId).map((s) => s.id));
    const numById = Object.fromEntries(scenes.map((s) => [s.id, s.number]));
    const map: Record<string, { character: string; actorId: string | null; scenes: number[] }> = {};
    tags.forEach((t) => {
      if (!t.scene_id || !sceneIds.has(t.scene_id)) return;
      const ch = charMap[t.element_id];
      if (!ch) return; // only cast characters
      const entry = (map[ch.id] ??= { character: ch.name, actorId: ch.cast_member_id, scenes: [] });
      const n = numById[t.scene_id];
      if (n && !entry.scenes.includes(n)) entry.scenes.push(n);
    });
    return Object.values(map).map((e) => ({ ...e, scenes: e.scenes.sort((a, b) => a - b) }));
  }

  // Non-cast breakdown elements needed on the day, grouped by category, with scene numbers.
  function dayElements(dayId: string) {
    const sceneIds = new Set(daySceneList(dayId).map((s) => s.id));
    const numById = Object.fromEntries(scenes.map((s) => [s.id, s.number]));
    // category → element name → scene numbers
    const byCat: Record<string, Record<string, Set<number>>> = {};
    tags.forEach((t) => {
      if (!t.scene_id || !sceneIds.has(t.scene_id)) return;
      const el = elMap[t.element_id];
      if (!el || el.category === "cast") return; // cast shown separately
      const cat = (byCat[el.category] ??= {});
      const set = (cat[el.name] ??= new Set());
      const n = numById[t.scene_id];
      if (n) set.add(n);
    });
    // ordered by CATEGORIES, return [{key,label,labelAr,color,items:[{name,scenes}]}]
    return CATEGORIES
      .filter((c) => byCat[c.key])
      .map((c) => ({
        ...c,
        items: Object.entries(byCat[c.key])
          .map(([name, set]) => ({ name, scenes: Array.from(set).sort((a, b) => a - b) }))
          .sort((a, b) => a.name.localeCompare(b.name)),
      }));
  }

  const dayCrew = crew.filter((c) => c.department !== "Cast" && (c.status ?? "confirmed") !== "declined");

  function nameWith(en: string, ar: string | null) {
    if (lang === "AR" && ar) return ar;
    if (lang === "Both" && ar) return `${en} · ${ar}`;
    return en;
  }

  function printCallSheet() {
    if (!day) return;
    const esc = (s: string) => (s ?? "").replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
    const scs = daySceneList(day.id);
    const cast = dayCast(day.id);
    const dateStr = day.shoot_date ? new Date(day.shoot_date).toLocaleDateString("en-US", { weekday: "long", month: "long", day: "numeric", year: "numeric" }) : "Date TBD";

    const sceneRows = scs.map((s) => `<tr><td><span class="dot" style="background:${stripColor(s.int_ext, s.day_night)}"></span>${s.number}</td><td>${esc(s.int_ext ?? "")}</td><td>${esc(s.location || s.heading)}</td><td>${esc(s.day_night ?? "")}</td></tr>`).join("");
    const castRows = cast.map((c) => { const a = c.actorId ? crewMap[c.actorId] : null; return `<tr><td>${esc(c.character)}</td><td>${a ? esc(nameWith(a.name, a.name_ar)) : "<i>uncast</i>"}</td><td>${a?.phone ? esc(a.phone) : ""}</td><td>${esc(day!.general_call ?? "")}</td><td>${c.scenes.join(", ")}</td></tr>`; }).join("");
    const crewRows = dayCrew.map((c) => `<tr><td>${esc(nameWith(c.name, c.name_ar))}</td><td>${esc(c.role ?? "")}</td><td>${esc(c.department ?? "")}</td><td>${esc(c.phone ?? "")}</td><td>${esc(day!.general_call ?? "")}</td></tr>`).join("");
    const reqList = dayElements(day.id);
    const reqRows = reqList.map((c) => `<tr><td style="white-space:nowrap"><span class="dot" style="background:${c.color}"></span>${esc(c.label)}</td><td>${c.items.map((it) => `${esc(it.name)} <span style="color:#aaa">(${it.scenes.join(",")})</span>`).join(" · ")}</td></tr>`).join("");

    const html = `<!doctype html><html><head><meta charset="utf-8"><title>${esc(title)} — Day ${day.day_number} Call Sheet</title>
    <style>
      @page{size:A4;margin:0.6in;} *{box-sizing:border-box;} body{font-family:"Helvetica Neue",Arial,sans-serif;color:#131a28;}
      .hdr{display:flex;justify-content:space-between;align-items:flex-start;background:#131a28;color:#f0f3fa;padding:16px 20px;border-radius:6px;}
      .ttl{font-size:18pt;font-weight:700;color:#6b93c9;} .sub{font-size:9pt;color:#999;}
      .day{font-size:26pt;font-weight:700;text-align:right;} .date{font-size:9pt;color:#bbb;text-align:right;}
      .meta{display:grid;grid-template-columns:repeat(4,1fr);gap:8px;margin:12px 0;}
      .mi{border:1px solid #ddd;border-radius:5px;padding:7px 9px;} .ml{font-size:7.5pt;text-transform:uppercase;letter-spacing:.08em;color:#999;} .mv{font-size:11pt;font-weight:600;}
      h2{font-size:9pt;text-transform:uppercase;letter-spacing:.1em;color:#3a5d8c;border-bottom:1px solid #c2cadd;padding-bottom:3px;margin:16px 0 6px;}
      table{width:100%;border-collapse:collapse;} th{font-size:7.5pt;text-transform:uppercase;color:#999;text-align:left;border-bottom:1px solid #ccc;padding:4px 6px;}
      td{font-size:9.5pt;border-bottom:1px solid #eee;padding:5px 6px;} .dot{display:inline-block;width:8px;height:8px;border-radius:50%;margin-right:5px;}
      .loc{background:#ecf0f8;border:1px solid #c2cadd;border-radius:5px;padding:10px 12px;font-size:10pt;}
      .notes{background:#f2f7ff;border:1px solid #cdd9ef;border-radius:5px;padding:10px 12px;font-size:10pt;font-style:italic;color:#586b8a;}
    </style></head><body>
      <div class="hdr">
        <div><div class="ttl">${esc(title)}</div><div class="sub">Call Sheet — Confidential</div></div>
        <div><div class="day">Day ${String(day.day_number).padStart(2, "0")}</div><div class="date">${dateStr}</div></div>
      </div>
      <div class="meta">
        <div class="mi"><div class="ml">General Call</div><div class="mv">${esc(day.general_call ?? "TBD")}</div></div>
        <div class="mi"><div class="ml">Est. Hours</div><div class="mv">${day.estimated_hours ?? "—"}h</div></div>
        <div class="mi"><div class="ml">Scenes</div><div class="mv">${scs.length}</div></div>
        <div class="mi"><div class="ml">Location</div><div class="mv" style="font-size:9pt">${esc(day.location ?? "TBD")}</div></div>
      </div>
      <h2>Scenes</h2>
      <table><thead><tr><th>Sc.</th><th>I/E</th><th>Set</th><th>D/N</th></tr></thead><tbody>${sceneRows || `<tr><td colspan=4><i>No scenes scheduled</i></td></tr>`}</tbody></table>
      <h2>Cast</h2>
      <table><thead><tr><th>Character</th><th>Actor</th><th>Phone</th><th>Call</th><th>Scenes</th></tr></thead><tbody>${castRows || `<tr><td colspan=5><i>No cast</i></td></tr>`}</tbody></table>
      <h2>Crew</h2>
      <table><thead><tr><th>Name</th><th>Role</th><th>Dept</th><th>Phone</th><th>Call</th></tr></thead><tbody>${crewRows || `<tr><td colspan=5><i>No crew</i></td></tr>`}</tbody></table>
      <h2>Production Requirements</h2>
      <table><thead><tr><th>Dept</th><th>Items (scenes)</th></tr></thead><tbody>${reqRows || `<tr><td colspan=2><i>No elements tagged</i></td></tr>`}</tbody></table>
      ${day.location || day.location_address ? `<h2>Location</h2><div class="loc">
        <div style="font-weight:600">${esc(day.location ?? "")}</div>
        ${day.location_address ? `<div style="font-size:9pt"><a href="${mapsUrl(day.location_address)}" style="color:#1a6fc4">📍 ${esc(day.location_address)}</a></div>` : ""}
        ${day.parking ? `<div style="font-size:9pt;color:#555">Parking: ${esc(day.parking)}</div>` : ""}
      </div>` : ""}
      ${day.notes ? `<h2>Notes</h2><div class="notes">${esc(day.notes)}</div>` : ""}
      <script>window.onload=function(){window.focus();window.print();}</script></body></html>`;
    const w = window.open("", "_blank", "width=900,height=1000");
    if (!w) { alert("Allow pop-ups to print."); return; }
    w.document.open(); w.document.write(html); w.document.close();
  }

  const scs = day ? daySceneList(day.id) : [];
  const cast = day ? dayCast(day.id) : [];
  const reqs = day ? dayElements(day.id) : [];

  return (
    <div style={{ display: "flex", flexDirection: "column", height: "100%", background: "var(--c-0a0e17)" }}>
      {/* Topbar */}
      <div style={{ height: 48, background: "var(--c-0e131f)", borderBottom: "1px solid var(--c-182032)", display: "flex", alignItems: "center", padding: "0 16px", gap: 10, flexShrink: 0 }}>
        <div style={{ fontFamily: "Anton, sans-serif", fontSize: 17, letterSpacing: ".06em", color: "var(--c-e6ebf5)", flex: 1 }}>Call Sheets</div>
        <div style={{ display: "flex", background: "var(--c-141b2b)", border: "1px solid var(--c-233149)", borderRadius: 5, overflow: "hidden" }}>
          {(["EN", "AR", "Both"] as const).map((l) => (
            <button key={l} onClick={() => setLang(l)} style={{ padding: "5px 9px", fontSize: 10, fontFamily: "DM Mono, monospace", color: lang === l ? "var(--c-6b93c9)" : "var(--c-586b8a)", cursor: "pointer", border: "none", background: lang === l ? "var(--c-233149)" : "transparent" }}>{l}</button>
          ))}
        </div>
        <button onClick={printCallSheet} disabled={!day} style={{ background: "var(--c-6b93c9)", color: "var(--c-0a0e17)", border: "none", borderRadius: 6, padding: "6px 14px", fontSize: 11, fontFamily: "DM Mono, monospace", fontWeight: 500, cursor: day ? "pointer" : "not-allowed", opacity: day ? 1 : 0.4, display: "flex", alignItems: "center", gap: 5 }}><Printer size={13} /> Print / PDF</button>
      </div>

      <div style={{ flex: 1, display: "flex", overflow: "hidden" }}>
        {/* Day list */}
        <div style={{ width: 150, background: "var(--c-0e131f)", borderRight: "1px solid var(--c-182032)", display: "flex", flexDirection: "column", flexShrink: 0 }}>
          <div style={{ padding: "10px 12px", borderBottom: "1px solid var(--c-182032)", fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-586b8a)", textTransform: "uppercase", letterSpacing: ".1em" }}>Shoot Days</div>
          <div style={{ flex: 1, overflowY: "auto" }}>
            {days.length === 0 ? (
              <p style={{ padding: "16px 12px", fontSize: 11, color: "var(--c-3d4c66)", fontFamily: "DM Mono, monospace", lineHeight: 1.5 }}>No shoot days. Add them in Schedule.</p>
            ) : days.map((d) => (
              <div key={d.id} onClick={() => setSelDay(d.id)} style={{ padding: "10px 12px", cursor: "pointer", borderLeft: `2px solid ${selDay === d.id ? "var(--c-6b93c9)" : "transparent"}`, background: selDay === d.id ? "var(--c-141d2e)" : "transparent", borderBottom: "1px solid var(--c-121824)" }}>
                <div style={{ fontFamily: "Anton, sans-serif", fontSize: 15, letterSpacing: ".06em", color: "var(--c-e6ebf5)" }}>Day {String(d.day_number).padStart(2, "0")}</div>
                <div style={{ fontSize: 9, fontFamily: "DM Mono, monospace", color: "var(--c-586b8a)", marginTop: 2 }}>{d.shoot_date ? new Date(d.shoot_date).toLocaleDateString("en-US", { month: "short", day: "numeric" }) : "no date"} · {daySceneList(d.id).length}sc</div>
              </div>
            ))}
          </div>
        </div>

        {/* Preview */}
        <div style={{ flex: 1, overflowY: "auto", background: "var(--c-141b2b)", display: "flex", justifyContent: "center", padding: 20 }}>
          {!day ? (
            <div style={{ display: "flex", alignItems: "center", justifyContent: "center", flex: 1 }}>
              <p style={{ color: "var(--c-586b8a)", fontFamily: "DM Mono, monospace", fontSize: 13 }}>{days.length ? "Select a shoot day." : "Add shoot days in Schedule first."}</p>
            </div>
          ) : (
            <div style={{ width: "100%", maxWidth: 640, background: "var(--paper-bg)", borderRadius: 4, color: "var(--paper-text)", overflow: "hidden", height: "fit-content" }}>
              {/* header */}
              <div style={{ background: "var(--paper-text)", color: "var(--paper-bg)", padding: "18px 22px", display: "flex", justifyContent: "space-between", alignItems: "flex-start" }}>
                <div><div style={{ fontFamily: "Anton, sans-serif", fontSize: 22, letterSpacing: ".06em", color: "var(--c-6b93c9)" }}>{title}</div><div style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "#888" }}>Call Sheet — Confidential</div></div>
                <div style={{ textAlign: "right" }}><div style={{ fontFamily: "Anton, sans-serif", fontSize: 30, color: "var(--paper-bg)", lineHeight: 1 }}>Day {String(day.day_number).padStart(2, "0")}</div><div style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "#999", marginTop: 3 }}>{day.shoot_date ? new Date(day.shoot_date).toLocaleDateString("en-US", { weekday: "long", month: "long", day: "numeric" }) : "Date TBD"}</div></div>
              </div>
              <div style={{ padding: "16px 22px" }}>
                <div style={{ display: "grid", gridTemplateColumns: "repeat(4,1fr)", gap: 8, marginBottom: 14 }}>
                  {[["General Call", day.general_call ?? "TBD"], ["Hours", `${day.estimated_hours ?? "—"}h`], ["Scenes", String(scs.length)], ["Location", day.location ?? "TBD"]].map(([l, v]) => (
                    <div key={l} style={{ border: "1px solid #ddd", borderRadius: 5, padding: "7px 9px" }}><div style={{ fontSize: 8, textTransform: "uppercase", letterSpacing: ".08em", color: "#999", fontFamily: "DM Mono, monospace" }}>{l}</div><div style={{ fontSize: 11, fontWeight: 600, marginTop: 2 }}>{v}</div></div>
                  ))}
                </div>

                <Section label="Scenes">
                  <Table head={["Sc.", "I/E", "Set", "D/N"]} rows={scs.map((s) => [<span key="n"><span style={{ display: "inline-block", width: 8, height: 8, borderRadius: "50%", background: stripColor(s.int_ext, s.day_night), marginRight: 5 }} />{s.number}</span>, s.int_ext ?? "", s.location || s.heading, s.day_night ?? ""])} empty="No scenes scheduled (assign in Schedule)." />
                </Section>

                <Section label="Cast">
                  <Table head={["Character", "Actor", "Call", "Scenes"]} rows={cast.map((c) => { const a = c.actorId ? crewMap[c.actorId] : null; return [c.character, a ? nameWith(a.name, a.name_ar) : <i key="u" style={{ color: "#aaa" }}>uncast</i>, day.general_call ?? "", c.scenes.join(", ")]; })} empty="No cast tagged in these scenes." />
                </Section>

                <Section label="Crew">
                  <Table head={["Name", "Role", "Dept", "Call"]} rows={dayCrew.map((c) => [nameWith(c.name, c.name_ar), c.role ?? "", c.department ?? "", day.general_call ?? ""])} empty="No crew added." />
                </Section>

                <Section label="Production Requirements">
                  {reqs.length === 0 ? (
                    <p style={{ fontSize: 11, color: "#aaa", fontStyle: "italic", padding: "2px 0" }}>No elements tagged in these scenes (tag props, wardrobe, vehicles… in the Breakdown).</p>
                  ) : (
                    <div style={{ display: "flex", flexDirection: "column", gap: 8 }}>
                      {reqs.map((c) => (
                        <div key={c.key} style={{ display: "flex", gap: 8, alignItems: "baseline" }}>
                          <span style={{ flexShrink: 0, width: 92, display: "flex", alignItems: "center", gap: 5, fontSize: 9, textTransform: "uppercase", letterSpacing: ".06em", color: "#666", fontFamily: "DM Mono, monospace" }}>
                            <span style={{ width: 7, height: 7, borderRadius: "50%", background: c.color, flexShrink: 0 }} />{c.label}
                          </span>
                          <div style={{ flex: 1, fontSize: 11, color: "var(--c-233149)", lineHeight: 1.6 }}>
                            {c.items.map((it, i) => (
                              <span key={it.name}>
                                {i > 0 && <span style={{ color: "#bbb" }}>  ·  </span>}
                                {it.name}
                                <span style={{ color: "#aaa", fontSize: 9 }}> ({it.scenes.join(",")})</span>
                              </span>
                            ))}
                          </div>
                        </div>
                      ))}
                    </div>
                  )}
                </Section>

                {(day.location || day.location_address) && (
                  <Section label="Location">
                    <div style={{ background: "var(--paper-bg2)", border: "1px solid var(--paper-line)", borderRadius: 5, padding: "10px 12px", fontSize: 12 }}>
                      <div style={{ display: "flex", alignItems: "center", gap: 8 }}>
                        <MapPin size={14} />
                        <div style={{ flex: 1 }}>
                          {day.location && <div style={{ fontWeight: 600 }}>{day.location}</div>}
                          {/* the address IS the link — tap it to open Maps */}
                          {day.location_address && (
                            <a href={mapsUrl(day.location_address)} target="_blank" rel="noreferrer"
                              title="Open in Google Maps"
                              style={{ display: "inline-block", fontSize: 11, color: "var(--c-1a6fc4)", textDecoration: "underline" }}>
                              {day.location_address} ↗
                            </a>
                          )}
                          {day.parking && <div style={{ fontSize: 11, color: "#555" }}>Parking: {day.parking}</div>}
                        </div>
                      </div>
                    </div>
                  </Section>
                )}
                {day.notes && <Section label="Notes"><div style={{ background: "var(--paper-bg2)", border: "1px solid var(--paper-line)", borderRadius: 5, padding: "10px 12px", fontSize: 12, fontStyle: "italic", color: "var(--c-586b8a)" }}>{day.notes}</div></Section>}
              </div>
            </div>
          )}
        </div>
      </div>

      {/* Status bar */}
      <div style={{ height: 32, background: "var(--c-121824)", borderTop: "1px solid var(--c-293550)", display: "flex", alignItems: "center", padding: "0 16px", flexShrink: 0 }}>
        {[`${days.length} days`, day ? `${scs.length} scenes` : "—", day ? `${cast.length} cast` : "—", `${dayCrew.length} crew`].map((l, i) => (
          <div key={i} style={{ fontSize: 11, color: "var(--c-7e8aa6)", fontFamily: "DM Mono, monospace", padding: "0 12px", borderRight: "1px solid var(--c-233149)", height: "100%", display: "flex", alignItems: "center", whiteSpace: "nowrap" }}>{l}</div>
        ))}
      </div>
    </div>
  );
}

function Section({ label, children }: { label: string; children: React.ReactNode }) {
  return (
    <div style={{ marginBottom: 14 }}>
      <div style={{ fontSize: 9, textTransform: "uppercase", letterSpacing: ".1em", color: "var(--c-3a5d8c)", fontFamily: "DM Mono, monospace", borderBottom: "1px solid var(--paper-line)", paddingBottom: 3, marginBottom: 6 }}>{label}</div>
      {children}
    </div>
  );
}

function Table({ head, rows, empty }: { head: string[]; rows: React.ReactNode[][]; empty: string }) {
  if (rows.length === 0) return <p style={{ fontSize: 11, color: "#aaa", fontStyle: "italic", padding: "2px 0" }}>{empty}</p>;
  return (
    <table style={{ width: "100%", borderCollapse: "collapse" }}>
      <thead><tr>{head.map((h) => <th key={h} style={{ fontSize: 8, textTransform: "uppercase", color: "#999", textAlign: "left", borderBottom: "1px solid #ccc", padding: "4px 6px", fontFamily: "DM Mono, monospace" }}>{h}</th>)}</tr></thead>
      <tbody>{rows.map((r, i) => <tr key={i}>{r.map((c, j) => <td key={j} style={{ fontSize: 11, borderBottom: "1px solid var(--c-e2e8f3)", padding: "5px 6px", color: "var(--c-233149)" }}>{c}</td>)}</tr>)}</tbody>
    </table>
  );
}
