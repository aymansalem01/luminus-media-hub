"use client";

import { useCallback, useEffect, useRef, useState } from "react";
import { useParams } from "next/navigation";
import { createClient } from "@/lib/supabase/client";
import { useI18n } from "@/lib/i18n/context";
import { FileText, Columns2, Plus, SlidersHorizontal, X, Check, Trash2, Tag, Printer } from "lucide-react";
import ScreenplayEditor, { type Block } from "@/components/screenplay/ScreenplayEditor";
import TitlePageEditor from "@/components/screenplay/TitlePageEditor";
import BreakdownView from "@/components/screenplay/BreakdownView";
import { printCards, type CardGroup, type PrintCard } from "@/lib/utils/cards-print";
import { getBoot } from "@/lib/web/boot";

type Scene = { id: string; text: string; index: number; actionText: string };

const CARD_COLORS = ["var(--c-6b93c9)","var(--c-6b9ae8)","var(--c-e86a6a)","var(--c-6aaa6a)","var(--c-a06ae8)","var(--c-7e8aa6)"];

const STATUS_STYLES: Record<string, React.CSSProperties> = {
  not_started: { background:"var(--c-1d2740)", color:"var(--c-586b8a)", border:"1px solid var(--c-233149)" },
  scheduled:   { background:"var(--c-1a2236)", color:"var(--c-6b93c9)", border:"1px solid var(--c-233450)" },
  filmed:      { background:"var(--c-1a2a1a)", color:"var(--c-6aaa6a)", border:"1px solid var(--c-2a4a2a)" },
  cut:         { background:"var(--c-1e1a2e)", color:"var(--c-a06ae8)", border:"1px solid var(--c-3a2a5e)" },
};

function SceneCard({ sc, absIdx, draggingIdx, onDragStart, onDrop, onUpdateText, onUpdateAction, onDelete }: {
  sc: Scene; absIdx: number; draggingIdx: number | null;
  onDragStart: () => void; onDrop: () => void;
  onUpdateText: (id: string, text: string) => void;
  onUpdateAction: (id: string, text: string) => void;
  onDelete: (id: string) => void;
}) {
  return (
    <div
      draggable
      onDragStart={onDragStart}
      onDragOver={e => e.preventDefault()}
      onDrop={onDrop}
      style={{
        background: "var(--paper-bg)",
        border: `2px solid ${draggingIdx === absIdx ? "var(--c-6b93c9)" : "transparent"}`,
        borderRadius: 4, overflow: "hidden", cursor: "grab",
        display: "flex", flexDirection: "column", minHeight: 180,
        boxShadow: "0 2px 12px rgba(0,0,0,0.35)",
        transition: "border-color .15s, transform .12s",
      }}
      onMouseEnter={e => (e.currentTarget.style.transform = "translateY(-2px)")}
      onMouseLeave={e => (e.currentTarget.style.transform = "none")}
    >
      {/* Drag handle strip */}
      <div style={{ height:6, background:"var(--paper-bg2)", cursor:"grab", display:"flex", alignItems:"center", justifyContent:"center", gap:2 }}>
        {[0,1,2].map(i => <div key={i} style={{ width:16, height:1, background:"var(--paper-ph)", borderRadius:1 }}/>)}
      </div>
      <div style={{ padding:"8px 12px 6px" }}>
        <div style={{ display:"flex", alignItems:"baseline", gap:5, marginBottom:3 }}>
          <span style={{ fontSize:11, fontWeight:700, color:"var(--c-7e8aa6)", fontFamily:"Courier New, monospace", flexShrink:0 }}>
            {sc.index + 1}
          </span>
          <input
            defaultValue={sc.text}
            onBlur={e => onUpdateText(sc.id, e.target.value)}
            onKeyDown={e => { if (e.key === "Enter") e.currentTarget.blur(); e.stopPropagation(); }}
            onDragStart={e => e.preventDefault()}
            style={{
              fontSize:11, fontWeight:700, color:"var(--paper-text)", fontFamily:"Courier New, monospace",
              textTransform:"uppercase", letterSpacing:".02em", lineHeight:1.3,
              background:"transparent", border:"none", outline:"none", width:"100%", cursor:"text",
            }}
          />
        </div>
        <div style={{ display:"flex", alignItems:"center", justifyContent:"space-between" }}>
          <div style={{ fontSize:10, color:"var(--c-7e8aa6)", fontFamily:"DM Mono, monospace" }}>
            Scene {sc.index + 1}
          </div>
          <button onClick={() => onDelete(sc.id)} title="Delete scene"
            onMouseDown={e => e.stopPropagation()} onDragStart={e => e.preventDefault()}
            style={{ background:"transparent", border:"none", color:"var(--paper-ph)", cursor:"pointer", padding:0, display:"flex" }}>
            <Trash2 size={12}/>
          </button>
        </div>
      </div>
      <div style={{ height:1, background:"var(--c-c6cee0)", margin:"0 12px" }}/>
      {/* Editable action body */}
      <textarea
        defaultValue={sc.actionText}
        onBlur={e => onUpdateAction(sc.id, e.target.value)}
        onKeyDown={e => e.stopPropagation()}
        onDragStart={e => e.preventDefault()}
        placeholder="Action description…"
        style={{
          flex:1, margin:"0 0", padding:"8px 12px", resize:"none",
          fontFamily:"'Courier Prime','Courier New',Courier,monospace",
          fontSize:11, color:"var(--paper-text)", lineHeight:1.55,
          background:"transparent", border:"none", outline:"none",
          minHeight:100, cursor:"text",
        }}
      />
    </div>
  );
}

export default function ScreenplayPage() {
  const { projectId } = useParams<{ projectId: string }>();
  const { t, dir } = useI18n();
  const [tab, setTab] = useState<"title" | "script" | "cards" | "breakdown">("script");

  // ── Shared blocks state + save — owned here ──
  const [projectTitle, setProjectTitle] = useState("Screenplay");
  const [blocks, setBlocks] = useState<Block[]>([]);
  const [saveState, setSaveState] = useState<"saved"|"unsaved"|"saving">("saved");
  const saveTimer = useRef<ReturnType<typeof setTimeout>>();
  const supabase = createClient();

  // ── Undo / Redo history ──
  const history    = useRef<Block[][]>([]);
  const histIdx    = useRef<number>(-1);
  const skipPush   = useRef(false);
  const hydrateRef = useRef<(() => void) | null>(null);

  function pushHistory(next: Block[]) {
    if (skipPush.current) return;
    // Trim any future states if we're mid-history
    history.current = history.current.slice(0, histIdx.current + 1);
    history.current.push(next.map(b => ({ ...b }))); // deep-ish copy
    if (history.current.length > 100) history.current.shift();
    histIdx.current = history.current.length - 1;
  }

  function undo() {
    if (histIdx.current <= 0) return;
    histIdx.current--;
    const prev = history.current[histIdx.current];
    skipPush.current = true;
    setBlocks(prev);
    scheduleSave(prev);
    skipPush.current = false;
    setTimeout(() => hydrateRef.current?.(), 30);
  }

  function redo() {
    if (histIdx.current >= history.current.length - 1) return;
    histIdx.current++;
    const next = history.current[histIdx.current];
    skipPush.current = true;
    setBlocks(next);
    scheduleSave(next);
    skipPush.current = false;
    setTimeout(() => hydrateRef.current?.(), 30);
  }

  const canUndo = histIdx.current > 0;
  const canRedo = histIdx.current < history.current.length - 1;

  // Load project title once
  useEffect(() => {
    supabase.from("majarra_projects").select("title").eq("id", projectId).single()
      .then(({ data }) => { if (data?.title) setProjectTitle(data.title); });
  }, [projectId]);

  const pendingBlocks = useRef<Block[] | null>(null);

  const flushSave = useCallback(() => {
    if (!pendingBlocks.current) return;
    const next = pendingBlocks.current;
    pendingBlocks.current = null;
    clearTimeout(saveTimer.current);
    supabase.from("majarra_screenplay")
      .upsert({ project_id: projectId, blocks: next }, { onConflict: "project_id" });
    setSaveState("saved");
  }, [projectId]);

  const scheduleSave = useCallback((next: Block[]) => {
    setSaveState("unsaved");
    pendingBlocks.current = next;
    clearTimeout(saveTimer.current);
    saveTimer.current = setTimeout(async () => {
      pushHistory(next);
      setSaveState("saving");
      pendingBlocks.current = null;
      await supabase
        .from("majarra_screenplay")
        .upsert({ project_id: projectId, blocks: next }, { onConflict: "project_id" });
      setSaveState("saved");
    }, 800);
  }, [projectId]);

  // ALWAYS-SAVED: flush the pending screenplay before leaving the tab / closing.
  useEffect(() => {
    const onHide = () => { if (document.visibilityState === "hidden") flushSave(); };
    window.addEventListener("beforeunload", flushSave);
    document.addEventListener("visibilitychange", onHide);
    return () => {
      flushSave();
      window.removeEventListener("beforeunload", flushSave);
      document.removeEventListener("visibilitychange", onHide);
    };
  }, [flushSave]);

  // Scenes derived directly from blocks — includes action text following each heading
  const scenes: Scene[] = blocks.reduce<Scene[]>((acc, block, bi) => {
    if (block.type === "scene_heading" && block.text.trim()) {
      // Collect action blocks until next scene heading
      const actionBlocks: string[] = [];
      for (let j = bi + 1; j < blocks.length; j++) {
        if (blocks[j].type === "scene_heading") break;
        if (blocks[j].type === "action" && blocks[j].text.trim()) {
          actionBlocks.push(blocks[j].text);
        }
      }
      acc.push({ id: block.id, text: block.text, index: acc.length, actionText: actionBlocks.join("\n\n") });
    }
    return acc;
  }, []);

  const [cardZoom, setCardZoom] = useState(100); // Cards view zoom, 50–200%
  const [acts, setActs] = useState([
    { name: "Act One", count: 0 },
    { name: "Act Two", count: 0 },
    { name: "Act Three", count: 0 },
  ]);
  const [showActConfig, setShowActConfig] = useState(false);
  const [draggingIdx, setDraggingIdx] = useState<number | null>(null); // absolute index in order[]
  const [order, setOrder] = useState<number[]>([]);
  const [actsEnabled, setActsEnabled] = useState(false);

  // Keep order in sync when scene count changes
  useEffect(() => {
    setOrder(prev => {
      const n = scenes.length;
      if (prev.length === n) return prev;
      // Preserve existing order, append new indices
      const existing = prev.filter(i => i < n);
      const missing = Array.from({ length: n }, (_, i) => i).filter(i => !existing.includes(i));
      return [...existing, ...missing];
    });
  }, [scenes.length]);

  // ── Print cards (corkboard) ────────────────────────────────────────────────
  function handlePrintCards() {
    const cardOf = (oi: number): PrintCard | null => {
      const sc = scenes[oi];
      if (!sc) return null;
      return { number: sc.index + 1, heading: sc.text, synopsis: sc.actionText };
    };
    let groups: CardGroup[];
    if (actsEnabled) {
      let offset = 0;
      groups = acts.map((act) => {
        const slice = order.slice(offset, offset + act.count);
        offset += act.count;
        return { name: act.name, cards: slice.map(cardOf).filter(Boolean) as PrintCard[] };
      });
    } else {
      groups = [{ name: null, cards: order.map(cardOf).filter(Boolean) as PrintCard[] }];
    }
    printCards(projectTitle, groups);
  }

  // ── Cards → Script ────────────────────────────────────────────────────────
  function addSceneFromCards() {
    const nb: Block = { id: crypto.randomUUID(), type: "scene_heading", text: "INT. NEW SCENE — DAY" };
    const next = [...blocks, nb];
    setBlocks(next);
    scheduleSave(next);
  }

  function updateSceneText(blockId: string, text: string) {
    const next = blocks.map(b => b.id === blockId ? { ...b, text: text.toUpperCase() } : b);
    setBlocks(next);
    scheduleSave(next);
  }

  // Delete a whole scene from the Cards view: the heading plus every block
  // under it, up to (not including) the next scene heading.
  function deleteScene(sceneBlockId: string) {
    const idx = blocks.findIndex(b => b.id === sceneBlockId);
    if (idx === -1) return;
    const heading = blocks[idx].text || `Scene ${idx + 1}`;
    if (!window.confirm(`${t("cDelete")}: ${heading}?`)) return;
    let end = idx + 1;
    while (end < blocks.length && blocks[end].type !== "scene_heading") end++;
    const next = [...blocks.slice(0, idx), ...blocks.slice(end)];
    const safe = next.length ? next : [{ id: Math.random().toString(36).slice(2), type: "action" as const, text: "" }];
    setBlocks(safe);
    scheduleSave(safe);
  }

  function updateSceneAction(sceneBlockId: string, actionText: string) {
    const idx = blocks.findIndex(b => b.id === sceneBlockId);
    if (idx === -1) return;

    // Find the range of action blocks immediately after this scene heading
    let insertAt = idx + 1;
    const toRemove = new Set<string>();
    for (let j = idx + 1; j < blocks.length; j++) {
      if (blocks[j].type === "scene_heading") break;
      if (blocks[j].type === "action") { toRemove.add(blocks[j].id); insertAt = j + 1; }
    }

    const newActionBlocks: Block[] = actionText.trim()
      ? actionText.split("\n\n").filter(t => t.trim()).map(t => ({
          id: crypto.randomUUID(), type: "action" as const, text: t.trim(),
        }))
      : [];

    // Remove old action blocks, insert new ones at the same position
    const without = blocks.filter(b => !toRemove.has(b.id));
    const insertPos = without.findIndex(b => b.id === sceneBlockId) + 1;
    const next = [
      ...without.slice(0, insertPos),
      ...newActionBlocks,
      ...without.slice(insertPos),
    ];
    setBlocks(next);
    scheduleSave(next);
  }

  // Drop handler — moves card from one absolute position to another
  function handleDrop(toAbsolute: number) {
    if (draggingIdx === null || draggingIdx === toAbsolute) { setDraggingIdx(null); return; }
    const next = [...order];
    const [moved] = next.splice(draggingIdx, 1);
    next.splice(toAbsolute > draggingIdx ? toAbsolute - 1 : toAbsolute, 0, moved);
    setOrder(next);
    setDraggingIdx(null);
  }

  // When dropping INTO an act, also update act counts if crossing boundary
  function handleDropInAct(toAbsolute: number, toActIdx: number) {
    if (draggingIdx === null) return;
    // Find which act the dragged card is currently in
    let fromActIdx = 0, cumulative = 0;
    for (let a = 0; a < acts.length; a++) {
      cumulative += acts[a].count;
      if (draggingIdx < cumulative) { fromActIdx = a; break; }
    }
    handleDrop(toAbsolute);
    // If crossing act boundary, update counts
    if (fromActIdx !== toActIdx) {
      setActs(prev => prev.map((act, i) => {
        if (i === fromActIdx) return { ...act, count: Math.max(0, act.count - 1) };
        if (i === toActIdx)   return { ...act, count: act.count + 1 };
        return act;
      }));
    }
  }

  const cardMinW = Math.round(210 * (cardZoom / 100)); // grid track width follows zoom

  // Rebuild the editor DOM whenever we return to the Script tab
  // (Cards / Title edits may have mutated blocks while it was hidden)
  useEffect(() => {
    if (tab === "script") setTimeout(() => hydrateRef.current?.(), 40);
  }, [tab]);

  const tabs = [
    { id: "title",     Icon: FileText, label: t("titlePage") },
    { id: "script",    Icon: FileText, label: t("script") },
    { id: "cards",     Icon: Columns2, label: t("cards") },
    { id: "breakdown", Icon: Tag,      label: "Breakdown" },
  ];

  return (
    <div style={{ display:"flex", flexDirection:"column", height:"100%", background:"var(--c-0a0e17)" }}>

      {/* Tab bar */}
      <div style={{ display:"flex", background:"var(--c-0c111b)", borderBottom:"1px solid var(--c-182032)", padding:"0 16px", alignItems:"center", flexShrink:0, height:40 }}>
        {tabs.map(({ id, Icon, label }) => (
          <button key={id} onClick={() => setTab(id as any)}
            style={{
              padding:"0 16px", height:"100%", fontSize:12, fontFamily:"DM Mono, monospace",
              color: tab === id ? "var(--c-6b93c9)" : "var(--c-586b8a)",
              cursor:"pointer", background:"transparent", border:"none",
              borderBottom:`2px solid ${tab === id ? "var(--c-6b93c9)" : "transparent"}`,
              display:"flex", alignItems:"center", gap:7, letterSpacing:".04em",
              transition:"all .12s",
            }}>
            <Icon size={13} />{label}
          </button>
        ))}
      </div>

      {/* Body */}
      <div style={{ flex:1, overflow:"hidden" }}>

        {/* ── TITLE TAB ── always mounted */}
        <div style={{ height:"100%", overflow:"hidden", display: tab === "title" ? "block" : "none" }}>
          {/* Web: a disabled fieldset makes every field read-only for Viewers */}
          <fieldset disabled={!getBoot().canEdit} style={{ border:"none", margin:0, padding:0, minWidth:0, height:"100%" }}>
            <TitlePageEditor projectId={projectId} />
          </fieldset>
        </div>

        {/* ── SCRIPT TAB ── always mounted, hidden when on Cards */}
        <div style={{ height:"100%", overflow:"hidden", display: tab === "script" ? "block" : "none" }}>
          <ScreenplayEditor projectId={projectId} projectTitle={projectTitle} blocks={blocks} setBlocks={setBlocks} scheduleSave={scheduleSave} onUndo={undo} onRedo={redo} canUndo={canUndo} canRedo={canRedo} onExternalChange={(fn) => { hydrateRef.current = fn; }} />
        </div>

        {/* ── CARDS TAB ── */}
        {tab === "cards" && (
          <fieldset disabled={!getBoot().canEdit} style={{ display:"flex", flexDirection:"column", height:"100%", overflow:"hidden", border:"none", margin:0, padding:0, minWidth:0 }}>

            {/* Cards toolbar */}
            <div style={{ height:40, background:"var(--c-0e131f)", borderBottom:"1px solid var(--c-182032)", display:"flex", alignItems:"center", padding:"0 16px", gap:10, flexShrink:0 }}>
              <div style={{ marginLeft:"auto", display:"flex", alignItems:"center", gap:8 }}>
                <button onClick={handlePrintCards}
                  style={{ background:"transparent", border:"1px solid var(--c-233149)", borderRadius:5, padding:"3px 10px", fontSize:10, fontFamily:"DM Mono, monospace", color:"var(--c-7e8aa6)", cursor:"pointer", display:"flex", alignItems:"center", gap:5 }}>
                  <Printer size={12}/> Print
                </button>
                <button onClick={addSceneFromCards}
                  style={{ background:"var(--c-6b93c9)", border:"none", borderRadius:5, padding:"3px 10px", fontSize:10, fontFamily:"DM Mono, monospace", color:"var(--c-0a0e17)", cursor:"pointer", display:"flex", alignItems:"center", gap:5 }}>
                  <Plus size={12}/> {t("addScene")}
                </button>
                <button onClick={() => setShowActConfig(!showActConfig)}
                  style={{ background:"var(--c-141b2b)", border:`1px solid ${actsEnabled?"var(--c-6b93c9)":"var(--c-233149)"}`, borderRadius:5, padding:"3px 10px", fontSize:10, fontFamily:"DM Mono, monospace", color:actsEnabled?"var(--c-6b93c9)":"var(--c-7e8aa6)", cursor:"pointer", display:"flex", alignItems:"center", gap:5 }}>
                  <SlidersHorizontal size={12}/> Acts {actsEnabled && "✓"}
                </button>
                {/* Zoom */}
                <div style={{ display:"flex", alignItems:"center", gap:4, background:"var(--c-141b2b)", border:"1px solid var(--c-233149)", borderRadius:5, padding:"1px 4px" }}>
                  <button onClick={() => setCardZoom(z => Math.max(50, z - 10))} title="Zoom out"
                    style={{ background:"transparent", border:"none", color:"var(--c-7e8aa6)", cursor:"pointer", fontSize:14, padding:"0 5px", lineHeight:1 }}>−</button>
                  <span onClick={() => setCardZoom(100)} title="Reset zoom"
                    style={{ fontSize:10, fontFamily:"DM Mono, monospace", color:"var(--c-7e8aa6)", cursor:"pointer", minWidth:34, textAlign:"center" }}>{cardZoom}%</span>
                  <button onClick={() => setCardZoom(z => Math.min(200, z + 10))} title="Zoom in"
                    style={{ background:"transparent", border:"none", color:"var(--c-7e8aa6)", cursor:"pointer", fontSize:14, padding:"0 5px", lineHeight:1 }}>+</button>
                </div>
              </div>
            </div>

            <div style={{ flex:1, overflowY:"auto", background:"var(--c-121824)", padding:20 }}>

              {scenes.length === 0 ? (
                <div style={{ textAlign:"center", marginTop:80 }}>
                  <p style={{ color:"var(--c-586b8a)", fontFamily:"DM Mono, monospace", fontSize:13 }}>{t("writeScenes")}</p>
                </div>
              ) : (
                <>
                  {/* Act config panel — only shown when toggled */}
                  {showActConfig && (
                    <div style={{ background:"var(--c-0e131f)", border:"1px solid var(--c-233149)", borderRadius:8, padding:"14px 16px", marginBottom:20 }}>
                      <div style={{ fontSize:11, fontFamily:"DM Mono, monospace", color:"var(--c-7e8aa6)", textTransform:"uppercase", letterSpacing:".1em", marginBottom:12, display:"flex", justifyContent:"space-between" }}>
                        <span>Define Acts</span>
                        <button onClick={() => setShowActConfig(false)} style={{ background:"transparent", border:"none", color:"var(--c-3d4c66)", cursor:"pointer" }}><X size={14}/></button>
                      </div>
                      {acts.map((act, i) => (
                        <div key={i} style={{ display:"flex", alignItems:"center", gap:10, marginBottom:8 }}>
                          <span style={{ fontSize:11, fontFamily:"DM Mono, monospace", color:"var(--c-6b93c9)", width:20 }}>{i+1}</span>
                          <input value={act.name} onChange={e => setActs(acts.map((a,j) => j===i ? {...a,name:e.target.value} : a))}
                            style={{ background:"var(--c-141b2b)", border:"1px solid var(--c-233149)", borderRadius:5, padding:"5px 8px", fontSize:11, fontFamily:"DM Mono, monospace", color:"var(--c-aab4cc)", width:160, outline:"none" }}/>
                          <input type="number" value={act.count} onChange={e => setActs(acts.map((a,j) => j===i ? {...a,count:parseInt(e.target.value)||1} : a))}
                            style={{ background:"var(--c-141b2b)", border:"1px solid var(--c-233149)", borderRadius:5, padding:"5px 8px", fontSize:11, fontFamily:"DM Mono, monospace", color:"var(--c-aab4cc)", width:60, outline:"none", textAlign:"center" }}/>
                          <span style={{ fontSize:11, color:"var(--c-586b8a)", fontFamily:"DM Mono, monospace" }}>scenes</span>
                          {acts.length > 1 && (
                            <button onClick={() => setActs(acts.filter((_,j)=>j!==i))} style={{ background:"transparent", border:"none", color:"var(--c-3d4c66)", cursor:"pointer" }}><Trash2 size={13}/></button>
                          )}
                        </div>
                      ))}
                      <div style={{ display:"flex", gap:8, marginTop:12 }}>
                        <button onClick={() => setActs([...acts, { name:`Act ${acts.length+1}`, count:5 }])}
                          style={{ background:"var(--c-141b2b)", border:"1px solid var(--c-233149)", borderRadius:5, padding:"5px 12px", fontSize:11, fontFamily:"DM Mono, monospace", color:"var(--c-7e8aa6)", cursor:"pointer" }}>+ Add act</button>
                        <button onClick={() => {
                          // If counts don't cover all scenes, auto-distribute evenly
                          const total = acts.reduce((s, a) => s + a.count, 0);
                          if (total !== scenes.length && scenes.length > 0) {
                            const third = Math.ceil(scenes.length / acts.length);
                            setActs(prev => prev.map((a, i) => ({
                              ...a,
                              count: i < prev.length - 1 ? third : Math.max(1, scenes.length - third * (prev.length - 1)),
                            })));
                          }
                          setActsEnabled(true); setShowActConfig(false);
                        }}
                          style={{ background:"var(--c-141b2b)", border:"1px solid var(--c-6b93c9)", borderRadius:5, padding:"5px 12px", fontSize:11, fontFamily:"DM Mono, monospace", color:"var(--c-6b93c9)", cursor:"pointer", display:"flex", alignItems:"center", gap:5 }}>
                          <Check size={12}/>Apply
                        </button>
                        <button onClick={() => { setActsEnabled(false); setShowActConfig(false); }}
                          style={{ background:"var(--c-141b2b)", border:"1px solid var(--c-233149)", borderRadius:5, padding:"5px 12px", fontSize:11, fontFamily:"DM Mono, monospace", color:"var(--c-61708e)", cursor:"pointer" }}>
                          Clear
                        </button>
                      </div>
                    </div>
                  )}

                  {actsEnabled ? (
                    /* ── Acts view ── */
                    (() => {
                      let offset = 0;
                      return acts.map((act, ai) => {
                        const actStart = offset;
                        const slice = order.slice(actStart, actStart + act.count);
                        offset += act.count;
                        return (
                          <div key={ai} style={{ marginBottom: 32 }}>
                            {/* Act header */}
                            <div style={{ display:"flex", alignItems:"center", gap:10, marginBottom:12 }}>
                              <span style={{ fontFamily:"Anton, sans-serif", fontSize:13, letterSpacing:".12em", color:"var(--c-6b93c9)", textTransform:"uppercase" }}>{act.name}</span>
                              <span style={{ fontSize:10, color:"var(--c-3d4c66)", fontFamily:"DM Mono, monospace" }}>{slice.length} scenes</span>
                              <div style={{ flex:1, height:1, background:"var(--c-233149)" }}/>
                            </div>
                            {/* Drop zone for this act */}
                            <div
                              style={{ display:"grid", gridTemplateColumns:`repeat(auto-fill,minmax(${cardMinW}px,1fr))`, gap:14, minHeight:100, padding:4, borderRadius:6, border:"1px dashed transparent", transition:"border-color .15s" }}
                              onDragOver={e => { e.preventDefault(); e.currentTarget.style.borderColor="color-mix(in srgb, var(--c-6b93c9) 19%, transparent)"; }}
                              onDragLeave={e => { e.currentTarget.style.borderColor="transparent"; }}
                              onDrop={e => { e.currentTarget.style.borderColor="transparent"; handleDropInAct(actStart + slice.length, ai); }}
                            >
                              {slice.map((oi, ci) => {
                                const sc = scenes[oi];
                                if (!sc) return null;
                                const absIdx = actStart + ci;
                                return <SceneCard key={sc.id} sc={sc} absIdx={absIdx} draggingIdx={draggingIdx} onDragStart={() => setDraggingIdx(absIdx)} onDrop={() => handleDropInAct(absIdx, ai)} onUpdateText={updateSceneText} onUpdateAction={updateSceneAction} onDelete={deleteScene} />;
                              })}
                            </div>
                          </div>
                        );
                      });
                    })()
                  ) : (
                    /* ── Flat grid ── */
                    <div style={{ display:"grid", gridTemplateColumns:`repeat(auto-fill,minmax(${cardMinW}px,1fr))`, gap:14 }}>
                      {order.map((oi, ci) => {
                        const sc = scenes[oi];
                        if (!sc) return null;
                        return <SceneCard key={sc.id} sc={sc} absIdx={ci} draggingIdx={draggingIdx} onDragStart={() => setDraggingIdx(ci)} onDrop={() => handleDrop(ci)} onUpdateText={updateSceneText} onUpdateAction={updateSceneAction} onDelete={deleteScene} />;
                      })}
                    </div>
                  )}
                  </>
              )}
            </div>
          </fieldset>
        )}

        {/* ── BREAKDOWN TAB ── */}
        {tab === "breakdown" && (
          <BreakdownView projectId={projectId} title={projectTitle} blocks={blocks} scenes={scenes.map(s => ({ id: s.id, text: s.text, index: s.index }))} />
        )}
      </div>

      {/* Status bar */}
      <div style={{ height:28, background:"var(--c-121824)", borderTop:"1px solid var(--c-233149)", display:"flex", alignItems:"center", padding:"0 16px", flexShrink:0 }}>
        <span style={{ fontSize:10, color:"var(--c-3d4c66)", fontFamily:"DM Mono, monospace", paddingRight:12, borderRight:"1px solid var(--c-233149)" }}>
          {scenes.length} scenes
        </span>
      </div>
    </div>
  );
}
