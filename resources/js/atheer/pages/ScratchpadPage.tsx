"use client";
import { useEffect, useRef, useState } from "react";
import { useParams } from "next/navigation";
import { createClient } from "@/lib/supabase/client";
import { useI18n } from "@/lib/i18n/context";
import { Trash2 } from "lucide-react";

// Canvas 2D can't read CSS variables — resolve a `var(--x)` string to its real color.
function resolveColor(v: string): string {
  if (typeof v !== "string" || !v.startsWith("var(")) return v;
  const name = v.slice(4, v.lastIndexOf(")")).trim();
  const val = getComputedStyle(document.documentElement).getPropertyValue(name).trim();
  return val || "#888";
}

export default function FreeWritingPage() {
  const { projectId } = useParams<{ projectId: string }>();
  const { lang, dir } = useI18n();
  const supabase = createClient();

  const canvasRef = useRef<HTMLCanvasElement>(null);
  const [drawing, setDrawing] = useState(false);
  const [tool, setTool] = useState<"pen" | "eraser">("pen");
  const [color, setColor] = useState("var(--c-6b93c9)");
  const [size, setSize] = useState(3);
  const [notes, setNotes] = useState("");
  const [view, setView] = useState<"notes" | "scratch">("notes"); // Notes is the default
  const [sketchLoaded, setSketchLoaded] = useState(0); // bumps when the saved drawing arrives
  const last = useRef<{ x: number; y: number } | null>(null);
  const saveTimer = useRef<any>(null);

  const font = lang === "ar" ? "Tajawal, sans-serif" : "DM Sans, sans-serif";
  const canvasBg = () => resolveColor("var(--paper-bg)");

  // ── notes persistence ──
  useEffect(() => {
    supabase.from("majarra_scratchpad").select("content, sketch").eq("project_id", projectId).single()
      .then(({ data }) => {
        if (data?.content) { setNotes(data.content); notesRef.current = data.content; }
        if ((data as any)?.sketch) { sketchRef.current = (data as any).sketch; setSketchLoaded((n) => n + 1); }
      });
    // eslint-disable-next-line
  }, [projectId]);

  const notesRef = useRef("");
  const dirtyRef = useRef(false);

  function saveNotesNow() {
    if (!dirtyRef.current) return;
    dirtyRef.current = false;
    if (saveTimer.current) { clearTimeout(saveTimer.current); saveTimer.current = null; }
    supabase.from("majarra_scratchpad")
      .upsert({ project_id: projectId, content: notesRef.current, updated_at: new Date().toISOString() }, { onConflict: "project_id" });
  }

  function onNotesChange(v: string) {
    setNotes(v);
    notesRef.current = v;
    dirtyRef.current = true;
    if (saveTimer.current) clearTimeout(saveTimer.current);
    saveTimer.current = setTimeout(saveNotesNow, 600);
  }

  // ALWAYS-SAVED guarantee: flush any pending edit when leaving the tab or
  // closing the app — no more "I switched away and lost my notes".
  useEffect(() => {
    const onHide = () => { if (document.visibilityState === "hidden") saveNotesNow(); };
    window.addEventListener("beforeunload", saveNotesNow);
    document.addEventListener("visibilitychange", onHide);
    return () => {
      saveNotesNow(); // unmount = navigated to another module
      window.removeEventListener("beforeunload", saveNotesNow);
      document.removeEventListener("visibilitychange", onHide);
    };
    // eslint-disable-next-line
  }, [projectId]);

  // ── canvas ──
  // The drawing is persisted as a PNG data URL in majarra_scratchpad.sketch.
  const sketchRef = useRef<string>("");     // last loaded/saved image
  const sketchDirty = useRef(false);

  function saveSketchNow() {
    if (!sketchDirty.current) return;
    const canvas = canvasRef.current;
    if (!canvas) return;
    sketchDirty.current = false;
    try { sketchRef.current = canvas.toDataURL("image/png"); } catch { return; }
    supabase.from("majarra_scratchpad")
      .upsert({ project_id: projectId, sketch: sketchRef.current, updated_at: new Date().toISOString() }, { onConflict: "project_id" });
  }

  // (re)build the canvas whenever the sketch tab is shown, restoring the drawing
  useEffect(() => {
    if (view !== "scratch") return;
    const canvas = canvasRef.current;
    if (!canvas) return;
    const ctx = canvas.getContext("2d")!;
    canvas.width = canvas.offsetWidth;
    canvas.height = canvas.offsetHeight;
    ctx.fillStyle = canvasBg();
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    if (sketchRef.current) {
      const img = new Image();
      img.onload = () => ctx.drawImage(img, 0, 0);
      img.src = sketchRef.current;
    }
  }, [view, sketchLoaded]);

  // ALWAYS-SAVED: flush the drawing when leaving the tab / hiding / closing
  useEffect(() => {
    const onHide = () => { if (document.visibilityState === "hidden") saveSketchNow(); };
    window.addEventListener("beforeunload", saveSketchNow);
    document.addEventListener("visibilitychange", onHide);
    return () => {
      saveSketchNow();
      window.removeEventListener("beforeunload", saveSketchNow);
      document.removeEventListener("visibilitychange", onHide);
    };
    // eslint-disable-next-line
  }, [projectId]);

  function getPos(e: React.MouseEvent<HTMLCanvasElement>) {
    const rect = canvasRef.current!.getBoundingClientRect();
    return { x: e.clientX - rect.left, y: e.clientY - rect.top };
  }

  function draw(e: React.MouseEvent<HTMLCanvasElement>) {
    if (!drawing || !canvasRef.current) return;
    const ctx = canvasRef.current.getContext("2d")!;
    const pos = getPos(e);
    ctx.beginPath();
    ctx.moveTo(last.current?.x ?? pos.x, last.current?.y ?? pos.y);
    ctx.lineTo(pos.x, pos.y);
    ctx.strokeStyle = tool === "eraser" ? canvasBg() : resolveColor(color);
    ctx.lineWidth = tool === "eraser" ? size * 4 : size;
    ctx.lineCap = "round";
    ctx.lineJoin = "round";
    ctx.stroke();
    sketchDirty.current = true;
    last.current = pos;
  }

  function clear() {
    const canvas = canvasRef.current;
    if (!canvas) return;
    const ctx = canvas.getContext("2d")!;
    ctx.fillStyle = canvasBg();
    ctx.fillRect(0, 0, canvas.width, canvas.height);
    sketchRef.current = "";
    sketchDirty.current = true;
    saveSketchNow();
  }

  const COLORS = ["var(--c-6b93c9)", "var(--c-e86a6a)", "var(--c-6b9ae8)", "var(--c-6aaa6a)", "var(--c-a06ae8)", "var(--c-e6ebf5)"];
  const TABS: { v: "notes" | "scratch"; label: string }[] = [
    { v: "notes", label: lang === "ar" ? "ملاحظات" : "Notes" },
    { v: "scratch", label: lang === "ar" ? "رسم" : "Scratch" },
  ];

  return (
    <div style={{ display: "flex", flexDirection: "column", height: "100%", background: "var(--c-0a0e17)", direction: dir }}>
      {/* Topbar */}
      <div style={{ height: 48, background: "var(--c-0e131f)", borderBottom: "1px solid var(--c-182032)", display: "flex", alignItems: "center", padding: "0 16px", gap: 10, flexShrink: 0 }}>
        <div style={{ fontFamily: lang === "ar" ? "Tajawal, sans-serif" : "Anton, sans-serif", fontSize: 17, letterSpacing: ".06em", color: "var(--c-e6ebf5)", flex: 1 }}>
          {lang === "ar" ? "الكتابة الحرة" : "Free Writing"}
        </div>
        <div style={{ display: "flex", gap: 3 }}>
          {TABS.map(({ v, label }) => (
            <button key={v} onClick={() => setView(v)} style={{ padding: "5px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", color: view === v ? "var(--c-aab4cc)" : "var(--c-586b8a)", cursor: "pointer", borderRadius: 5, border: `1px solid ${view === v ? "var(--c-233149)" : "transparent"}`, background: view === v ? "var(--c-182032)" : "transparent" }}>
              {label}
            </button>
          ))}
        </div>
        {view === "scratch" && (
          <button onClick={clear} title="Clear" style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "5px 10px", color: "var(--c-61708e)", cursor: "pointer" }}><Trash2 size={13} /></button>
        )}
      </div>

      {view === "notes" ? (
        <div style={{ flex: 1, display: "flex", flexDirection: "column", overflow: "hidden", padding: 24 }}>
          <textarea value={notes} onChange={(e) => onNotesChange(e.target.value)} dir={dir}
            placeholder={lang === "ar" ? "اكتب بحرية — أفكار، ملاحظات، مراجع…" : "Write freely — ideas, notes, references…"}
            style={{ flex: 1, background: "var(--c-0f1521)", border: "1px solid var(--c-1d2740)", borderRadius: 8, padding: "18px 20px", fontSize: 15, color: "var(--c-e6ebf5)", fontFamily: font, resize: "none", outline: "none", lineHeight: 1.8 }} />
        </div>
      ) : (
        <div style={{ flex: 1, display: "flex", flexDirection: "column", overflow: "hidden" }}>
          {/* Drawing toolbar */}
          <div style={{ height: 40, background: "var(--c-0e131f)", borderBottom: "1px solid var(--c-182032)", display: "flex", alignItems: "center", padding: "0 16px", gap: 12, flexShrink: 0 }}>
            {(["pen", "eraser"] as const).map((tl) => (
              <button key={tl} onClick={() => setTool(tl)} style={{ padding: "4px 10px", fontSize: 11, fontFamily: "DM Mono, monospace", borderRadius: 5, border: `1px solid ${tool === tl ? "var(--c-233149)" : "transparent"}`, background: tool === tl ? "var(--c-182032)" : "transparent", color: tool === tl ? "var(--c-aab4cc)" : "var(--c-586b8a)", cursor: "pointer" }}>
                {tl === "pen" ? (lang === "ar" ? "قلم" : "Pen") : (lang === "ar" ? "ممحاة" : "Eraser")}
              </button>
            ))}
            <div style={{ width: 1, height: 20, background: "var(--c-233149)" }} />
            {COLORS.map((c) => (
              <div key={c} onClick={() => { setColor(c); setTool("pen"); }} style={{ width: 14, height: 14, borderRadius: "50%", background: c, cursor: "pointer", border: `2px solid ${color === c ? "var(--c-e6ebf5)" : "transparent"}` }} />
            ))}
            <div style={{ width: 1, height: 20, background: "var(--c-233149)" }} />
            <span style={{ fontSize: 10, color: "var(--c-586b8a)", fontFamily: "DM Mono, monospace" }}>{lang === "ar" ? "الحجم" : "Size"}</span>
            <input type="range" min={1} max={20} value={size} onChange={(e) => setSize(parseInt(e.target.value))} style={{ width: 80, accentColor: "var(--c-6b93c9)" }} />
          </div>
          <canvas ref={canvasRef} style={{ flex: 1, cursor: tool === "eraser" ? "cell" : "crosshair", background: "var(--paper-bg)", display: "block", width: "100%", height: "100%" }}
            onMouseDown={(e) => { setDrawing(true); last.current = getPos(e); }}
            onMouseMove={draw}
            onMouseUp={() => { setDrawing(false); last.current = null; saveSketchNow(); }}
            onMouseLeave={() => { setDrawing(false); last.current = null; saveSketchNow(); }} />
        </div>
      )}
    </div>
  );
}
