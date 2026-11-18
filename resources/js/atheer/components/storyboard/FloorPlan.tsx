"use client";

// Floor Plan — top-down blocking diagram for a scene (AD / gaffer sheet).
// Per scene, symbol-based (no freehand): numbered cameras with real lens
// coverage wedges, lights by type with throw direction, actors, set pieces.
// Drag to place, rotate/scale/label in the panel, print with a legend.

import { useEffect, useMemo, useRef, useState } from "react";
import { createClient } from "@/lib/supabase/client";
import { Trash2, RotateCw, Printer, Copy } from "lucide-react";

export type PlanItem = {
  id: string;
  type: string;      // symbol id (see SYMBOLS)
  x: number; y: number;   // metres, origin at plan centre
  rot: number;       // degrees, 0 = pointing "up" the page
  scale: number;
  label?: string;
  focal?: number;    // cameras only — drives the coverage wedge
};

const CAMERA_TYPES = [
  { id: "cam",       label: "Camera" },
  { id: "cam-dolly", label: "Camera · Dolly" },
  { id: "cam-crane", label: "Camera · Crane/Jib" },
  { id: "cam-hand",  label: "Camera · Handheld" },
];
const LIGHT_TYPES = [
  { id: "light-key",       label: "Key" },
  { id: "light-fill",      label: "Fill" },
  { id: "light-back",      label: "Back / Rim" },
  { id: "light-hmi",       label: "HMI" },
  { id: "light-led",       label: "LED Panel" },
  { id: "light-kino",      label: "Kino / Tube" },
  { id: "light-practical", label: "Practical" },
  { id: "light-bounce",    label: "Bounce / Neg" },
];
const SET_TYPES = [
  { id: "actor",  label: "Actor" },
  { id: "wall",   label: "Wall" },
  { id: "door",   label: "Door" },
  { id: "window", label: "Window" },
  { id: "table",  label: "Table" },
  { id: "chair",  label: "Chair" },
  { id: "sofa",   label: "Sofa" },
  { id: "bed",    label: "Bed" },
  { id: "car",    label: "Car" },
  { id: "tree",   label: "Tree" },
];
const FOCALS = [18, 24, 35, 50, 85, 135, 200];

// horizontal field of view (deg) for a full-frame 36mm sensor
const fovFor = (focal: number) => 2 * Math.atan(36 / (2 * focal)) * (180 / Math.PI);

const LIGHT_FILL: Record<string, string> = {
  "light-key": "#ffd76a", "light-fill": "#ffeab0", "light-back": "#bcd7ff",
  "light-hmi": "#9fd0ff", "light-led": "#c9f0d0", "light-kino": "#d9ffe6",
  "light-practical": "#ffcf9a", "light-bounce": "#ffffff",
};

function uid() { return Math.random().toString(36).slice(2, 10); }
const isCam = (t: string) => t.startsWith("cam");
const isLight = (t: string) => t.startsWith("light");

// ── one symbol, drawn in metres (SVG user units = metres) ──────────────────
function Symbol({ it, n, selected }: { it: PlanItem; n: number | null; selected: boolean }) {
  const s = it.scale || 1;
  const stroke = selected ? "#2a5aa0" : "#1a1a1a";
  const sw = selected ? 0.06 : 0.04;

  if (isCam(it.type)) {
    const fov = fovFor(it.focal || 35);
    const R = 4.2;                                  // wedge length (m)
    const half = (fov / 2) * (Math.PI / 180);
    const x1 = Math.sin(-half) * R, y1 = -Math.cos(-half) * R;
    const x2 = Math.sin(half) * R,  y2 = -Math.cos(half) * R;
    return (
      <g>
        {/* coverage wedge */}
        <path d={`M0 0 L${x1} ${y1} A${R} ${R} 0 0 1 ${x2} ${y2} Z`}
          fill="rgba(107,147,201,.18)" stroke="#6b93c9" strokeWidth={0.03} strokeDasharray="0.18 0.12" />
        {/* body */}
        <g transform={`scale(${s})`}>
          <rect x={-0.36} y={-0.26} width={0.72} height={0.52} fill="#fff" stroke={stroke} strokeWidth={sw} />
          <path d="M0.36 -0.16 L0.66 -0.3 L0.66 0.3 L0.36 0.16 Z" fill="#fff" stroke={stroke} strokeWidth={sw} />
          {it.type === "cam-dolly" && <rect x={-0.5} y={0.3} width={1.0} height={0.14} fill="none" stroke={stroke} strokeWidth={sw} />}
          {it.type === "cam-crane" && <line x1={0} y1={0.26} x2={0} y2={1.1} stroke={stroke} strokeWidth={sw} />}
          {it.type === "cam-hand" && <circle cx={0} cy={0.45} r={0.16} fill="none" stroke={stroke} strokeWidth={sw} />}
          {n != null && <text x={0} y={0.1} textAnchor="middle" fontSize={0.34} fontWeight={700} fill={stroke}>{n}</text>}
        </g>
      </g>
    );
  }

  if (isLight(it.type)) {
    const fill = LIGHT_FILL[it.type] || "#ffd76a";
    return (
      <g transform={`scale(${s})`}>
        {/* throw direction */}
        <path d="M0 -0.34 L0.5 -1.5 L-0.5 -1.5 Z" fill="rgba(255,200,80,.20)" stroke="#c9a13a" strokeWidth={0.025} strokeDasharray="0.14 0.1" />
        {it.type === "light-kino"
          ? <rect x={-0.5} y={-0.16} width={1.0} height={0.32} fill={fill} stroke={stroke} strokeWidth={sw} />
          : it.type === "light-bounce"
          ? <rect x={-0.55} y={-0.08} width={1.1} height={0.16} fill={fill} stroke={stroke} strokeWidth={sw} />
          : it.type === "light-practical"
          ? <circle cx={0} cy={0} r={0.26} fill={fill} stroke={stroke} strokeWidth={sw} />
          : <>
              <circle cx={0} cy={0} r={0.34} fill={fill} stroke={stroke} strokeWidth={sw} />
              <line x1={-0.34} y1={0} x2={0.34} y2={0} stroke={stroke} strokeWidth={sw} />
              <line x1={0} y1={-0.34} x2={0} y2={0.34} stroke={stroke} strokeWidth={sw} />
            </>}
      </g>
    );
  }

  // set pieces / actor
  return (
    <g transform={`scale(${s})`}>
      {it.type === "actor" && <>
        <circle cx={0} cy={0} r={0.3} fill="#fff" stroke={stroke} strokeWidth={sw} />
        <line x1={0} y1={-0.3} x2={0} y2={-0.62} stroke={stroke} strokeWidth={sw} />
        {n != null && <text x={0} y={0.12} textAnchor="middle" fontSize={0.32} fontWeight={700} fill={stroke}>{n}</text>}
      </>}
      {it.type === "wall"   && <rect x={-1.5} y={-0.09} width={3} height={0.18} fill="#1a1a1a" />}
      {it.type === "door"   && <>
        <rect x={-0.5} y={-0.06} width={1} height={0.12} fill="#fff" stroke={stroke} strokeWidth={sw} />
        <path d="M-0.5 0 A1 1 0 0 1 0.5 0" fill="none" stroke={stroke} strokeWidth={sw} strokeDasharray="0.12 0.1" />
      </>}
      {it.type === "window" && <rect x={-0.75} y={-0.07} width={1.5} height={0.14} fill="#dceaff" stroke={stroke} strokeWidth={sw} />}
      {it.type === "table"  && <rect x={-0.6} y={-0.4} width={1.2} height={0.8} rx={0.08} fill="#fff" stroke={stroke} strokeWidth={sw} />}
      {it.type === "chair"  && <rect x={-0.23} y={-0.23} width={0.46} height={0.46} rx={0.06} fill="#fff" stroke={stroke} strokeWidth={sw} />}
      {it.type === "sofa"   && <>
        <rect x={-1} y={-0.4} width={2} height={0.8} rx={0.12} fill="#fff" stroke={stroke} strokeWidth={sw} />
        <rect x={-1} y={-0.4} width={2} height={0.22} fill="#eee" stroke={stroke} strokeWidth={sw} />
      </>}
      {it.type === "bed"    && <>
        <rect x={-0.75} y={-1} width={1.5} height={2} rx={0.08} fill="#fff" stroke={stroke} strokeWidth={sw} />
        <rect x={-0.75} y={-1} width={1.5} height={0.5} fill="#eee" stroke={stroke} strokeWidth={sw} />
      </>}
      {it.type === "car"    && <rect x={-0.9} y={-2.1} width={1.8} height={4.2} rx={0.5} fill="#fff" stroke={stroke} strokeWidth={sw} />}
      {it.type === "tree"   && <>
        <circle cx={0} cy={0} r={0.9} fill="none" stroke={stroke} strokeWidth={sw} strokeDasharray="0.16 0.12" />
        <circle cx={0} cy={0} r={0.14} fill={stroke} />
      </>}
    </g>
  );
}

export default function FloorPlan({ projectId, sceneId, sceneName, ar }: {
  projectId: string; sceneId: string; sceneName: string; ar: boolean;
}) {
  const supabase = createClient();
  const [items, setItems] = useState<PlanItem[]>([]);
  const [selId, setSelId] = useState<string | null>(null);
  const [zoom, setZoom] = useState(34);      // pixels per metre
  const svgRef = useRef<SVGSVGElement>(null);
  const wrapRef = useRef<HTMLDivElement>(null);
  const [size, setSize] = useState({ w: 800, h: 600 });
  const drag = useRef<{ id: string; dx: number; dy: number } | null>(null);
  const loadedFor = useRef<string>("");

  // measure so the plan can be centred (SVG transforms take no percentages)
  useEffect(() => {
    const el = wrapRef.current; if (!el) return;
    const ro = new ResizeObserver(() => setSize({ w: el.clientWidth, h: el.clientHeight }));
    ro.observe(el);
    setSize({ w: el.clientWidth, h: el.clientHeight });
    return () => ro.disconnect();
  }, []);

  const L = (en: string, arabic: string) => (ar ? arabic : en);
  const sel = items.find((i) => i.id === selId) || null;
  const camNumbers = useMemo(() => {
    const m = new Map<string, number>(); let n = 0;
    items.forEach((i) => { if (isCam(i.type)) m.set(i.id, ++n); });
    return m;
  }, [items]);
  const actorNumbers = useMemo(() => {
    const m = new Map<string, number>(); let n = 0;
    items.forEach((i) => { if (i.type === "actor") m.set(i.id, ++n); });
    return m;
  }, [items]);

  // ── load / save (per scene) ──
  useEffect(() => {
    if (!sceneId) return;
    loadedFor.current = "";
    supabase.from("majarra_floorplans").select("items").eq("project_id", projectId).eq("scene_id", sceneId).single()
      .then(({ data }) => {
        setItems(Array.isArray((data as any)?.items) ? (data as any).items : []);
        loadedFor.current = sceneId;
      });
    // eslint-disable-next-line
  }, [projectId, sceneId]);

  function persist(next: PlanItem[]) {
    setItems(next);
    if (loadedFor.current !== sceneId) return; // don't write before the load lands
    supabase.from("majarra_floorplans")
      .upsert({ project_id: projectId, scene_id: sceneId, items: next, updated_at: new Date().toISOString() },
              { onConflict: "project_id,scene_id" });
  }

  function add(type: string) {
    const it: PlanItem = {
      id: uid(), type, x: 0, y: isCam(type) ? 3 : 0, rot: isCam(type) ? 0 : 0,
      scale: 1, ...(isCam(type) ? { focal: 35 } : {}),
    };
    persist([...items, it]);
    setSelId(it.id);
  }
  function patch(id: string, f: Partial<PlanItem>) { persist(items.map((i) => (i.id === id ? { ...i, ...f } : i))); }
  function del(id: string) { persist(items.filter((i) => i.id !== id)); setSelId(null); }
  function duplicate(id: string) {
    const src = items.find((i) => i.id === id); if (!src) return;
    const copy = { ...src, id: uid(), x: src.x + 0.6, y: src.y + 0.6 };
    persist([...items, copy]); setSelId(copy.id);
  }

  // ── pointer: drag items on the plan ──
  function svgPoint(e: React.PointerEvent) {
    const svg = svgRef.current!;
    const r = svg.getBoundingClientRect();
    return { x: (e.clientX - r.left - r.width / 2) / zoom, y: (e.clientY - r.top - r.height / 2) / zoom };
  }
  function onDown(e: React.PointerEvent, id: string) {
    e.stopPropagation();
    const p = svgPoint(e);
    const it = items.find((i) => i.id === id)!;
    drag.current = { id, dx: p.x - it.x, dy: p.y - it.y };
    setSelId(id);
  }
  function onMove(e: React.PointerEvent) {
    if (!drag.current) return;
    const p = svgPoint(e);
    const { id, dx, dy } = drag.current;
    setItems((arr) => arr.map((i) => (i.id === id ? { ...i, x: +(p.x - dx).toFixed(2), y: +(p.y - dy).toFixed(2) } : i)));
  }
  function onUp() { if (drag.current) { drag.current = null; persist(items); } }

  // ── print (plan + legend) ──
  function print() {
    const svg = svgRef.current;
    if (!svg) return;
    // The on-screen SVG has no viewBox (it's sized by CSS) and its contents are
    // positioned in pixels around the centre — cloning it as-is prints blank.
    // Give the clone a viewBox cropped to the actual items so it scales to the page.
    const clone = svg.cloneNode(true) as SVGSVGElement;
    const pad = 1.5; // metres of margin around the content (tight = bigger plan)
    const xs = items.length ? items.map((i) => i.x) : [0];
    const ys = items.length ? items.map((i) => i.y) : [0];
    const minX = Math.min(...xs) - pad, maxX = Math.max(...xs) + pad;
    const minY = Math.min(...ys) - pad, maxY = Math.max(...ys) + pad;
    // convert metre bounds → the SVG's pixel space (origin is the on-screen centre)
    const vx = size.w / 2 + minX * zoom;
    const vy = size.h / 2 + minY * zoom;
    const vw = Math.max(1, (maxX - minX) * zoom);
    const vh = Math.max(1, (maxY - minY) * zoom);
    clone.setAttribute("viewBox", `${vx} ${vy} ${vw} ${vh}`);
    clone.setAttribute("preserveAspectRatio", "xMidYMid meet");
    // with a viewBox present, width + auto height keeps the aspect ratio
    clone.setAttribute("width", String(Math.round(vw)));
    clone.setAttribute("height", String(Math.round(vh)));
    clone.setAttribute("xmlns", "http://www.w3.org/2000/svg");
    // fill the print page's plan area (CSS adds the border)
    clone.style.width = "100%";
    clone.style.height = "100%";
    // the grid rect is 0,0 100%×100% — reposition it to cover the cropped viewBox
    const bg = clone.querySelector("rect");
    if (bg) {
      bg.setAttribute("x", String(vx)); bg.setAttribute("y", String(vy));
      bg.setAttribute("width", String(vw)); bg.setAttribute("height", String(vh));
    }
    const cams = items.filter((i) => isCam(i.type));
    const lights = items.filter((i) => isLight(i.type));
    const legend = `
      <div class="legend">
        <div><b>Cameras</b>${cams.length ? cams.map((c) => `<div>${camNumbers.get(c.id)} — ${(c.label || CAMERA_TYPES.find(t=>t.id===c.type)?.label || "Camera")} · ${c.focal || 35}mm</div>`).join("") : "<div><i>none</i></div>"}</div>
        <div><b>Lights</b>${lights.length ? lights.map((l) => `<div>${l.label || LIGHT_TYPES.find(t=>t.id===l.type)?.label || "Light"}</div>`).join("") : "<div><i>none</i></div>"}</div>
      </div>`;
    const w = window.open("", "_blank", "width=1000,height=760");
    if (!w) return;
    w.document.write(`<!doctype html><html><head><meta charset="utf-8"><title>Floor Plan</title><style>
      @page{size:A4 landscape;margin:0.4in;} *{box-sizing:border-box;}
      html,body{height:100%;}
      body{font-family:"Helvetica Neue",Arial,sans-serif;color:#131a28;margin:0;
           display:flex;flex-direction:column;}
      h1{font-size:14pt;border-bottom:2px solid #6b93c9;padding-bottom:4px;margin:0;}
      h2{font-size:10pt;color:#3a5d8c;margin:2px 0 6px;font-weight:500;}
      /* the plan takes ALL remaining height — legend keeps its natural size */
      .plan{flex:1 1 auto;min-height:0;display:flex;align-items:stretch;justify-content:center;}
      .plan svg{width:100%;height:100%;border:1px solid #ccc;}
      .legend{flex:0 0 auto;display:flex;gap:40px;margin-top:6px;font-size:8.5pt;
              border-top:1px solid #ccc;padding-top:5px;}
      .legend b{display:block;margin-bottom:2px;font-size:7.5pt;text-transform:uppercase;letter-spacing:.08em;color:#3a5d8c;}
    </style></head><body>
      <h1>Floor Plan</h1><h2>${sceneName.replace(/</g, "&lt;")}</h2>
      <div class="plan">${clone.outerHTML}</div>${legend}
      <script>window.onload=()=>setTimeout(()=>window.print(),350)<\/script>
    </body></html>`);
    w.document.close();
  }

  // ── UI ──
  const C = { panel: "var(--c-0e131f)", border: "var(--c-233149)", line: "var(--c-182032)", text: "var(--c-e6ebf5)", muted: "var(--c-7e8aa6)", faint: "var(--c-586b8a)", accent: "var(--c-6b93c9)" };
  const chip = (on = false): React.CSSProperties => ({
    padding: "4px 9px", fontSize: 10.5, fontFamily: "DM Mono, monospace", borderRadius: 5, cursor: "pointer",
    border: `1px solid ${on ? C.accent : C.border}`, background: on ? "color-mix(in srgb, var(--c-6b93c9) 18%, transparent)" : "transparent",
    color: on ? C.accent : C.muted,
  });
  const head: React.CSSProperties = { fontSize: 9, letterSpacing: ".12em", textTransform: "uppercase", color: C.faint, fontFamily: "DM Mono, monospace", margin: "14px 0 6px" };

  const G = 30; // grid half-extent in metres

  return (
    <div style={{ flex: 1, display: "flex", minHeight: 0 }}>
      {/* plan */}
      <div ref={wrapRef} style={{ flex: 1, minWidth: 0, background: "#ffffff", position: "relative", overflow: "hidden" }}>
        <svg ref={svgRef} width="100%" height="100%" onPointerMove={onMove} onPointerUp={onUp} onPointerLeave={onUp}
          onPointerDown={() => setSelId(null)} style={{ display: "block", cursor: "default" }}>
          <defs>
            <pattern id="fpgrid" width={zoom} height={zoom} patternUnits="userSpaceOnUse">
              <path d={`M ${zoom} 0 L 0 0 0 ${zoom}`} fill="none" stroke="#e3e6ea" strokeWidth="1" />
            </pattern>
            <pattern id="fpgrid5" width={zoom * 5} height={zoom * 5} patternUnits="userSpaceOnUse">
              <rect width={zoom * 5} height={zoom * 5} fill="url(#fpgrid)" />
              <path d={`M ${zoom * 5} 0 L 0 0 0 ${zoom * 5}`} fill="none" stroke="#cdd3da" strokeWidth="1.4" />
            </pattern>
          </defs>
          <rect width="100%" height="100%" fill="url(#fpgrid5)" />
          <g transform={`translate(${size.w / 2} ${size.h / 2})`}>
            <g transform={`scale(${zoom})`}>
              {items.map((it) => (
                <g key={it.id}
                  transform={`translate(${it.x} ${it.y}) rotate(${it.rot})`}
                  onPointerDown={(e) => onDown(e, it.id)}
                  style={{ cursor: "move" }}>
                  <Symbol it={it} n={isCam(it.type) ? camNumbers.get(it.id) ?? null : it.type === "actor" ? actorNumbers.get(it.id) ?? null : null} selected={selId === it.id} />
                  {it.label && <text x={0} y={-0.75} textAnchor="middle" fontSize={0.3} fill="#1a1a1a" transform={`rotate(${-it.rot})`}>{it.label}</text>}
                </g>
              ))}
            </g>
          </g>
        </svg>
        {items.length === 0 && (
          <div style={{ position: "absolute", inset: 0, display: "flex", alignItems: "center", justifyContent: "center", pointerEvents: "none", color: "#9aa3ad", fontSize: 13, fontFamily: ar ? "Tajawal, sans-serif" : "DM Sans, sans-serif" }}>
            {L("Add cameras, lights and set pieces from the panel →", "أضف الكاميرات والإضاءة وعناصر الديكور من اللوحة")}
          </div>
        )}
      </div>

      {/* panel */}
      <div style={{ width: 262, minWidth: 262, overflowY: "auto", padding: "4px 14px 20px", background: C.panel, borderInlineStart: `1px solid ${C.line}` }}>
        <div style={{ ...head, marginTop: 10, display: "flex", justifyContent: "space-between", alignItems: "center" }}>
          <span>{L("Zoom", "تكبير")}</span>
          <span style={{ display: "flex", gap: 4 }}>
            <button onClick={() => setZoom((z) => Math.max(12, z - 4))} style={{ ...chip(), padding: "1px 7px" }}>−</button>
            <button onClick={() => setZoom(34)} style={{ ...chip(), padding: "1px 7px" }}>{Math.round(zoom / 34 * 100)}%</button>
            <button onClick={() => setZoom((z) => Math.min(90, z + 4))} style={{ ...chip(), padding: "1px 7px" }}>+</button>
          </span>
        </div>

        <div style={head}>{L("Cameras", "الكاميرات")}</div>
        <div style={{ display: "flex", flexWrap: "wrap", gap: 5 }}>
          {CAMERA_TYPES.map((c) => <button key={c.id} onClick={() => add(c.id)} style={chip()}>{c.label}</button>)}
        </div>

        <div style={head}>{L("Lights", "الإضاءة")}</div>
        <div style={{ display: "flex", flexWrap: "wrap", gap: 5 }}>
          {LIGHT_TYPES.map((l) => <button key={l.id} onClick={() => add(l.id)} style={chip()}>{l.label}</button>)}
        </div>

        <div style={head}>{L("Set & Actors", "الديكور والممثلون")}</div>
        <div style={{ display: "flex", flexWrap: "wrap", gap: 5 }}>
          {SET_TYPES.map((s) => <button key={s.id} onClick={() => add(s.id)} style={chip()}>{s.label}</button>)}
        </div>

        {sel && (
          <>
            <div style={head}>{L("Selected", "المحدد")}</div>
            <input value={sel.label ?? ""} onChange={(e) => patch(sel.id, { label: e.target.value })}
              placeholder={L("Label", "التسمية")}
              style={{ width: "100%", background: "var(--c-0a0e17)", border: `1px solid ${C.border}`, borderRadius: 5, padding: "6px 9px", fontSize: 12, color: C.text, outline: "none", marginBottom: 8 }} />

            {isCam(sel.type) && (
              <>
                <div style={{ fontSize: 10, color: C.muted, fontFamily: "DM Mono, monospace", marginBottom: 4 }}>{L("Lens", "العدسة")}</div>
                <div style={{ display: "flex", flexWrap: "wrap", gap: 4, marginBottom: 8 }}>
                  {FOCALS.map((f) => <button key={f} onClick={() => patch(sel.id, { focal: f })} style={chip(sel.focal === f)}>{f}mm</button>)}
                </div>
              </>
            )}

            <div style={{ fontSize: 10, color: C.muted, fontFamily: "DM Mono, monospace", display: "flex", justifyContent: "space-between" }}>
              <span><RotateCw size={9} style={{ display: "inline" }} /> {L("Rotation", "الدوران")}</span><span>{sel.rot}°</span>
            </div>
            <input type="range" min={0} max={360} value={sel.rot} onChange={(e) => patch(sel.id, { rot: +e.target.value })} style={{ width: "100%", accentColor: "var(--c-6b93c9)" }} />

            <div style={{ fontSize: 10, color: C.muted, fontFamily: "DM Mono, monospace", display: "flex", justifyContent: "space-between" }}>
              <span>{L("Size", "الحجم")}</span><span>{sel.scale.toFixed(2)}</span>
            </div>
            <input type="range" min={0.4} max={3} step={0.05} value={sel.scale} onChange={(e) => patch(sel.id, { scale: +e.target.value })} style={{ width: "100%", accentColor: "var(--c-6b93c9)" }} />

            <div style={{ display: "flex", gap: 5, marginTop: 10 }}>
              <button onClick={() => duplicate(sel.id)} style={{ ...chip(), display: "flex", alignItems: "center", gap: 4 }}><Copy size={11} /> {L("Duplicate", "تكرار")}</button>
              <button onClick={() => del(sel.id)} style={{ ...chip(), display: "flex", alignItems: "center", gap: 4, color: "var(--c-e86a6a)", borderColor: "color-mix(in srgb, var(--c-e86a6a) 40%, transparent)" }}><Trash2 size={11} /> {L("Delete", "حذف")}</button>
            </div>
          </>
        )}

        <div style={{ marginTop: 18 }}>
          <button onClick={print} style={{ ...chip(), display: "flex", alignItems: "center", gap: 6, width: "100%", justifyContent: "center", padding: "7px 0" }}>
            <Printer size={12} /> {L("Print floor plan", "طباعة المخطط")}
          </button>
        </div>
      </div>
    </div>
  );
}
