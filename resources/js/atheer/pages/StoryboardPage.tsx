"use client";

// Storyboard — Step 1 foundation.
// Scene rail → 16:9 frame grid per scene. Frames hold an image (imported now;
// rendered by the 3D stage in Step 2 — scene_3d column is already reserved),
// a caption, a lens tag, and a sort order. Print = classic board sheet.

import { useEffect, useMemo, useRef, useState } from "react";
import { useParams } from "next/navigation";
import dynamic from "next/dynamic";
import { createClient } from "@/lib/supabase/client";
import { useI18n } from "@/lib/i18n/context";
import { Plus, Trash2, Printer, ImagePlus, Box, Copy } from "lucide-react";
import type { Scene3D } from "@/components/storyboard/StageEditor";

const StageEditor = dynamic(() => import("@/components/storyboard/StageEditor"), { ssr: false });
const FloorPlan = dynamic(() => import("@/components/storyboard/FloorPlan"), { ssr: false });

type Frame = {
  id: string; scene_id: string; shot_id: string | null;
  image: string | null; scene_3d: Scene3D | null; caption: string | null; lens: string | null;
  sort_order: number;
};
type SceneRef = { id: string; num: number; heading: string };

export default function StoryboardPage() {
  const { projectId } = useParams<{ projectId: string }>();
  const supabase = createClient();
  const { t, lang, dir } = useI18n();

  const [scenes, setScenes] = useState<SceneRef[]>([]);
  const [frames, setFrames] = useState<Frame[]>([]);
  const [activeScene, setActiveScene] = useState<string | null>(null);
  const [dragId, setDragId] = useState<string | null>(null);
  const [stageFrame, setStageFrame] = useState<Frame | null>(null);
  const [view, setView] = useState<"frames" | "plan">("frames");
  const fileRef = useRef<HTMLInputElement>(null);
  const importTarget = useRef<string | null>(null);

  const font = lang === "ar" ? "Tajawal, sans-serif" : "DM Sans, sans-serif";

  useEffect(() => {
    (async () => {
      const [{ data: sp }, { data: fr }] = await Promise.all([
        supabase.from("majarra_screenplay").select("blocks").eq("project_id", projectId).single(),
        supabase.from("majarra_storyboard_frames").select("id,scene_id,shot_id,image,scene_3d,caption,lens,sort_order").eq("project_id", projectId).order("sort_order", { ascending: true }),
      ]);
      const blocks: any[] = Array.isArray(sp?.blocks) ? sp!.blocks : [];
      const sc: SceneRef[] = [];
      let n = 0;
      blocks.forEach((b) => { if (b.type === "scene_heading" && b.text?.trim()) { n++; sc.push({ id: b.id, num: n, heading: b.text }); } });
      setScenes(sc);
      setFrames((fr as Frame[]) ?? []);
      if (sc[0]) setActiveScene((prev) => prev ?? sc[0].id);
    })();
    // eslint-disable-next-line
  }, [projectId]);

  const sceneFrames = useMemo(
    () => frames.filter((f) => f.scene_id === activeScene).sort((a, b) => a.sort_order - b.sort_order),
    [frames, activeScene]
  );
  const countFor = (sceneId: string) => frames.filter((f) => f.scene_id === sceneId).length;

  async function addFrame() {
    if (!activeScene) return;
    const { data } = await supabase.from("majarra_storyboard_frames")
      .insert({ project_id: projectId, scene_id: activeScene, caption: "", lens: "", sort_order: sceneFrames.length })
      .select("id,scene_id,shot_id,image,scene_3d,caption,lens,sort_order").single();
    if (data) setFrames((f) => [...f, data as Frame]);
  }

  function patch(id: string, fields: Partial<Frame>) {
    setFrames((fs) => fs.map((f) => f.id === id ? { ...f, ...fields } : f));
    supabase.from("majarra_storyboard_frames").update({ ...fields, updated_at: new Date().toISOString() }).eq("id", id).then(() => {});
  }

  async function del(id: string) {
    if (!confirm(t("sbDeleteConfirm"))) return;
    await supabase.from("majarra_storyboard_frames").delete().eq("id", id);
    setFrames((fs) => fs.filter((f) => f.id !== id));
  }

  // Duplicate a frame (setup, image, caption, lens) and place it right after the original.
  async function duplicateFrame(src: Frame): Promise<Frame | null> {
    const { data } = await supabase.from("majarra_storyboard_frames")
      .insert({
        project_id: projectId, scene_id: src.scene_id, shot_id: src.shot_id,
        image: src.image, scene_3d: src.scene_3d, caption: src.caption, lens: src.lens,
        sort_order: src.sort_order + 1,
      })
      .select("id,scene_id,shot_id,image,scene_3d,caption,lens,sort_order").single();
    if (!data) return null;
    const dup = data as Frame;
    // reindex: insert after the original, renumber the scene's frames
    const list = frames.filter((f) => f.scene_id === src.scene_id).sort((a, b) => a.sort_order - b.sort_order);
    const idx = list.findIndex((f) => f.id === src.id);
    list.splice(idx + 1, 0, dup);
    setFrames((fs) => [...fs.filter((f) => f.id !== dup.id), dup]);
    list.forEach((f, i) => {
      if (f.sort_order !== i) {
        setFrames((fs) => fs.map((x) => x.id === f.id ? { ...x, sort_order: i } : x));
        supabase.from("majarra_storyboard_frames").update({ sort_order: i }).eq("id", f.id).then(() => {});
      }
    });
    return { ...dup, sort_order: idx + 1 };
  }

  function pickImage(frameId: string) {
    importTarget.current = frameId;
    fileRef.current?.click();
  }
  function onFile(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    const target = importTarget.current;
    e.target.value = "";
    if (!file || !target) return;
    // downscale to max 1280w to keep the .atheer file lean
    const img = new Image();
    img.onload = () => {
      const scale = Math.min(1, 1280 / img.width);
      const c = document.createElement("canvas");
      c.width = Math.round(img.width * scale);
      c.height = Math.round(img.height * scale);
      c.getContext("2d")!.drawImage(img, 0, 0, c.width, c.height);
      patch(target, { image: c.toDataURL("image/jpeg", 0.85) });
      URL.revokeObjectURL(img.src);
    };
    img.src = URL.createObjectURL(file);
  }

  function onDropOn(targetId: string) {
    if (!dragId || dragId === targetId) return;
    const list = [...sceneFrames];
    const from = list.findIndex((f) => f.id === dragId);
    const to = list.findIndex((f) => f.id === targetId);
    if (from < 0 || to < 0) return;
    const [moved] = list.splice(from, 1);
    list.splice(to, 0, moved);
    list.forEach((f, i) => { if (f.sort_order !== i) patch(f.id, { sort_order: i }); });
    setDragId(null);
  }

  // ── Print: classic board sheet, 3 frames per row, grouped by scene ──
  function printBoard() {
    const withFrames = scenes.filter((s) => countFor(s.id) > 0);
    const body = withFrames.map((s) => {
      const cells = frames.filter((f) => f.scene_id === s.id).sort((a, b) => a.sort_order - b.sort_order).map((f, i) => `
        <div class="cell">
          <div class="fr">${f.image ? `<img src="${f.image}"/>` : `<div class="empty"></div>`}</div>
          <div class="meta"><span class="num">${s.num}.${i + 1}</span>${f.lens ? `<span class="lens">${f.lens}</span>` : ""}</div>
          <div class="cap">${(f.caption || "").replace(/</g, "&lt;")}</div>
        </div>`).join("");
      return `<div class="scene"><h2>${s.num}. ${s.heading.replace(/</g, "&lt;")}</h2><div class="grid">${cells}</div></div>`;
    }).join("");
    const w = window.open("", "_blank", "width=900,height=700");
    if (!w) return;
    w.document.write(`<!doctype html><html dir="${dir}"><head><meta charset="utf-8"><title>Storyboard</title>
      <style>
      @page{size:A4 landscape;margin:0.5in;} *{box-sizing:border-box;}
      body{font-family:"Helvetica Neue",Arial,sans-serif;color:#131a28;margin:0;}
      h1{font-size:16pt;border-bottom:2px solid #6b93c9;padding-bottom:6px;margin:0 0 12px;}
      h2{font-size:10pt;background:#131a28;color:#f0f3fa;padding:5px 10px;border-radius:4px;margin:14px 0 8px;}
      .scene{break-inside:avoid-page;}
      .grid{display:grid;grid-template-columns:repeat(3,1fr);gap:12px;}
      .cell{break-inside:avoid;}
      .fr{aspect-ratio:16/9;border:1px solid #b9c2d4;border-radius:3px;overflow:hidden;background:#f6f7f9;}
      .fr img{width:100%;height:100%;object-fit:cover;display:block;}
      .empty{width:100%;height:100%;}
      .meta{display:flex;justify-content:space-between;margin-top:3px;font-size:8pt;color:#3a5d8c;}
      .num{font-weight:700;} .lens{border:1px solid #b9c2d4;border-radius:8px;padding:0 6px;}
      .cap{font-size:8.5pt;margin-top:2px;min-height:10pt;color:#131a28;}
      </style></head><body><h1>Storyboard</h1>${body}
      <script>window.onload=()=>setTimeout(()=>window.print(),300)</script></body></html>`);
    w.document.close();
  }

  const C = { bg: "var(--c-0a0e17)", panel: "var(--c-0e131f)", panel2: "var(--c-141b2b)", border: "var(--c-233149)", line: "var(--c-182032)", text: "var(--c-e6ebf5)", muted: "var(--c-7e8aa6)", faint: "var(--c-586b8a)", accent: "var(--c-6b93c9)" };

  return (
    <div style={{ display: "flex", height: "100%", background: C.bg, color: C.text, direction: dir }}>
      <input ref={fileRef} type="file" accept="image/*" style={{ display: "none" }} onChange={onFile} />

      {/* Scene rail */}
      <aside style={{ width: 230, minWidth: 230, background: C.panel, borderInlineEnd: `1px solid ${C.line}`, display: "flex", flexDirection: "column" }}>
        <div style={{ padding: "14px 16px 10px", fontSize: 10, color: C.faint, textTransform: "uppercase", letterSpacing: ".12em", fontFamily: "DM Mono, monospace", borderBottom: `1px solid ${C.line}` }}>{t("shScenesNav")}</div>
        <div style={{ flex: 1, overflowY: "auto", padding: "6px 0" }}>
          {scenes.length === 0 && <div style={{ padding: "18px 16px", fontSize: 12, color: C.faint, fontFamily: font }}>{t("shNoScenes")}</div>}
          {scenes.map((s) => (
            <div key={s.id} onClick={() => setActiveScene(s.id)}
              style={{ padding: "8px 16px", cursor: "pointer", display: "flex", gap: 8, alignItems: "baseline", background: activeScene === s.id ? C.panel2 : "transparent", borderInlineStart: `2px solid ${activeScene === s.id ? C.accent : "transparent"}` }}>
              <span style={{ fontSize: 10, fontFamily: "Courier New, monospace", color: C.accent, fontWeight: 700, flexShrink: 0 }}>{s.num}</span>
              <span style={{ flex: 1, fontSize: 11.5, color: activeScene === s.id ? C.text : C.muted, fontFamily: "Courier New, monospace", textTransform: "uppercase", overflow: "hidden", textOverflow: "ellipsis", whiteSpace: "nowrap" }}>{s.heading}</span>
              {countFor(s.id) > 0 && <span style={{ fontSize: 9, color: C.faint, fontFamily: "DM Mono, monospace" }}>{countFor(s.id)}</span>}
            </div>
          ))}
        </div>
      </aside>

      {/* Board */}
      <main style={{ flex: 1, display: "flex", flexDirection: "column", minWidth: 0 }}>
        <div style={{ height: 48, background: C.panel, borderBottom: `1px solid ${C.line}`, display: "flex", alignItems: "center", padding: "0 16px", gap: 10, flexShrink: 0 }}>
          <div style={{ fontFamily: lang === "ar" ? "Tajawal, sans-serif" : "Anton, sans-serif", fontSize: 17, letterSpacing: ".06em" }}>{t("storyboard")}</div>
          {/* Frames ⇄ Floor Plan */}
          <div style={{ display: "flex", border: `1px solid ${C.border}`, borderRadius: 6, overflow: "hidden", marginInlineStart: 12 }}>
            {(["frames", "plan"] as const).map((v) => (
              <button key={v} onClick={() => setView(v)}
                style={{ padding: "5px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", cursor: "pointer", border: "none",
                  background: view === v ? C.accent : "transparent", color: view === v ? "var(--c-0a0e17)" : C.muted }}>
                {v === "frames" ? (lang === "ar" ? "اللقطات" : "Frames") : (lang === "ar" ? "المخطط" : "Floor Plan")}
              </button>
            ))}
          </div>
          <span style={{ flex: 1 }} />
          {view === "frames" && <>
            <span style={{ fontSize: 10, color: C.faint, fontFamily: "DM Mono, monospace" }}>{frames.length} {t("sbFramesWord")}</span>
            <button onClick={printBoard} style={{ display: "flex", alignItems: "center", gap: 6, background: "transparent", border: `1px solid ${C.border}`, borderRadius: 6, padding: "5px 10px", color: C.muted, cursor: "pointer", fontSize: 11, fontFamily: "DM Mono, monospace" }}><Printer size={13} /> {t("cPrint")}</button>
            <button onClick={addFrame} disabled={!activeScene} style={{ display: "flex", alignItems: "center", gap: 6, background: C.accent, border: "none", borderRadius: 6, padding: "6px 12px", color: "var(--c-0a0e17)", cursor: "pointer", fontSize: 11, fontFamily: "DM Mono, monospace", fontWeight: 600, opacity: activeScene ? 1 : 0.4 }}><Plus size={13} /> {t("sbAddFrame")}</button>
          </>}
        </div>

        {view === "plan" && (
          activeScene
            ? <FloorPlan projectId={projectId} sceneId={activeScene} ar={lang === "ar"}
                sceneName={(() => { const s = scenes.find((x) => x.id === activeScene); return s ? `${s.num}. ${s.heading}` : ""; })()} />
            : <div style={{ flex: 1, display: "flex", alignItems: "center", justifyContent: "center", color: C.faint, fontSize: 13, fontFamily: font }}>{t("shNoScenes")}</div>
        )}

        {view === "frames" && <div style={{ flex: 1, overflowY: "auto", padding: 20 }}>
          {activeScene && sceneFrames.length === 0 && (
            <div style={{ color: C.faint, fontSize: 13, fontFamily: font, padding: 24, textAlign: "center" }}>{t("sbNoFrames")}</div>
          )}
          <div style={{ display: "grid", gridTemplateColumns: "repeat(auto-fill, minmax(260px, 1fr))", gap: 16 }}>
            {sceneFrames.map((f, i) => (
              <div key={f.id} draggable
                onDragStart={() => setDragId(f.id)}
                onDragOver={(e) => e.preventDefault()}
                onDrop={() => onDropOn(f.id)}
                style={{ background: "var(--paper-bg)", border: `2px solid ${dragId === f.id ? C.accent : "transparent"}`, borderRadius: 6, overflow: "hidden", cursor: "grab", boxShadow: "0 2px 12px rgba(0,0,0,0.35)" }}>
                {/* 16:9 frame — click opens the 3D stage if the frame was staged, else imports an image */}
                <div onClick={() => f.scene_3d ? setStageFrame(f) : pickImage(f.id)} title={f.scene_3d ? "3D" : t("sbAddImage")}
                  style={{ aspectRatio: "16/9", background: "var(--paper-bg2)", display: "flex", alignItems: "center", justifyContent: "center", cursor: "pointer", overflow: "hidden" }}>
                  {f.image
                    ? <img src={f.image} alt="" style={{ width: "100%", height: "100%", objectFit: "cover", display: "block" }} draggable={false} />
                    : <ImagePlus size={22} color="var(--paper-ph)" />}
                </div>
                {/* meta row */}
                <div style={{ display: "flex", alignItems: "center", gap: 6, padding: "6px 10px 0" }}>
                  <span style={{ fontSize: 10, fontWeight: 700, color: "var(--paper-text-dim)", fontFamily: "Courier New, monospace", flexShrink: 0 }}>
                    {(scenes.find((s) => s.id === activeScene)?.num ?? "")}.{i + 1}
                  </span>
                  <input value={f.lens ?? ""} onChange={(e) => patch(f.id, { lens: e.target.value })} placeholder={t("sbLensPh")}
                    style={{ width: 64, background: "transparent", border: "none", outline: "none", fontSize: 10, color: "var(--paper-text-dim)", fontFamily: "DM Mono, monospace" }} />
                  <span style={{ flex: 1 }} />
                  <button onClick={() => setStageFrame(f)} title="3D stage"
                    style={{ background: "transparent", border: "none", color: f.scene_3d ? C.accent : "var(--paper-ph)", cursor: "pointer", padding: 2 }}><Box size={13} /></button>
                  <button onClick={() => duplicateFrame(f)} title={lang === "ar" ? "تكرار الإطار" : "Duplicate frame"}
                    style={{ background: "transparent", border: "none", color: "var(--paper-ph)", cursor: "pointer", padding: 2 }}><Copy size={12} /></button>
                  <button onClick={() => pickImage(f.id)} title={t("sbAddImage")}
                    style={{ background: "transparent", border: "none", color: "var(--paper-ph)", cursor: "pointer", padding: 2 }}><ImagePlus size={13} /></button>
                  <button onClick={() => del(f.id)} style={{ background: "transparent", border: "none", color: "var(--paper-ph)", cursor: "pointer", padding: 2 }}><Trash2 size={12} /></button>
                </div>
                {/* caption */}
                <textarea value={f.caption ?? ""} onChange={(e) => patch(f.id, { caption: e.target.value })} placeholder={t("sbCaptionPh")} rows={2} dir={dir}
                  style={{ width: "100%", background: "transparent", border: "none", outline: "none", resize: "none", padding: "4px 10px 10px", fontSize: 12, lineHeight: 1.5, color: "var(--paper-text)", fontFamily: font }} />
              </div>
            ))}
          </div>
        </div>}
      </main>

      {/* 3D stage editor */}
      {stageFrame && (
        <StageEditor
          initial={stageFrame.scene_3d}
          ar={lang === "ar"}
          onClose={() => setStageFrame(null)}
          onSave={(image, scene3d, lens) => {
            patch(stageFrame.id, { image, scene_3d: scene3d, lens });
            setStageFrame(null);
          }}
          onSaveNext={async (image, scene3d, lens) => {
            // save this frame, then keep working on the NEXT shot from the same setup
            patch(stageFrame.id, { image, scene_3d: scene3d, lens });
            const next = await duplicateFrame({ ...stageFrame, image, scene_3d: scene3d, lens, caption: "" });
            if (next) setStageFrame({ ...next, caption: "" });
            else setStageFrame(null);
          }}
        />
      )}
    </div>
  );
}
