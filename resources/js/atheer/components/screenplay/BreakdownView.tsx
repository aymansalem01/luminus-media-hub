"use client";

import { useEffect, useMemo, useState } from "react";
import { createClient } from "@/lib/supabase/client";
import { CATEGORIES, catColor, rgba, CAT_MAP } from "@/lib/breakdown";
import { Trash2, Layers, FileText, Plus, X, Download, Wand2 } from "lucide-react";
import { exportBreakdown } from "@/lib/utils/breakdown-export";
import { parseScenes } from "@/lib/scenes";
import type { Block } from "./ScreenplayEditor";

type SceneRef = { id: string; text: string; index: number };
type ElementRow = { id: string; category: string; name: string; custom_label?: string | null };
type TagRow = { id: string; element_id: string; scene_id: string | null; quote: string };

// Strip cue extensions like (V.O.), (O.S.), (CONT'D)
function cleanCue(text: string): string {
  return text.replace(/\s*\([^)]*\)\s*$/, "").replace(/\s+/g, " ").trim();
}

export default function BreakdownView({ projectId, scenes, blocks = [], title = "breakdown" }: { projectId: string; scenes: SceneRef[]; blocks?: Block[]; title?: string }) {
  const supabase = createClient();
  const [view, setView] = useState<"scene" | "element">("scene");
  const [elements, setElements] = useState<ElementRow[]>([]);
  const [tags, setTags] = useState<TagRow[]>([]);
  const [loading, setLoading] = useState(true);
  const [addOpen, setAddOpen] = useState(false);
  const [form, setForm] = useState({ category: "props", name: "", sceneId: "", customLabel: "" });
  const [saving, setSaving] = useState(false);
  const [gening, setGening] = useState(false);

  async function load() {
    const [{ data: els }, { data: tg }] = await Promise.all([
      supabase.from("majarra_elements").select("*").eq("project_id", projectId),
      supabase.from("majarra_element_tags").select("id,element_id,scene_id,quote").eq("project_id", projectId),
    ]);
    setElements((els as ElementRow[]) ?? []);
    setTags((tg as TagRow[]) ?? []);
    setLoading(false);
  }
  useEffect(() => { load(); }, [projectId]);

  const elMap = useMemo(() => Object.fromEntries(elements.map((e) => [e.id, e])), [elements]);
  const sceneNum = useMemo(() => {
    const m: Record<string, number> = {};
    scenes.forEach((s) => { m[s.id] = s.index + 1; });
    return m;
  }, [scenes]);

  async function deleteElement(id: string) {
    await supabase.from("majarra_elements").delete().eq("id", id);
    setElements((e) => e.filter((x) => x.id !== id));
    setTags((t) => t.filter((x) => x.element_id !== id));
  }
  async function deleteTag(id: string) {
    await supabase.from("majarra_element_tags").delete().eq("id", id);
    setTags((t) => t.filter((x) => x.id !== id));
  }

  // Manually add an element (AD additions not written in the script)
  async function addElement() {
    const name = form.name.trim();
    if (!name) return;
    setSaving(true);
    let elementId: string | null = null;
    const { data: existing } = await supabase
      .from("majarra_elements").select("id")
      .eq("project_id", projectId).eq("category", form.category).ilike("name", name).limit(1);
    if (existing && existing.length > 0) {
      elementId = existing[0].id;
    } else {
      const { data: created } = await supabase
        .from("majarra_elements")
        .insert({
          project_id: projectId, category: form.category, name,
          custom_label: form.category === "custom" ? (form.customLabel.trim() || null) : null,
        })
        .select("id").single();
      elementId = created?.id ?? null;
    }
    if (elementId && form.sceneId) {
      // manual tag — no script anchor (block_id / offsets stay null)
      await supabase.from("majarra_element_tags")
        .insert({ project_id: projectId, element_id: elementId, scene_id: form.sceneId, quote: name });
    }
    setSaving(false);
    setForm({ category: form.category, name: "", sceneId: form.sceneId, customLabel: form.customLabel });
    setAddOpen(false);
    load();
  }

  // ── Auto-generate cast + locations from the script structure (no AI) ──
  async function generateFromScript() {
    if (!blocks.length || gening) return;
    setGening(true);
    try {
      // One anchor per (element, scene): the cue block (cast) or heading block (location)
      type Anchor = { cat: string; display: string; nameKey: string; sceneId: string; blockId: string; blockText: string };
      const anchors = new Map<string, Anchor>(); // key = cat::nameKey::sceneId
      const put = (a: Anchor) => { const k = `${a.cat}::${a.nameKey}::${a.sceneId}`; if (!anchors.has(k)) anchors.set(k, a); };

      // Characters → tag the first cue of each character within each scene
      let cur: string | null = null;
      for (const b of blocks) {
        if (b.type === "scene_heading" && b.text.trim()) cur = b.id;
        else if (b.type === "character" && b.text.trim() && cur) {
          const display = cleanCue(b.text);
          if (display) put({ cat: "cast", display, nameKey: display.toLowerCase(), sceneId: cur, blockId: b.id, blockText: b.text });
        }
      }
      // Locations → tag the scene heading block
      const blockText: Record<string, string> = Object.fromEntries(blocks.map((b) => [b.id, b.text]));
      for (const s of parseScenes(blocks as any)) {
        const loc = s.location?.trim();
        if (loc) put({ cat: "location", display: loc, nameKey: loc.toLowerCase(), sceneId: s.id, blockId: s.id, blockText: blockText[s.id] ?? loc });
      }

      // find-or-create elements (case-insensitive within category)
      const elKey = (cat: string, nameKey: string) => cat + "::" + nameKey;
      const elByKey = new Map(elements.map((e) => [elKey(e.category, e.name.toLowerCase()), e.id]));
      const list = Array.from(anchors.values());
      const seen = new Set<string>();
      const toCreate: any[] = [];
      for (const a of list) {
        const ek = elKey(a.cat, a.nameKey);
        if (!elByKey.has(ek) && !seen.has(ek)) { seen.add(ek); toCreate.push({ project_id: projectId, category: a.cat, name: a.display }); }
      }
      if (toCreate.length) {
        const { data: created } = await supabase
          .from("majarra_elements").insert(toCreate).select("id,category,name");
        (created ?? []).forEach((e: any) => elByKey.set(elKey(e.category, e.name.toLowerCase()), e.id));
      }

      // insert tags (anchored) that don't already exist for (element, scene)
      const have = new Set(tags.map((t) => t.element_id + "::" + (t.scene_id ?? "")));
      const newTags: any[] = [];
      for (const a of list) {
        const elId = elByKey.get(elKey(a.cat, a.nameKey));
        if (!elId) continue;
        const tk = elId + "::" + a.sceneId;
        if (have.has(tk)) continue;
        have.add(tk);
        const off = a.blockText.indexOf(a.display);
        newTags.push({
          project_id: projectId, element_id: elId, scene_id: a.sceneId,
          block_id: a.blockId, quote: a.display,
          start_offset: off >= 0 ? off : null,
          end_offset: off >= 0 ? off + a.display.length : null,
        });
      }
      if (newTags.length) await supabase.from("majarra_element_tags").insert(newTags);
      await load();
    } finally {
      setGening(false);
    }
  }

  // add directly to a specific scene (prefills the form)
  function openAddForScene(sceneId: string) {
    setForm((f) => ({ ...f, sceneId, name: "" }));
    setAddOpen(true);
  }

  // ── By element: category → elements → scene numbers ──
  const byCategory = useMemo(() => {
    const map: Record<string, { el: ElementRow; scenes: number[] }[]> = {};
    elements.forEach((el) => {
      const sceneNums = Array.from(new Set(
        tags.filter((t) => t.element_id === el.id && t.scene_id)
          .map((t) => sceneNum[t.scene_id!]).filter((n): n is number => n != null)
      )).sort((a, b) => a - b);
      (map[el.category] ??= []).push({ el, scenes: sceneNums });
    });
    return map;
  }, [elements, tags, sceneNum]);

  // ── By scene: scene → tags (with category) ──
  const tagsByScene = useMemo(() => {
    const map: Record<string, { tag: TagRow; el: ElementRow }[]> = {};
    tags.forEach((t) => {
      if (!t.scene_id) return;
      const el = elMap[t.element_id];
      if (!el) return;
      (map[t.scene_id] ??= []).push({ tag: t, el });
    });
    return map;
  }, [tags, elMap]);

  const totalTags = tags.length;

  // custom elements grouped by their custom_label
  const customGroups = useMemo(() => {
    const items = byCategory["custom"] ?? [];
    const map: Record<string, { el: ElementRow; scenes: number[] }[]> = {};
    items.forEach((it) => {
      const label = it.el.custom_label?.trim() || "Other";
      (map[label] ??= []).push(it);
    });
    return Object.entries(map).map(([label, items]) => ({ label, items }));
  }, [byCategory]);

  function GroupBlock({ label, color, items }: { label: string; color: string; items: { el: ElementRow; scenes: number[] }[] }) {
    return (
      <div>
        <div style={{ display: "flex", alignItems: "center", gap: 8, marginBottom: 8 }}>
          <span style={{ width: 10, height: 10, borderRadius: 3, background: color }} />
          <span style={{ fontSize: 11, fontFamily: "DM Mono, monospace", color, textTransform: "uppercase", letterSpacing: ".1em" }}>{label}</span>
          <span style={{ fontSize: 10, color: "var(--c-3d4c66)", fontFamily: "DM Mono, monospace" }}>{items.length}</span>
          <div style={{ flex: 1, height: 1, background: "var(--c-182032)" }} />
        </div>
        <div style={{ background: "var(--c-0f1521)", border: "1px solid var(--c-1d2740)", borderRadius: 8, overflow: "hidden" }}>
          {[...items].sort((a, b) => a.el.name.localeCompare(b.el.name)).map(({ el, scenes: sc }) => (
            <div key={el.id} style={{ display: "flex", alignItems: "center", gap: 10, padding: "9px 14px", borderBottom: "1px solid var(--c-141b2b)" }}>
              <span style={{ flex: 1, fontSize: 12, color: "var(--c-e6ebf5)", fontFamily: "DM Sans, sans-serif" }}>{el.name}</span>
              <span style={{ fontSize: 10, color: "var(--c-61708e)", fontFamily: "DM Mono, monospace" }}>{sc.length > 0 ? `Sc. ${sc.join(", ")}` : "unscheduled"}</span>
              <span style={{ fontSize: 10, color: "var(--c-3d4c66)", fontFamily: "DM Mono, monospace", minWidth: 54, textAlign: "right" }}>{sc.length} scene{sc.length !== 1 ? "s" : ""}</span>
              <button onClick={() => deleteElement(el.id)} title="Delete element" style={{ background: "transparent", border: "none", color: "var(--c-3d4c66)", cursor: "pointer", display: "flex" }}>
                <Trash2 size={12} />
              </button>
            </div>
          ))}
        </div>
      </div>
    );
  }

  return (
    <div style={{ display: "flex", flexDirection: "column", height: "100%", overflow: "hidden" }}>
      {/* Toolbar */}
      <div style={{ height: 40, background: "var(--c-0e131f)", borderBottom: "1px solid var(--c-182032)", display: "flex", alignItems: "center", padding: "0 16px", gap: 8, flexShrink: 0 }}>
        <div style={{ display: "flex", gap: 3 }}>
          {([["scene", FileText, "By Scene"], ["element", Layers, "By Element"]] as const).map(([v, Icon, label]) => (
            <button key={v} onClick={() => setView(v)}
              style={{ display: "flex", alignItems: "center", gap: 5, padding: "5px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", color: view === v ? "var(--c-aab4cc)" : "var(--c-586b8a)", cursor: "pointer", borderRadius: 5, border: `1px solid ${view === v ? "var(--c-233149)" : "transparent"}`, background: view === v ? "var(--c-182032)" : "transparent" }}>
              <Icon size={12} /> {label}
            </button>
          ))}
        </div>
        <span style={{ marginLeft: "auto", fontSize: 10, color: "var(--c-3d4c66)", fontFamily: "DM Mono, monospace" }}>
          {elements.length} elements · {totalTags} tags
        </span>
        <button onClick={generateFromScript} disabled={gening || !blocks.length}
          title="Auto-tag all characters and locations from the script"
          style={{ display: "flex", alignItems: "center", gap: 5, background: "transparent", border: "1px solid var(--c-3d4a3d)", borderRadius: 5, padding: "5px 10px", fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-6aaa6a)", cursor: blocks.length ? "pointer" : "not-allowed", opacity: blocks.length ? 1 : 0.4 }}>
          <Wand2 size={12} /> {gening ? "Generating…" : "Generate from script"}
        </button>
        <button onClick={() => exportBreakdown(title, elements, tags as any, scenes)}
          disabled={elements.length === 0}
          style={{ display: "flex", alignItems: "center", gap: 5, background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 5, padding: "5px 10px", fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)", cursor: elements.length ? "pointer" : "not-allowed", opacity: elements.length ? 1 : 0.4 }}>
          <Download size={12} /> Export
        </button>
        <button onClick={() => { setForm({ category: "props", name: "", sceneId: "", customLabel: "" }); setAddOpen((v) => !v); }}
          style={{ display: "flex", alignItems: "center", gap: 5, background: "var(--c-6b93c9)", border: "none", borderRadius: 5, padding: "5px 10px", fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-0a0e17)", fontWeight: 500, cursor: "pointer" }}>
          <Plus size={12} /> Add element
        </button>
      </div>

      {addOpen && (
        <div style={{ background: "var(--c-0f1521)", borderBottom: "1px solid var(--c-1d2740)", padding: "12px 16px", display: "flex", alignItems: "flex-end", gap: 10, flexWrap: "wrap" }}>
          <div>
            <div style={{ fontSize: 9, color: "var(--c-586b8a)", textTransform: "uppercase", letterSpacing: ".1em", fontFamily: "DM Mono, monospace", marginBottom: 4 }}>Category</div>
            <select value={form.category} onChange={(e) => setForm((f) => ({ ...f, category: e.target.value }))}
              style={{ background: "var(--c-0a0e17)", border: "1px solid var(--c-233149)", borderRadius: 5, padding: "7px 10px", fontSize: 12, color: "var(--c-e6ebf5)", fontFamily: "DM Mono, monospace" }}>
              {CATEGORIES.map((c) => <option key={c.key} value={c.key}>{c.label}</option>)}
            </select>
          </div>
          {form.category === "custom" && (
            <div>
              <div style={{ fontSize: 9, color: "var(--c-586b8a)", textTransform: "uppercase", letterSpacing: ".1em", fontFamily: "DM Mono, monospace", marginBottom: 4 }}>Custom type</div>
              <input value={form.customLabel} onChange={(e) => setForm((f) => ({ ...f, customLabel: e.target.value }))}
                placeholder="e.g. Equipment"
                style={{ width: 150, background: "var(--c-0a0e17)", border: "1px solid var(--c-233149)", borderRadius: 5, padding: "7px 10px", fontSize: 12, color: "var(--c-e6ebf5)", outline: "none" }} />
            </div>
          )}
          <div style={{ flex: 1, minWidth: 160 }}>
            <div style={{ fontSize: 9, color: "var(--c-586b8a)", textTransform: "uppercase", letterSpacing: ".1em", fontFamily: "DM Mono, monospace", marginBottom: 4 }}>Name</div>
            <input value={form.name} autoFocus onChange={(e) => setForm((f) => ({ ...f, name: e.target.value }))}
              onKeyDown={(e) => { if (e.key === "Enter") addElement(); }}
              placeholder="e.g. Vintage car"
              style={{ width: "100%", background: "var(--c-0a0e17)", border: "1px solid var(--c-233149)", borderRadius: 5, padding: "7px 10px", fontSize: 12, color: "var(--c-e6ebf5)", outline: "none" }} />
          </div>
          <div>
            <div style={{ fontSize: 9, color: "var(--c-586b8a)", textTransform: "uppercase", letterSpacing: ".1em", fontFamily: "DM Mono, monospace", marginBottom: 4 }}>Scene (optional)</div>
            <select value={form.sceneId} onChange={(e) => setForm((f) => ({ ...f, sceneId: e.target.value }))}
              style={{ background: "var(--c-0a0e17)", border: "1px solid var(--c-233149)", borderRadius: 5, padding: "7px 10px", fontSize: 12, color: "var(--c-e6ebf5)", fontFamily: "DM Mono, monospace", maxWidth: 220 }}>
              <option value="">— no scene —</option>
              {scenes.map((s) => <option key={s.id} value={s.id}>Sc. {s.index + 1} · {s.text.slice(0, 28)}</option>)}
            </select>
          </div>
          <button onClick={addElement} disabled={saving || !form.name.trim()}
            style={{ background: "var(--c-6b93c9)", border: "none", borderRadius: 5, padding: "8px 14px", fontSize: 12, fontWeight: 500, color: "var(--c-0a0e17)", cursor: "pointer", fontFamily: "DM Mono, monospace", opacity: !form.name.trim() ? 0.4 : 1 }}>
            {saving ? "…" : "Add"}
          </button>
          <button onClick={() => setAddOpen(false)}
            style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 5, padding: "8px", color: "var(--c-61708e)", cursor: "pointer", display: "flex" }}>
            <X size={14} />
          </button>
        </div>
      )}

      <div style={{ flex: 1, overflowY: "auto", background: "var(--c-121824)", padding: 20 }}>
        {loading ? (
          <p style={{ color: "var(--c-586b8a)", fontFamily: "DM Mono, monospace", fontSize: 12 }}>Loading…</p>
        ) : totalTags === 0 ? (
          <div style={{ textAlign: "center", marginTop: 80 }}>
            <p style={{ color: "var(--c-586b8a)", fontFamily: "DM Mono, monospace", fontSize: 13, lineHeight: 1.6 }}>
              No breakdown elements yet.<br />
              In the Script tab, select text → <b style={{ color: "var(--c-6aaa6a)" }}>Tag</b> → pick a category.
            </p>
          </div>
        ) : view === "scene" ? (
          /* ── BY SCENE ── */
          <div style={{ display: "flex", flexDirection: "column", gap: 12, maxWidth: 900 }}>
            {scenes.filter((s) => (tagsByScene[s.id] ?? []).length > 0).map((s) => (
              <div key={s.id} style={{ background: "var(--c-0f1521)", border: "1px solid var(--c-1d2740)", borderRadius: 8, padding: "12px 14px" }}>
                <div style={{ display: "flex", alignItems: "center", gap: 8, marginBottom: 10 }}>
                  <span style={{ fontSize: 10, fontFamily: "DM Mono, monospace", color: "var(--c-0a0e17)", background: "var(--c-6b93c9)", padding: "1px 6px", borderRadius: 3, fontWeight: 500 }}>{s.index + 1}</span>
                  <span style={{ flex: 1, fontSize: 12, color: "var(--c-e6ebf5)", fontFamily: "Courier New, monospace", textTransform: "uppercase", letterSpacing: ".02em" }}>{s.text}</span>
                  <button onClick={() => openAddForScene(s.id)} title="Add element to this scene"
                    style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 4, padding: "2px 6px", color: "var(--c-61708e)", cursor: "pointer", display: "flex", alignItems: "center", gap: 3, fontSize: 9, fontFamily: "DM Mono, monospace" }}>
                    <Plus size={11} /> add
                  </button>
                </div>
                <div style={{ display: "flex", flexWrap: "wrap", gap: 6 }}>
                  {(tagsByScene[s.id] ?? []).map(({ tag, el }) => (
                    <span key={tag.id} className="bd-chip"
                      style={{ display: "inline-flex", alignItems: "center", gap: 6, fontSize: 11, fontFamily: "DM Mono, monospace", padding: "3px 8px", borderRadius: 5, background: rgba(catColor(el.category), 0.14), border: `1px solid ${rgba(catColor(el.category), 0.4)}`, color: catColor(el.category) }}>
                      <span style={{ width: 7, height: 7, borderRadius: "50%", background: catColor(el.category) }} />
                      {el.name}
                      <button onClick={() => deleteTag(tag.id)} title="Remove tag"
                        style={{ background: "transparent", border: "none", color: "inherit", opacity: 0.5, cursor: "pointer", padding: 0, display: "flex" }}>
                        <Trash2 size={11} />
                      </button>
                    </span>
                  ))}
                </div>
              </div>
            ))}
          </div>
        ) : (
          /* ── BY ELEMENT ── */
          <div style={{ display: "flex", flexDirection: "column", gap: 20, maxWidth: 720 }}>
            {CATEGORIES.filter((c) => c.key !== "custom" && (byCategory[c.key] ?? []).length > 0).map((c) => (
              <GroupBlock key={c.key} label={c.label} color={c.color} items={byCategory[c.key]} />
            ))}
            {customGroups.map((g) => (
              <GroupBlock key={`custom-${g.label}`} label={g.label} color="var(--c-7e8aa6)" items={g.items} />
            ))}
          </div>
        )}
      </div>
    </div>
  );
}
