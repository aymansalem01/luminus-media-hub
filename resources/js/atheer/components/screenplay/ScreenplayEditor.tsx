"use client";

import { useEffect, useRef, useState } from "react";
import { createClient } from "@/lib/supabase/client";
import { PanelRight, Plus, Trash2, MessageSquarePlus, Tag as TagIcon, ChevronLeft, Sparkles, Loader2 } from "lucide-react";
import ImportButton from "./ImportButton";
import ExportButton from "./ExportButton";
import PrintButton from "./PrintButton";
import VersionsMenu from "./VersionsMenu";
import { useI18n } from "@/lib/i18n/context";
import { CATEGORIES, catColor, rgba } from "@/lib/breakdown";
import { loadAISettings, aiConfigured } from "@/lib/ai-settings";
import { getBoot } from "@/lib/web/boot";

// Web: Viewers, lecturers and people whose access ended get a read-only page.
const canEdit = getBoot().canEdit;

// ─── Types ────────────────────────────────────────────────────────────────────
export type BlockType =
  | "scene_heading" | "action" | "character"
  | "dialogue" | "parenthetical" | "transition";

export type Block = { id: string; type: BlockType; text: string };

type Note = {
  id: string;
  quote: string;
  body: string;
  block_id: string | null;
  start_offset: number | null;
  end_offset: number | null;
};

type ElementTag = {
  id: string;
  element_id: string;
  block_id: string | null;
  scene_id: string | null;
  quote: string;
  start_offset: number | null;
  end_offset: number | null;
  category: string;
  name: string;
};

type Anchor = { quote: string; start_offset: number | null; end_offset: number | null };
type Mark = { start: number; end: number; id: string; kind: "note" | "tag"; color?: string };

// ─── Constants ────────────────────────────────────────────────────────────────
const FORMAT_LIST: { type: BlockType; shortcut: string }[] = [
  { type: "scene_heading",  shortcut: "1" },
  { type: "action",         shortcut: "2" },
  { type: "character",      shortcut: "3" },
  { type: "parenthetical",  shortcut: "4" },
  { type: "dialogue",       shortcut: "5" },
  { type: "transition",     shortcut: "6" },
];
const FORMAT_TYPES = FORMAT_LIST.map((f) => f.type);

const NEXT_TYPE: Record<BlockType, BlockType> = {
  scene_heading: "action",
  action:        "action",
  character:     "dialogue",
  dialogue:      "action",
  parenthetical: "dialogue",
  transition:    "scene_heading",
};

const PLACEHOLDERS: Record<BlockType, string> = {
  scene_heading: "INT. LOCATION — DAY",
  action:        "Action",
  character:     "CHARACTER",
  dialogue:      "Dialogue",
  parenthetical: "(beat)",
  transition:    "CUT TO:",
};

const USABLE_PAGE_H = 933; // A4 content height @96dpi minus margins

function uid() {
  return typeof crypto !== "undefined" ? crypto.randomUUID() : Math.random().toString(36).slice(2);
}
function emptyBlock(type: BlockType = "action"): Block {
  return { id: uid(), type, text: "" };
}
function esc(s: string) {
  return s.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
}

// Resolve an anchor's [start,end] within a block's current text, with quote fallback.
function resolveRange(text: string, a: Anchor): { start: number; end: number } | null {
  const qs = a.start_offset, qe = a.end_offset;
  if (qs != null && qe != null && qe <= text.length && text.slice(qs, qe) === a.quote) {
    return { start: qs, end: qe };
  }
  if (a.quote) {
    const idx = text.indexOf(a.quote);
    if (idx >= 0) return { start: idx, end: idx + a.quote.length };
  }
  return null; // text gone — mark becomes orphan (still shown in panel)
}

// marks must already be resolved against b.text
function renderBlockHTML(b: Block, marks: Mark[]): string {
  const empty = !b.text.trim();
  const ph = (PLACEHOLDERS[b.type] || "").replace(/"/g, "&quot;");
  const attrs = `data-bid="${b.id}" data-type="${b.type}"${empty ? ` data-empty="1" data-ph="${ph}"` : ""}`;

  if (empty) return `<div ${attrs}><br></div>`;
  if (marks.length === 0) return `<div ${attrs}>${esc(b.text)}</div>`;

  const sorted = [...marks].sort((a, z) => a.start - z.start || (a.kind === "tag" ? -1 : 1));
  let html = "", cursor = 0;
  for (const m of sorted) {
    if (m.start < cursor || m.end > b.text.length) continue; // skip overlap / orphan
    html += esc(b.text.slice(cursor, m.start));
    if (m.kind === "note") {
      html += `<span data-note="${m.id}">${esc(b.text.slice(m.start, m.end))}</span>`;
    } else {
      html += `<span data-tag="${m.id}" style="background:${m.color};border-radius:2px;cursor:pointer;">${esc(b.text.slice(m.start, m.end))}</span>`;
    }
    cursor = m.end;
  }
  html += esc(b.text.slice(cursor));
  return `<div ${attrs}>${html}</div>`;
}

// ─── Caret helpers ────────────────────────────────────────────────────────────
function caretOffsetIn(el: HTMLElement): number {
  const sel = window.getSelection();
  if (!sel || !sel.rangeCount) return 0;
  const r = sel.getRangeAt(0);
  const pre = document.createRange();
  pre.selectNodeContents(el);
  try { pre.setEnd(r.endContainer, r.endOffset); } catch { return 0; }
  return pre.toString().length;
}
function setCaret(el: HTMLElement, offset: number) {
  const range = document.createRange();
  const sel = window.getSelection();
  const walker = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
  let remaining = offset, placed = false, tn: Node | null;
  while ((tn = walker.nextNode())) {
    const len = tn.textContent?.length ?? 0;
    if (remaining <= len) { range.setStart(tn, remaining); placed = true; break; }
    remaining -= len;
  }
  if (!placed) { range.selectNodeContents(el); range.collapse(false); }
  else range.collapse(true);
  sel?.removeAllRanges();
  sel?.addRange(range);
}

// ─── Component ────────────────────────────────────────────────────────────────
type Props = {
  projectId: string;
  projectTitle?: string;
  blocks: Block[];
  setBlocks: React.Dispatch<React.SetStateAction<Block[]>>;
  scheduleSave: (blocks: Block[]) => void;
  onUndo?: () => void;
  onRedo?: () => void;
  canUndo?: boolean;
  canRedo?: boolean;
  onExternalChange?: (hydrate: () => void) => void;
};

type SelInfo = { bid: string; start: number; end: number; quote: string };
type Toolbar = { x: number; y: number } | null;

export default function ScreenplayEditor({
  projectId, projectTitle = "Screenplay", blocks, setBlocks, scheduleSave,
  onUndo, onRedo, canUndo, canRedo, onExternalChange,
}: Props) {
  const supabase = createClient();
  const { t, lang, dir } = useI18n();

  const [activeType, setActiveType] = useState<BlockType>("action");
  // AI draft + mode persist across route remounts (sessionStorage, per project).
  const [mode, setMode] = useState<"write" | "ai">(() => {
    try { return JSON.parse(sessionStorage.getItem(`atheer:ai:${projectId}`) || "{}").mode === "ai" ? "ai" : "write"; }
    catch { return "write"; }
  });
  const [aiText, setAiText] = useState<string>(() => {
    try { return JSON.parse(sessionStorage.getItem(`atheer:ai:${projectId}`) || "{}").aiText || ""; }
    catch { return ""; }
  });
  const [aiState, setAiState]       = useState<"idle" | "converting" | "error">("idle");
  const [aiError, setAiError]       = useState("");
  const [panelOpen, setPanelOpen]   = useState(true);
  const [zoom, setZoom]             = useState(100);
  const [pageCount, setPageCount]   = useState(1);
  const [notes, setNotes]           = useState<Note[]>([]);
  const [tags, setTags]             = useState<ElementTag[]>([]);
  const [toolbar, setToolbar]       = useState<Toolbar>(null);
  const [tagMenu, setTagMenu]       = useState(false);
  const [tagPopover, setTagPopover] = useState<{ x: number; y: number; tag: ElementTag } | null>(null);
  const [activeNote, setActiveNote] = useState<string | null>(null);

  const editorRef   = useRef<HTMLDivElement>(null);
  const blocksRef   = useRef<Block[]>(blocks);
  const notesRef    = useRef<Note[]>([]);
  const tagsRef     = useRef<ElementTag[]>([]);
  const pendingSel  = useRef<SelInfo | null>(null);
  const saveTimer   = useRef<ReturnType<typeof setTimeout>>();
  const breakTimer  = useRef<ReturnType<typeof setTimeout>>();
  const noteTimers  = useRef<Record<string, ReturnType<typeof setTimeout>>>({});
  const loaded      = useRef(false);

  // Keep the AI draft + mode alive when the user navigates away and back.
  useEffect(() => {
    try { sessionStorage.setItem(`atheer:ai:${projectId}`, JSON.stringify({ mode, aiText })); } catch {}
  }, [mode, aiText, projectId]);

  blocksRef.current = blocks;
  notesRef.current  = notes;
  tagsRef.current   = tags;

  // ── resolved marks (notes + tags) for a block ────────────────────────────────
  function marksForBlock(b: Block): Mark[] {
    const out: Mark[] = [];
    notesRef.current.filter((n) => n.block_id === b.id).forEach((n) => {
      const r = resolveRange(b.text, n);
      if (r) out.push({ ...r, id: n.id, kind: "note" });
    });
    tagsRef.current.filter((tg) => tg.block_id === b.id).forEach((tg) => {
      const r = resolveRange(b.text, tg);
      if (r) out.push({ ...r, id: tg.id, kind: "tag", color: rgba(catColor(tg.category), 0.30) });
    });
    return out;
  }
  // nearest preceding scene heading id for a block
  function sceneIdForBlock(bid: string): string | null {
    const arr = blocksRef.current;
    const idx = arr.findIndex((b) => b.id === bid);
    for (let j = idx; j >= 0; j--) if (arr[j].type === "scene_heading") return arr[j].id;
    return null;
  }

  // ── DOM helpers ────────────────────────────────────────────────────────────
  function currentBlockEl(): HTMLElement | null {
    const ed = editorRef.current, sel = window.getSelection();
    if (!ed || !sel || !sel.rangeCount) return null;
    let n: Node | null = sel.anchorNode;
    while (n && n.parentNode !== ed) n = n.parentNode;
    const el = n as HTMLElement | null;
    return el && el.dataset && el.dataset.bid ? el : null;
  }
  function blockElFromNode(node: Node | null): HTMLElement | null {
    const ed = editorRef.current;
    let n: Node | null = node;
    while (n && n !== ed) {
      if (n.nodeType === 1 && (n as HTMLElement).dataset?.bid) return n as HTMLElement;
      n = n.parentNode;
    }
    return null;
  }
  function prevBlockEl(el: HTMLElement): HTMLElement | null {
    let p = el.previousElementSibling as HTMLElement | null;
    while (p && !p.dataset.bid) p = p.previousElementSibling as HTMLElement | null;
    return p;
  }
  function setEmpty(el: HTMLElement, empty: boolean) {
    const type = (el.dataset.type as BlockType) || "action";
    if (empty) {
      el.dataset.empty = "1";
      el.dataset.ph = PLACEHOLDERS[type] || "";
      if (el.childNodes.length === 0) el.innerHTML = "<br>";
    } else {
      delete el.dataset.empty;
      delete el.dataset.ph;
    }
  }
  // offset of a (container,offset) point within block element's text
  function offsetInBlock(block: HTMLElement, container: Node, off: number): number {
    const pre = document.createRange();
    pre.selectNodeContents(block);
    try { pre.setEnd(container, off); } catch { return 0; }
    return pre.toString().length;
  }

  // ── Read DOM → blocks ──────────────────────────────────────────────────────
  function readDOM(): Block[] {
    const ed = editorRef.current;
    if (!ed) return blocksRef.current;
    const out: Block[] = [];
    let prevType: BlockType = "action";
    Array.from(ed.childNodes).forEach((node) => {
      if (node.nodeType === Node.TEXT_NODE) {
        const txt = node.textContent || "";
        if (!txt.trim()) { (node as ChildNode).remove(); return; }
        const div = document.createElement("div");
        div.dataset.bid = uid(); div.dataset.type = prevType;
        div.textContent = txt;
        ed.replaceChild(div, node);
        out.push({ id: div.dataset.bid, type: prevType, text: txt });
        return;
      }
      const el = node as HTMLElement;
      if (!el.dataset) return;
      if (el.dataset.pb) return; // skip page-break spacers
      let type = el.dataset.type as BlockType;
      if (!type) { type = NEXT_TYPE[prevType]; el.dataset.type = type; }
      if (!el.dataset.bid) el.dataset.bid = uid();
      const text = el.textContent || "";
      setEmpty(el, !text.trim());
      out.push({ id: el.dataset.bid, type, text });
      prevType = type;
    });
    if (out.length === 0) {
      const b = emptyBlock("action");
      ed.innerHTML = renderBlockHTML(b, []);
      out.push(b);
    }
    return out;
  }

  // ── After any edit ─────────────────────────────────────────────────────────
  function afterEdit() {
    const next = readDOM();
    setBlocks(next);
    clearTimeout(saveTimer.current);
    saveTimer.current = setTimeout(() => { scheduleSave(blocksRef.current); }, 700);
    scheduleBreaks();
    updateActive();
  }

  // ALWAYS-SAVED: on unmount (navigating away), push the latest blocks straight
  // to the parent's save queue so its own flush-on-unmount writes them.
  useEffect(() => {
    return () => { clearTimeout(saveTimer.current); scheduleSave(blocksRef.current); };
  }, [scheduleSave]);
  function updateActive() {
    const cur = currentBlockEl();
    if (cur) setActiveType((cur.dataset.type as BlockType) || "action");
  }

  // ── Build / hydrate DOM ──────────────────────────────────────────────────────
  function buildDOM(arr: Block[]) {
    const ed = editorRef.current;
    if (!ed) return;
    ed.innerHTML = (arr.length ? arr : [emptyBlock()])
      .map((b) => renderBlockHTML(b, marksForBlock(b))).join("");
    setTimeout(recomputeBreaks, 0);
  }
  async function loadAnnotations() {
    const [{ data: noteData }, { data: tagData }] = await Promise.all([
      supabase.from("majarra_screenplay_notes").select("*").eq("project_id", projectId).order("created_at", { ascending: true }),
      supabase.from("majarra_element_tags").select("*, majarra_elements(category,name)").eq("project_id", projectId),
    ]);
    const ns = (noteData as Note[]) ?? [];
    const tg: ElementTag[] = ((tagData as any[]) ?? []).map((r) => ({
      ...r, category: r.majarra_elements?.category ?? "custom", name: r.majarra_elements?.name ?? r.quote,
    }));
    setNotes(ns); notesRef.current = ns;
    setTags(tg); tagsRef.current = tg;
  }

  // Reload annotations (tags/notes added elsewhere, e.g. Breakdown auto-generate) then redraw
  async function triggerHydrate() {
    await loadAnnotations();
    buildDOM(blocksRef.current);
  }

  // re-render DOM but keep the caret where it was
  function rehydrate() {
    const ed = editorRef.current;
    if (!ed) return;
    const cur = currentBlockEl();
    const saved = cur ? { bid: cur.dataset.bid!, offset: caretOffsetIn(cur) } : null;
    buildDOM(blocksRef.current);
    if (saved) {
      const el = ed.querySelector(`[data-bid="${saved.bid}"]`) as HTMLElement | null;
      if (el) setCaret(el, saved.offset);
    }
  }

  useEffect(() => { onExternalChange?.(triggerHydrate); }, []); // eslint-disable-line

  // ── Page breaks ───────────────────────────────────────────────────────────
  function scheduleBreaks() {
    clearTimeout(breakTimer.current);
    breakTimer.current = setTimeout(recomputeBreaks, 250);
  }
  function recomputeBreaks() {
    const ed = editorRef.current;
    if (!ed) return;
    const cur = currentBlockEl();
    const saved = cur ? { bid: cur.dataset.bid!, offset: caretOffsetIn(cur) } : null;
    Array.from(ed.querySelectorAll("[data-pb]")).forEach((n) => n.remove());

    let cumH = 0, page = 1;
    const children = Array.from(ed.children).filter((c) => (c as HTMLElement).dataset.bid) as HTMLElement[];
    for (const el of children) {
      const mt = parseInt(getComputedStyle(el).marginTop) || 0;
      const h = el.offsetHeight + mt;
      if (cumH + h > USABLE_PAGE_H && cumH > 0) {
        page++;
        ed.insertBefore(makeSpacer(page - 1), el);
        cumH = h;
      } else cumH += h;
    }
    setPageCount(page);
    if (saved) {
      const el = ed.querySelector(`[data-bid="${saved.bid}"]`) as HTMLElement | null;
      if (el) setCaret(el, saved.offset);
    }
  }
  function makeSpacer(endedPage: number): HTMLElement {
    const d = document.createElement("div");
    d.setAttribute("contenteditable", "false");
    d.dataset.pb = "1";
    // span full sheet width (cancel the page padding) so the gap reads as a real break.
    // logical margins auto-mirror under dir=rtl so the gap never drifts.
    d.style.cssText = [
      "user-select:none", "-webkit-user-select:none",
      "margin-block:30px",            // white breathing room so text never kisses the edge
      "margin-inline-start:-144px",   // cancels the wide (binding) padding
      "margin-inline-end:-95px",      // cancels the narrow padding
      "height:34px",
      "background:var(--c-161d2e)",                 // canvas color → looks like a gap between sheets
      "position:relative",
      // bottom edge of the page above + top edge of the page below
      "border-top:1px solid var(--c-b6bfd6)",
      "border-bottom:1px solid var(--c-b6bfd6)",
      "box-shadow:inset 0 7px 9px -9px rgba(0,0,0,.55), inset 0 -7px 9px -9px rgba(0,0,0,.55)",
    ].join(";");
    // page number sits in the lower-right of the page that just ended
    const span = document.createElement("div");
    span.textContent = `${endedPage}.`;
    span.style.cssText = `position:absolute;bottom:calc(100% + 28px);${dir === "rtl" ? "left" : "right"}:64px;font:11px 'Courier New',monospace;color:var(--c-9aa5be);`;
    d.appendChild(span);
    return d;
  }

  // ── Load ─────────────────────────────────────────────────────────────────
  useEffect(() => {
    Promise.all([
      supabase.from("majarra_screenplay").select("blocks").eq("project_id", projectId).single(),
      supabase.from("majarra_screenplay_notes").select("*").eq("project_id", projectId).order("created_at", { ascending: true }),
      supabase.from("majarra_element_tags").select("*, majarra_elements(category,name)").eq("project_id", projectId),
    ]).then(([{ data: spData }, { data: noteData }, { data: tagData }]) => {
      const arr: Block[] =
        spData?.blocks && Array.isArray(spData.blocks) && spData.blocks.length > 0
          // Web: a line saved without text loads as an empty line instead of breaking the page.
          ? (spData.blocks as unknown as Block[]).map((b) => ({ ...b, text: b.text ?? "" })) : [emptyBlock("action")];
      const ns = (noteData as Note[]) ?? [];
      const tg: ElementTag[] = ((tagData as any[]) ?? []).map((r) => ({
        ...r, category: r.majarra_elements?.category ?? "custom", name: r.majarra_elements?.name ?? r.quote,
      }));
      setBlocks(arr);
      blocksRef.current = arr;
      setNotes(ns);
      notesRef.current = ns;
      setTags(tg);
      tagsRef.current = tg;
      loaded.current = true;
      setTimeout(() => {
        buildDOM(arr);
        scheduleSave(arr); // seed undo history
        const first = editorRef.current?.querySelector("[data-bid]") as HTMLElement | null;
        if (first) setCaret(first, 0);
      }, 30);
    });
  }, [projectId]);

  // ── Selection → toolbar ───────────────────────────────────────────────────
  function captureSelection(): SelInfo | null {
    const ed = editorRef.current, sel = window.getSelection();
    if (!ed || !sel || sel.rangeCount === 0 || sel.isCollapsed) return null;
    const range = sel.getRangeAt(0);
    if (!ed.contains(range.commonAncestorContainer)) return null;
    const block = blockElFromNode(range.startContainer);
    if (!block || !block.dataset.bid) return null;
    const start = offsetInBlock(block, range.startContainer, range.startOffset);
    const end   = offsetInBlock(block, range.endContainer, range.endOffset);
    const quote = sel.toString().trim();
    if (!quote || end <= start) return null;
    return { bid: block.dataset.bid, start: Math.min(start, end), end: Math.max(start, end), quote };
  }

  function showToolbarForSelection() {
    const info = captureSelection();
    setTagMenu(false);
    if (!info) { setToolbar(null); pendingSel.current = null; return; }
    const sel = window.getSelection()!;
    const rect = sel.getRangeAt(0).getBoundingClientRect();
    pendingSel.current = info;
    setToolbar({ x: rect.left + rect.width / 2, y: rect.top - 8 });
  }

  function onEditorMouseUp() {
    updateActive();
    setTimeout(showToolbarForSelection, 0);
  }
  function onEditorKeyUp() {
    updateActive();
  }
  function onContextMenu(e: React.MouseEvent) {
    const info = captureSelection();
    if (!info) return; // allow native menu when nothing selected
    e.preventDefault();
    pendingSel.current = info;
    setTagMenu(false);
    setToolbar({ x: e.clientX, y: e.clientY - 8 });
  }

  // ── Comments ─────────────────────────────────────────────────────────────
  async function addComment() {
    const info = pendingSel.current;
    if (!info) return;
    setToolbar(null);
    const { data } = await supabase.from("majarra_screenplay_notes")
      .insert({
        project_id: projectId, quote: info.quote, body: "",
        block_id: info.bid, start_offset: info.start, end_offset: info.end,
      })
      .select("*").single();
    if (data) {
      const next = [...notesRef.current, data as Note];
      setNotes(next);
      notesRef.current = next;
      setActiveNote((data as Note).id);
      setTimeout(rehydrate, 0);
      // focus the new note's textarea
      setTimeout(() => document.getElementById(`note-body-${(data as Note).id}`)?.focus(), 60);
    }
  }
  function updateNoteBody(id: string, body: string) {
    const next = notesRef.current.map((x) => x.id === id ? { ...x, body } : x);
    setNotes(next); notesRef.current = next;
    clearTimeout(noteTimers.current[id]);
    noteTimers.current[id] = setTimeout(() => { flushNoteBody(id); }, 500);
  }
  async function flushNoteBody(id: string) {
    clearTimeout(noteTimers.current[id]);
    const note = notesRef.current.find((x) => x.id === id);
    if (!note) return;
    const { error } = await supabase
      .from("majarra_screenplay_notes")
      .update({ body: note.body })
      .eq("id", id);
    if (error) console.error("[note save failed]", error.message, error);
  }
  async function deleteNote(id: string) {
    await supabase.from("majarra_screenplay_notes").delete().eq("id", id);
    const next = notesRef.current.filter((x) => x.id !== id);
    setNotes(next); notesRef.current = next;
    if (activeNote === id) setActiveNote(null);
    setTimeout(rehydrate, 0);
  }
  function focusNote(n: Note) {
    setActiveNote(n.id);
    const ed = editorRef.current;
    const span = ed?.querySelector(`[data-note="${n.id}"]`) as HTMLElement | null;
    if (span) {
      span.scrollIntoView({ behavior: "smooth", block: "center" });
      span.classList.add("sp-note-active");
      setTimeout(() => span.classList.remove("sp-note-active"), 1100);
    }
    document.getElementById(`note-card-${n.id}`)?.scrollIntoView({ behavior: "smooth", block: "nearest" });
  }
  // click a highlight in the script → focus its note card, or open the tag popover
  function onEditorClick(e: React.MouseEvent) {
    const noteEl = (e.target as HTMLElement).closest("[data-note]") as HTMLElement | null;
    if (noteEl?.dataset.note) {
      setTagPopover(null);
      const n = notesRef.current.find((x) => x.id === noteEl.dataset.note);
      if (n) { focusNote(n); return; }
    }
    const tagEl = (e.target as HTMLElement).closest("[data-tag]") as HTMLElement | null;
    if (tagEl?.dataset.tag) {
      const tg = tagsRef.current.find((x) => x.id === tagEl.dataset.tag);
      if (tg) { setTagPopover({ x: e.clientX, y: e.clientY, tag: tg }); return; }
    }
    setTagPopover(null);
  }

  async function removeTag(id: string) {
    setTagPopover(null);
    await supabase.from("majarra_element_tags").delete().eq("id", id);
    const next = tagsRef.current.filter((t) => t.id !== id);
    setTags(next); tagsRef.current = next;
    setTimeout(rehydrate, 0);
  }

  // ── Breakdown tagging ───────────────────────────────────────────────────────
  async function addTag(categoryKey: string) {
    const info = pendingSel.current;
    if (!info) return;
    setToolbar(null); setTagMenu(false);
    const name = info.quote.trim();
    if (!name) return;
    const sceneId = sceneIdForBlock(info.bid);

    // find-or-create element (case-insensitive within category)
    let elementId: string | null = null;
    const { data: existing } = await supabase
      .from("majarra_elements").select("id")
      .eq("project_id", projectId).eq("category", categoryKey).ilike("name", name).limit(1);
    if (existing && existing.length > 0) {
      elementId = existing[0].id;
    } else {
      const { data: created } = await supabase
        .from("majarra_elements")
        .insert({ project_id: projectId, category: categoryKey, name })
        .select("id").single();
      elementId = created?.id ?? null;
    }
    if (!elementId) return;

    const { data: tag } = await supabase
      .from("majarra_element_tags")
      .insert({
        project_id: projectId, element_id: elementId, scene_id: sceneId,
        block_id: info.bid, start_offset: info.start, end_offset: info.end, quote: info.quote,
      })
      .select("*").single();
    if (tag) {
      const flat: ElementTag = { ...(tag as any), category: categoryKey, name };
      const next = [...tagsRef.current, flat];
      setTags(next); tagsRef.current = next;
      setTimeout(rehydrate, 0);
    }
  }

  // ── Keyboard ───────────────────────────────────────────────────────────────
  function onKeyDown(e: React.KeyboardEvent<HTMLDivElement>) {
    const mod = e.ctrlKey || e.metaKey;
    if (toolbar) setToolbar(null);
    if (tagPopover) setTagPopover(null);

    if (mod && e.key === "z" && !e.shiftKey) { e.preventDefault(); onUndo?.(); return; }
    if (mod && (e.key === "y" || (e.key === "z" && e.shiftKey))) { e.preventDefault(); onRedo?.(); return; }

    if (mod && /^[1-6]$/.test(e.key)) {
      e.preventDefault();
      applyType(FORMAT_TYPES[parseInt(e.key) - 1]);
      return;
    }
    if (e.key === "Tab") {
      e.preventDefault();
      const cur = currentBlockEl();
      if (!cur) return;
      const i = FORMAT_TYPES.indexOf((cur.dataset.type as BlockType) || "action");
      applyType(FORMAT_TYPES[(i + 1) % FORMAT_TYPES.length]);
      return;
    }
    if (e.key === "Enter" && !e.shiftKey) { e.preventDefault(); onEnter(); return; }
    if (e.key === "Backspace") { maybeBackspaceMerge(e); return; }
  }

  function applyType(type: BlockType) {
    const cur = currentBlockEl();
    if (!cur) return;
    cur.dataset.type = type;
    if (cur.dataset.empty) cur.dataset.ph = PLACEHOLDERS[type] || "";
    setActiveType(type);
    afterEdit();
  }

  function onEnter() {
    const ed = editorRef.current;
    const cur = currentBlockEl();
    if (!ed || !cur) return;
    const type = (cur.dataset.type as BlockType) || "action";
    const offset = caretOffsetIn(cur);
    const full = cur.textContent || "";
    const before = full.slice(0, offset), after = full.slice(offset);

    cur.textContent = before;
    setEmpty(cur, !before.trim());

    const nt = NEXT_TYPE[type];
    const nb = document.createElement("div");
    nb.dataset.bid = uid(); nb.dataset.type = nt;
    if (after) nb.textContent = after; else { nb.innerHTML = "<br>"; setEmpty(nb, true); }
    if (cur.nextSibling) ed.insertBefore(nb, cur.nextSibling); else ed.appendChild(nb);
    setCaret(nb, 0);
    afterEdit();
  }

  function maybeBackspaceMerge(e: React.KeyboardEvent) {
    const cur = currentBlockEl();
    if (!cur) return;
    if (caretOffsetIn(cur) > 0) return;
    const prev = prevBlockEl(cur);
    if (!prev) { e.preventDefault(); return; }
    e.preventDefault();
    const prevLen = (prev.textContent || "").length;
    prev.textContent = (prev.textContent || "") + (cur.textContent || "");
    setEmpty(prev, !(prev.textContent || "").trim());
    cur.remove();
    setCaret(prev, prevLen);
    afterEdit();
  }

  function onPaste(e: React.ClipboardEvent<HTMLDivElement>) {
    e.preventDefault();
    const text = e.clipboardData.getData("text/plain");
    if (!text.trim()) return;
    const lines = text.split("\n").filter((l) => l.trim());
    if (lines.length > 3) {
      import("@/lib/utils/screenplay-parser").then(({ parseScreenplayText }) => {
        const parsed = parseScreenplayText(text);
        const ed = editorRef.current; const cur = currentBlockEl();
        if (!ed) return;
        const html = parsed.map((b) => renderBlockHTML(b, [])).join("");
        const frag = document.createRange().createContextualFragment(html);
        if (cur && cur.nextSibling) ed.insertBefore(frag, cur.nextSibling);
        else if (cur) ed.appendChild(frag);
        else ed.innerHTML += html;
        afterEdit();
      });
    } else {
      document.execCommand("insertText", false, text);
    }
  }

  function handleImport(imported: Block[]) {
    setBlocks(imported); blocksRef.current = imported;
    buildDOM(imported);
    scheduleSave(imported);
  }

  // AI Convert — prose → screenplay blocks via the Electron bridge.
  // Bring-your-own-key: the user configures a provider + key in Preferences.
  async function runConvert() {
    const text = aiText.trim();
    if (!text) return;
    setAiState("converting"); setAiError("");
    try {
      const bridge = (typeof window !== "undefined" ? (window as any).atheer : null);
      if (!bridge || !bridge.convertToScreenplay) {
        throw new Error(dir === "rtl" ? "محرك التحويل غير مفعّل بعد" : "AI engine not wired yet");
      }
      const ai = loadAISettings();
      if (!aiConfigured(ai)) {
        throw new Error(dir === "rtl"
          ? "أضف مفتاح API في التفضيلات لتفعيل الذكاء الاصطناعي"
          : "Add an AI provider + API key in Preferences to enable AI Convert.");
      }
      const out = await bridge.convertToScreenplay(text, lang, ai);
      const blocks: Block[] = (out || []).map((b: any) => ({ id: uid(), type: b.type, text: b.text }));
      if (blocks.length === 0) throw new Error(dir === "rtl" ? "لم يُنتَج أي محتوى" : "No content produced");
      handleImport(blocks);
      setAiText(""); setAiState("idle"); setMode("write");
    } catch (e: any) {
      setAiError(String((e && e.message) || e));
      setAiState("error");
    }
  }

  // ── Derived ────────────────────────────────────────────────────────────────
  const scenes = blocks.filter((b) => b.type === "scene_heading");

  // ─────────────────────────────────────────────────────────────────────────
  return (
    <div style={{ display: "flex", flexDirection: "column", height: "100%", background: "var(--c-0a0e17)" }}>

      {/* Top bar */}
      <div style={{ height: 40, background: "var(--c-0c111b)", borderBottom: "1px solid var(--c-182032)", display: "flex", alignItems: "center", padding: "0 16px", gap: 12, flexShrink: 0 }}>
        {/* Mode toggle — Write / AI Convert (opposite the Import/Export group) */}
        <div style={{ display: "flex", gap: 2, background: "var(--c-0a0e17)", border: "1px solid var(--c-1d2738)", borderRadius: 7, padding: 2 }}>
          {/* Web: AI Convert needs the desktop bridge, so only Write is offered for now. */}
          {(["write"] as const).map((m) => {
            const on = mode === m;
            const label = m === "write" ? (dir === "rtl" ? "كتابة" : "Write") : (dir === "rtl" ? "تحويل ذكي" : "AI Convert");
            return (
              <button key={m} onClick={() => setMode(m)}
                style={{ display: "flex", alignItems: "center", gap: 5, padding: "4px 11px", borderRadius: 5, border: "none",
                  cursor: "pointer", fontSize: 11, fontFamily: lang === "ar" ? "Tajawal, sans-serif" : "DM Mono, monospace",
                  background: on ? "var(--c-182236)" : "transparent", color: on ? "var(--c-e6ebf5)" : "var(--c-61708e)" }}>
                {m === "ai" && <Sparkles size={12} color={on ? "var(--c-6b93c9)" : "var(--c-3d4c66)"} />}
                {label}
              </button>
            );
          })}
        </div>
        <span style={{ flex: 1, fontSize: 10, color: "var(--c-2d3b57)", fontFamily: "DM Mono, monospace" }}>{mode === "write" ? t("tabCycleHint") : ""}</span>

        <div style={{ display: "flex", gap: 2 }}>
          {[{ l: "↩", a: onUndo, e: canUndo, ti: "Undo (Ctrl+Z)" }, { l: "↪", a: onRedo, e: canRedo, ti: "Redo (Ctrl+Y)" }].map(({ l, a, e, ti }) => (
            <button key={l} onClick={a} disabled={!e} title={ti}
              style={{ width: 26, height: 26, borderRadius: 4, border: "1px solid var(--c-233149)", background: "transparent", color: e ? "var(--c-6b93c9)" : "var(--c-2d3b57)", cursor: e ? "pointer" : "not-allowed", fontSize: 14 }}>{l}</button>
          ))}
        </div>

        <div style={{ display: "flex", alignItems: "center", gap: 6 }}>
          <button onClick={() => setZoom((z) => Math.max(50, z - 10))} style={{ width: 22, height: 22, borderRadius: 4, border: "1px solid var(--c-233149)", background: "transparent", color: "var(--c-7e8aa6)", cursor: "pointer", fontSize: 14 }}>−</button>
          <input type="range" min={50} max={200} step={5} value={zoom} onChange={(e) => setZoom(Number(e.target.value))} style={{ width: 64, accentColor: "var(--c-6b93c9)", cursor: "pointer" }} />
          <button onClick={() => setZoom((z) => Math.min(200, z + 10))} style={{ width: 22, height: 22, borderRadius: 4, border: "1px solid var(--c-233149)", background: "transparent", color: "var(--c-7e8aa6)", cursor: "pointer", fontSize: 14 }}>+</button>
          <span style={{ fontSize: 10, color: "var(--c-586b8a)", fontFamily: "DM Mono, monospace", minWidth: 30, textAlign: "right" }}>{zoom}%</span>
        </div>

        {canEdit && <ImportButton onImport={handleImport} />}
        <ExportButton blocks={blocks} title={projectTitle} projectId={projectId} />
        <PrintButton projectId={projectId} blocks={blocks} title={projectTitle} />
        {canEdit && <VersionsMenu projectId={projectId} blocks={blocks} onRestore={handleImport} />}
        <button onClick={() => setPanelOpen((v) => !v)} title="Toggle panel"
          style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 5, padding: "4px 8px", cursor: "pointer", color: panelOpen ? "var(--c-6b93c9)" : "var(--c-586b8a)" }}>
          <PanelRight size={13} />
        </button>
      </div>

      {/* Body */}
      <div style={{ flex: 1, display: "flex", overflow: "hidden" }}>

        {/* Page canvas */}
        <div style={{ flex: 1, overflowY: "auto", background: "var(--c-161d2e)", padding: "56px 32px", display: mode === "ai" ? "none" : "block" }}
          onScroll={() => { if (toolbar) setToolbar(null); if (tagPopover) setTagPopover(null); }}
          onDoubleClick={(e) => { if (e.target === e.currentTarget) setZoom(100); }}>
          <div style={{
            width: 794, margin: "0 auto", background: "var(--paper-bg)",
            paddingBlock: 95, paddingInlineStart: 144, paddingInlineEnd: 95,
            minHeight: 1123, boxShadow: "0 8px 56px rgba(0,0,0,0.6)", position: "relative",
            boxSizing: "border-box", transformOrigin: "top center", transform: `scale(${zoom / 100})`,
            marginBottom: zoom !== 100 ? `${(zoom / 100 - 1) * 1123}px` : 0,
            direction: dir,
          }}>
            <div style={{ position: "absolute", top: 32, [dir === "rtl" ? "left" : "right"]: 40, fontSize: 11, color: "var(--paper-ph)", fontFamily: "Courier New, monospace" } as React.CSSProperties}>1.</div>

            <div
              ref={editorRef}
              className="majarra-sp"
              contentEditable={canEdit}
              suppressContentEditableWarning
              onKeyDown={onKeyDown}
              onInput={afterEdit}
              onPaste={onPaste}
              onMouseUp={onEditorMouseUp}
              onKeyUp={onEditorKeyUp}
              onContextMenu={onContextMenu}
              onClick={onEditorClick}
              style={{ outline: "none", minHeight: 400 }}
            />
          </div>
        </div>

        {/* AI Convert panel — replaces the canvas when mode === "ai" */}
        {mode === "ai" && (
          <div style={{ flex: 1, overflowY: "auto", background: "var(--c-161d2e)", padding: "44px 32px", direction: dir }}>
            <div style={{ maxWidth: 760, margin: "0 auto", display: "flex", flexDirection: "column", gap: 16 }}>
              <div>
                <div style={{ display: "flex", alignItems: "center", gap: 8, fontSize: 15, color: "var(--c-e6ebf5)", fontFamily: lang === "ar" ? "Tajawal, sans-serif" : "DM Sans, sans-serif" }}>
                  <Sparkles size={16} color="var(--c-6b93c9)" />
                  {dir === "rtl" ? "تحويل قصة إلى سيناريو" : "Convert story to screenplay"}
                </div>
                <p style={{ fontSize: 12, color: "var(--c-61708e)", marginTop: 6, lineHeight: 1.6, fontFamily: lang === "ar" ? "Tajawal, sans-serif" : "DM Sans, sans-serif" }}>
                  {dir === "rtl"
                    ? "الصق قصة نثرية، وسيحوّلها أثير إلى مشاهد ووصف وحوار بتنسيق السيناريو. يتطلب مفتاح API في التفضيلات."
                    : "Paste a prose story. أثير turns it into scene headings, action, and dialogue. Requires an API key in Preferences."}
                </p>
              </div>

              <textarea value={aiText} onChange={(e) => setAiText(e.target.value)} dir={dir}
                placeholder={dir === "rtl" ? "الصق القصة هنا…" : "Paste your story here…"}
                style={{ width: "100%", minHeight: 300, resize: "vertical", background: "var(--paper-bg)", color: "var(--c-e6ebf5)",
                  border: "1px solid var(--c-233149)", borderRadius: 8, padding: "14px 16px", fontSize: 13, lineHeight: 1.7,
                  outline: "none", fontFamily: lang === "ar" ? "Tajawal, sans-serif" : "DM Sans, sans-serif" }} />

              <button onClick={runConvert} disabled={aiState === "converting" || !aiText.trim()}
                style={{ display: "flex", alignItems: "center", justifyContent: "center", gap: 9, width: "100%",
                  padding: "15px 20px", borderRadius: 9, border: "none", marginTop: 4,
                  cursor: aiState === "converting" || !aiText.trim() ? "not-allowed" : "pointer",
                  background: aiState === "converting" || !aiText.trim() ? "var(--c-1d2738)" : "var(--c-6b93c9)",
                  color: aiState === "converting" || !aiText.trim() ? "var(--c-3d4c66)" : "#08111f",
                  fontSize: 14, fontWeight: 700, letterSpacing: "0.01em",
                  boxShadow: aiState === "converting" || !aiText.trim() ? "none" : "0 4px 18px rgba(107,147,201,0.35)",
                  fontFamily: lang === "ar" ? "Tajawal, sans-serif" : "DM Sans, sans-serif" }}>
                {aiState === "converting" ? <Loader2 size={17} style={{ animation: "spin 1s linear infinite" }} /> : <Sparkles size={17} />}
                {aiState === "converting" ? (dir === "rtl" ? "جارٍ التحويل…" : "Converting…") : (dir === "rtl" ? "تحويل إلى سيناريو" : "Convert to screenplay")}
              </button>
              {aiState === "error" && (
                <span style={{ fontSize: 11, color: "var(--c-e86a6a)", fontFamily: "DM Mono, monospace", textAlign: "center" }}>{aiError}</span>
              )}
            </div>
            <style>{`@keyframes spin { from { transform: rotate(0); } to { transform: rotate(360deg); } }`}</style>
          </div>
        )}

        {/* Right panel */}
        {panelOpen && (
          <div style={{ width: 220, background: "var(--c-0c111b)", borderLeft: "1px solid var(--c-182032)", display: "flex", flexDirection: "column", flexShrink: 0, overflow: "hidden" }}>

            {/* FORMAT */}
            <div style={{ padding: "12px 14px 8px", borderBottom: "1px solid var(--c-182032)" }}>
              <div style={{ fontSize: 9, color: "var(--c-3d4c66)", textTransform: "uppercase", letterSpacing: ".14em", fontFamily: "DM Mono, monospace", marginBottom: 8 }}>{t("format")}</div>
              {FORMAT_LIST.map(({ type, shortcut }) => (
                <button key={type} onMouseDown={(e) => { e.preventDefault(); applyType(type); }}
                  style={{ display: "flex", alignItems: "center", gap: 8, width: "100%", padding: "5px 8px", borderRadius: 5, border: "none", cursor: "pointer", background: activeType === type ? "var(--c-182236)" : "transparent", marginBottom: 1 }}>
                  <span style={{ width: 14, height: 14, borderRadius: "50%", flexShrink: 0, border: `2px solid ${activeType === type ? "var(--c-6b93c9)" : "var(--c-2d3b57)"}`, background: activeType === type ? "var(--c-6b93c9)" : "transparent" }} />
                  <span style={{ fontSize: 11, color: activeType === type ? "var(--c-e6ebf5)" : "var(--c-61708e)", fontFamily: lang === "ar" ? "Tajawal, sans-serif" : "DM Sans, sans-serif", flex: 1, textAlign: dir === "rtl" ? "right" : "left" }}>
                    {t(type === "scene_heading" ? "sceneHeading" : type as any)}
                  </span>
                  <span style={{ fontSize: 9, color: "var(--c-2d3b57)", fontFamily: "DM Mono, monospace" }}>{shortcut}</span>
                </button>
              ))}
            </div>

            {/* COMMENTS */}
            <div style={{ flex: 1, overflow: "hidden", display: "flex", flexDirection: "column", borderBottom: "1px solid var(--c-182032)" }}>
              <div style={{ padding: "12px 14px 6px", display: "flex", justifyContent: "space-between", alignItems: "center" }}>
                <span style={{ fontSize: 9, color: "var(--c-3d4c66)", textTransform: "uppercase", letterSpacing: ".14em", fontFamily: "DM Mono, monospace" }}>
                  {dir === "rtl" ? "تعليقات" : "Comments"} {notes.length > 0 && <span style={{ color: "var(--c-6b93c9)" }}>{notes.length}</span>}
                </span>
              </div>
              <div style={{ flex: 1, overflowY: "auto", padding: "0 10px 10px" }}>
                {notes.length === 0 ? (
                  <p style={{ fontSize: 10, color: "var(--c-2d3b57)", fontFamily: "DM Mono, monospace", padding: "4px 4px", lineHeight: 1.5 }}>
                    {dir === "rtl" ? "حدد نصاً ثم اضغط تعليق" : "Select text in the script → click Comment"}
                  </p>
                ) : notes.map((n) => (
                  <div key={n.id} id={`note-card-${n.id}`}
                    onClick={() => focusNote(n)}
                    style={{ background: activeNote === n.id ? "var(--c-201d14)" : "var(--c-1a1a14)", border: `1px solid ${activeNote === n.id ? "color-mix(in srgb, var(--c-6b93c9) 40%, transparent)" : "var(--c-2a2a1c)"}`, borderRadius: 6, padding: "8px 9px", marginBottom: 8, cursor: "pointer" }}>
                    {n.quote && (
                      <div style={{ fontSize: 10, color: "var(--c-6b93c9)", fontFamily: "DM Mono, monospace", marginBottom: 5, borderLeft: "2px solid var(--c-6b93c9)", paddingLeft: 6, lineHeight: 1.4, maxHeight: 44, overflow: "hidden" }}>
                        “{n.quote.length > 60 ? n.quote.slice(0, 60) + "…" : n.quote}”
                      </div>
                    )}
                    <textarea
                      id={`note-body-${n.id}`}
                      value={n.body}
                      onChange={(e) => updateNoteBody(n.id, e.target.value)}
                      onBlur={() => flushNoteBody(n.id)}
                      onClick={(e) => e.stopPropagation()}
                      placeholder={t("notePlaceholder")}
                      style={{ width: "100%", background: "transparent", border: "none", outline: "none", resize: "none", fontSize: 11, color: "var(--c-c2cadd)", fontFamily: lang === "ar" ? "Tajawal, sans-serif" : "DM Mono, monospace", lineHeight: 1.5, minHeight: 36 }}
                      onInput={(e) => { const el = e.currentTarget; el.style.height = "auto"; el.style.height = el.scrollHeight + "px"; }}
                    />
                    <div style={{ display: "flex", justifyContent: "flex-end" }}>
                      <button onClick={(e) => { e.stopPropagation(); deleteNote(n.id); }} style={{ background: "transparent", border: "none", color: "var(--c-586b8a)", cursor: "pointer", padding: 2 }} title="Delete">
                        <Trash2 size={12} />
                      </button>
                    </div>
                  </div>
                ))}
              </div>
            </div>

            {/* NAVIGATOR */}
            <div style={{ flexShrink: 0, maxHeight: 200, display: "flex", flexDirection: "column" }}>
              <div style={{ padding: "10px 14px 6px", fontSize: 9, color: "var(--c-3d4c66)", textTransform: "uppercase", letterSpacing: ".14em", fontFamily: "DM Mono, monospace", display: "flex", justifyContent: "space-between" }}>
                <span>{t("navigator")}</span>
                <span style={{ color: "var(--c-6b93c9)" }}>{pageCount}p</span>
              </div>
              <div style={{ flex: 1, overflowY: "auto", padding: "0 8px 8px" }}>
                {scenes.length === 0 ? (
                  <p style={{ fontSize: 10, color: "var(--c-2d3b57)", fontFamily: "DM Mono, monospace", padding: "4px 6px" }}>{t("noScenes")}</p>
                ) : scenes.map((sc, i) => (
                  <button key={sc.id}
                    onMouseDown={(e) => { e.preventDefault(); const el = editorRef.current?.querySelector(`[data-bid="${sc.id}"]`) as HTMLElement | null; if (el) { el.scrollIntoView({ behavior: "smooth", block: "center" }); setCaret(el, 0); } }}
                    style={{ display: "flex", gap: 5, width: "100%", textAlign: dir === "rtl" ? "right" : "left", padding: "5px 8px", borderRadius: 5, border: "none", cursor: "pointer", background: "transparent", marginBottom: 1 }}>
                    <span style={{ fontSize: 9, color: "var(--c-6b93c9)", fontFamily: "DM Mono, monospace" }}>{i + 1}</span>
                    <span style={{ fontSize: 10, color: "var(--c-7e8aa6)", fontFamily: lang === "ar" ? "Tajawal, sans-serif" : "DM Mono, monospace", overflow: "hidden", textOverflow: "ellipsis", whiteSpace: "nowrap" }}>{sc.text || "—"}</span>
                  </button>
                ))}
              </div>
            </div>

          </div>
        )}
      </div>

      {/* Floating selection toolbar */}
      {toolbar && (
        <div style={{
          position: "fixed", left: toolbar.x, top: toolbar.y, transform: "translate(-50%, -100%)",
          background: "var(--c-141b2b)", border: "1px solid var(--c-364563)", borderRadius: 7,
          boxShadow: "0 6px 24px rgba(0,0,0,0.55)", padding: 4, zIndex: 100,
          display: "flex", flexDirection: "column", gap: 2, maxWidth: tagMenu ? 232 : undefined,
        }}>
          {!tagMenu ? (
            <div style={{ display: "flex", gap: 2 }}>
              <button
                onMouseDown={(e) => { e.preventDefault(); addComment(); }}
                style={{ display: "flex", alignItems: "center", gap: 6, background: "transparent", border: "none", color: "var(--c-e6ebf5)", cursor: "pointer", fontSize: 12, fontFamily: "DM Sans, sans-serif", padding: "6px 12px", borderRadius: 5 }}
                onMouseEnter={(e) => (e.currentTarget.style.background = "var(--c-233149)")}
                onMouseLeave={(e) => (e.currentTarget.style.background = "transparent")}>
                <MessageSquarePlus size={14} color="var(--c-6b93c9)" />
                {dir === "rtl" ? "تعليق" : "Comment"}
              </button>
              <div style={{ width: 1, background: "var(--c-233149)", margin: "4px 0" }} />
              <button
                onMouseDown={(e) => { e.preventDefault(); setTagMenu(true); }}
                style={{ display: "flex", alignItems: "center", gap: 6, background: "transparent", border: "none", color: "var(--c-e6ebf5)", cursor: "pointer", fontSize: 12, fontFamily: "DM Sans, sans-serif", padding: "6px 12px", borderRadius: 5 }}
                onMouseEnter={(e) => (e.currentTarget.style.background = "var(--c-233149)")}
                onMouseLeave={(e) => (e.currentTarget.style.background = "transparent")}>
                <TagIcon size={14} color="var(--c-6aaa6a)" />
                {dir === "rtl" ? "وسم" : "Tag"}
              </button>
            </div>
          ) : (
            <>
              <button onMouseDown={(e) => { e.preventDefault(); setTagMenu(false); }}
                style={{ display: "flex", alignItems: "center", gap: 5, background: "transparent", border: "none", color: "var(--c-7e8aa6)", cursor: "pointer", fontSize: 10, fontFamily: "DM Mono, monospace", padding: "4px 6px", borderRadius: 5 }}>
                <ChevronLeft size={12} /> {dir === "rtl" ? "رجوع" : "back"}
              </button>
              <div style={{ display: "flex", flexWrap: "wrap", gap: 3, padding: "0 4px 4px" }}>
                {CATEGORIES.map((c) => (
                  <button key={c.key}
                    onMouseDown={(e) => { e.preventDefault(); addTag(c.key); }}
                    title={c.label}
                    style={{ display: "flex", alignItems: "center", gap: 5, background: rgba(c.color, 0.14), border: `1px solid ${rgba(c.color, 0.4)}`, color: c.color, cursor: "pointer", fontSize: 11, fontFamily: "DM Mono, monospace", padding: "4px 8px", borderRadius: 5 }}>
                    <span style={{ width: 8, height: 8, borderRadius: "50%", background: c.color }} />
                    {dir === "rtl" ? c.labelAr : c.label}
                  </button>
                ))}
              </div>
            </>
          )}
        </div>
      )}

      {/* Tag popover — remove a tag straight from the script */}
      {tagPopover && (
        <div style={{
          position: "fixed", left: tagPopover.x, top: tagPopover.y + 6, transform: "translateX(-50%)",
          background: "var(--c-141b2b)", border: "1px solid var(--c-364563)", borderRadius: 7,
          boxShadow: "0 6px 24px rgba(0,0,0,0.55)", padding: "6px 8px", zIndex: 100,
          display: "flex", alignItems: "center", gap: 8, whiteSpace: "nowrap",
        }}>
          <span style={{ width: 8, height: 8, borderRadius: "50%", background: catColor(tagPopover.tag.category), flexShrink: 0 }} />
          <span style={{ fontSize: 11, color: "var(--c-aab4cc)", fontFamily: "DM Mono, monospace", maxWidth: 160, overflow: "hidden", textOverflow: "ellipsis" }}>
            {tagPopover.tag.name}
          </span>
          <button onClick={() => removeTag(tagPopover.tag.id)}
            style={{ display: "flex", alignItems: "center", gap: 4, background: "var(--c-2a1a1a)", border: "1px solid var(--c-5e2a1a)", color: "var(--c-e86a6a)", cursor: "pointer", fontSize: 10, fontFamily: "DM Mono, monospace", padding: "3px 8px", borderRadius: 5 }}>
            <Trash2 size={11} /> {dir === "rtl" ? "إزالة" : "Remove"}
          </button>
        </div>
      )}
    </div>
  );
}
