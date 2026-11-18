"use client";

import { useEffect, useMemo, useRef, useState } from "react";
import { useParams, useRouter } from "next/navigation";
import { createClient } from "@/lib/supabase/client";
import { Drama, Plus, X, Mail, Phone, Trash2, Printer, Upload, Film } from "lucide-react";
import { useI18n } from "@/lib/i18n/context";

type GalleryItem = { url: string; label: string };
type Character = {
  id: string; name: string; cast_member_id: string | null;
  image_url: string | null; description: string | null; casting_status: string | null;
  gallery?: GalleryItem[] | null;
};
type CastMember = { id: string; name: string; name_ar?: string | null; role: string | null; email: string | null; phone: string | null };
type Tag = { element_id: string; scene_id: string | null };
type SceneRef = { id: string; num: number; heading: string };

const STATUS = [
  { key: "uncast",    labelKey: "caUncast",    color: "var(--c-7e8aa6)", bg: "var(--c-1d2740)" },
  { key: "offer",     labelKey: "caOffer",     color: "var(--c-6b93c9)", bg: "var(--c-1a2236)" },
  { key: "confirmed", labelKey: "cConfirmed",  color: "var(--c-6aaa6a)", bg: "var(--c-1a2a1a)" },
] as const;
const stat = (k: string | null) => STATUS.find((s) => s.key === k) ?? STATUS[0];

function cueName(text: string) {
  return text.replace(/\(.*?\)/g, "").trim();
}

export default function CharactersPage() {
  const { projectId } = useParams<{ projectId: string }>();
  const router = useRouter();
  const supabase = createClient();
  const { t } = useI18n();

  const [characters, setCharacters] = useState<Character[]>([]);
  const [cast, setCast] = useState<CastMember[]>([]);
  const [tags, setTags] = useState<Tag[]>([]);
  const [scenes, setScenes] = useState<SceneRef[]>([]);
  const [loading, setLoading] = useState(true);
  const [addOpen, setAddOpen] = useState(false);
  const [newName, setNewName] = useState("");
  const [openId, setOpenId] = useState<string | null>(null);
  const fileRef = useRef<HTMLInputElement>(null);
  const galleryRef = useRef<HTMLInputElement>(null);
  const didAuto = useRef(false);

  async function load() {
    const [{ data: els }, { data: crew }, { data: tg }, { data: sp }] = await Promise.all([
      supabase.from("majarra_elements").select("id,name,cast_member_id,image_url,description,casting_status,gallery").eq("project_id", projectId).eq("category", "cast"),
      supabase.from("majarra_crew").select("id,name,name_ar,role,email,phone").eq("project_id", projectId).eq("department", "Cast"),
      supabase.from("majarra_element_tags").select("element_id,scene_id").eq("project_id", projectId),
      supabase.from("majarra_screenplay").select("blocks").eq("project_id", projectId).single(),
    ]);

    let chars = (els as Character[]) ?? [];

    // derive scenes from screenplay blocks
    const blocks: any[] = Array.isArray(sp?.blocks) ? sp!.blocks : [];
    const sc: SceneRef[] = [];
    let n = 0;
    blocks.forEach((b) => { if (b.type === "scene_heading" && b.text?.trim()) { n++; sc.push({ id: b.id, num: n, heading: b.text }); } });
    setScenes(sc);

    // auto-create characters from script character cues (once)
    if (!didAuto.current) {
      didAuto.current = true;
      const existing = new Set(chars.map((c) => c.name.trim().toLowerCase()));
      const cueNames = Array.from(new Set(
        blocks.filter((b) => b.type === "character" && b.text?.trim()).map((b) => cueName(b.text)).filter(Boolean)
      ));
      const missing = cueNames.filter((nm) => !existing.has(nm.toLowerCase()));
      if (missing.length) {
        const { data: created } = await supabase.from("majarra_elements")
          .insert(missing.map((nm) => ({ project_id: projectId, category: "cast", name: nm })))
          .select("id,name,cast_member_id,image_url,description,casting_status");
        if (created) chars = [...chars, ...(created as Character[])];
      }
    }

    setCharacters(chars);
    setCast((crew as CastMember[]) ?? []);
    setTags((tg as Tag[]) ?? []);
    setLoading(false);
  }
  useEffect(() => { load(); }, [projectId]);

  const castMap = useMemo(() => Object.fromEntries(cast.map((c) => [c.id, c])), [cast]);
  const sceneMap = useMemo(() => Object.fromEntries(scenes.map((s) => [s.id, s])), [scenes]);

  const scenesFor = (charId: string): SceneRef[] => {
    const ids = Array.from(new Set(tags.filter((t) => t.element_id === charId && t.scene_id).map((t) => t.scene_id!)));
    return ids.map((id) => sceneMap[id]).filter(Boolean).sort((a, b) => a.num - b.num);
  };

  function patch(id: string, fields: Partial<Character>) {
    setCharacters((cs) => cs.map((c) => c.id === id ? { ...c, ...fields } : c));
    supabase.from("majarra_elements").update(fields).eq("id", id).then(({ error }) => {
      if (error) { console.error("[character save failed]", error.message, error); alert("Save failed: " + error.message); }
    });
  }

  async function addCastAndAssign(characterId: string, prefill: string) {
    const name = window.prompt(t("caActorPrompt"), prefill)?.trim();
    if (!name) return;
    const { data, error } = await supabase.from("majarra_crew")
      .insert({ project_id: projectId, name, department: "Cast" })
      .select("id,name,name_ar,role,email,phone").single();
    if (error || !data) { alert("Could not add actor: " + (error?.message ?? "unknown error")); return; }
    setCast((c) => [...c, data as CastMember]);
    patch(characterId, { cast_member_id: (data as CastMember).id, casting_status: "offer" });
  }

  function updateActor(id: string, fields: Partial<CastMember>) {
    setCast((cs) => cs.map((c) => c.id === id ? { ...c, ...fields } : c));
    supabase.from("majarra_crew").update(fields).eq("id", id).then(() => {});
  }

  async function addCharacter() {
    const name = newName.trim();
    if (!name) return;
    const { data } = await supabase.from("majarra_elements")
      .insert({ project_id: projectId, category: "cast", name })
      .select("id,name,cast_member_id,image_url,description,casting_status").single();
    if (data) setCharacters((cs) => [...cs, data as Character]);
    setNewName(""); setAddOpen(false);
  }

  async function removeCharacter(id: string) {
    if (!window.confirm("Delete this character? This also removes its script tags.")) return;
    await supabase.from("majarra_elements").delete().eq("id", id);
    setCharacters((cs) => cs.filter((c) => c.id !== id));
    if (openId === id) setOpenId(null);
  }

  // Offline build: images live inside the .atheer file as downscaled data URLs
  // (no cloud storage) — same approach as storyboard frames.
  function fileToDataUrl(file: File, maxW: number): Promise<string> {
    return new Promise((resolve, reject) => {
      const img = new Image();
      img.onload = () => {
        const scale = Math.min(1, maxW / img.width);
        const c = document.createElement("canvas");
        c.width = Math.round(img.width * scale);
        c.height = Math.round(img.height * scale);
        c.getContext("2d")!.drawImage(img, 0, 0, c.width, c.height);
        URL.revokeObjectURL(img.src);
        resolve(c.toDataURL("image/jpeg", 0.85));
      };
      img.onerror = reject;
      img.src = URL.createObjectURL(file);
    });
  }

  async function onPickImage(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    if (!file || !openId) return;
    try { patch(openId, { image_url: await fileToDataUrl(file, 700) }); }
    catch { alert("Could not read the image."); }
    if (fileRef.current) fileRef.current.value = "";
  }

  async function onPickGallery(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    if (!file || !openId) return;
    const label = window.prompt(t("caLookPrompt"), "Look")?.trim() || "Look";
    try {
      const url = await fileToDataUrl(file, 700);
      const current = (characters.find((c) => c.id === openId)?.gallery) ?? [];
      patch(openId, { gallery: [...current, { url, label }] });
    } catch { alert("Could not read the image."); }
    if (galleryRef.current) galleryRef.current.value = "";
  }

  function removeGalleryImage(charId: string, idx: number) {
    const current = (characters.find((c) => c.id === charId)?.gallery) ?? [];
    patch(charId, { gallery: current.filter((_, i) => i !== idx) });
  }

  function buildProfileHTML(c: Character) {
    const actor = c.cast_member_id ? castMap[c.cast_member_id] : null;
    const scs = scenesFor(c.id);
    const esc = (s: string) => s.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
    return `
      <div class="hdr">
        ${c.image_url ? `<img class="ph" src="${c.image_url}">` : `<div class="ph-ph">🎭</div>`}
        <div>
          <h1>${esc(c.name)}</h1>
          ${actor ? `<div class="role">played by <b>${esc(actor.name)}</b></div>` : `<div class="role">Not yet cast</div>`}
          <div class="meta">
            <span class="badge">${t(stat(c.casting_status).labelKey)}</span><br/>
            ${actor?.email ? `✉ ${esc(actor.email)}<br/>` : ""}
            ${actor?.phone ? `☎ ${esc(actor.phone)}<br/>` : ""}
            ${scs.length} ${t("caScenesWord")}
          </div>
        </div>
      </div>
      ${c.description ? `<div class="sec-h">${t("caBio")}</div><div class="bio">${esc(c.description)}</div>` : ""}
      ${c.gallery && c.gallery.length ? `<div class="sec-h">${t("caLooks")}</div><div class="looks">${c.gallery.map((g) => `<figure><img src="${g.url}"><figcaption>${esc(g.label)}</figcaption></figure>`).join("")}</div>` : ""}
      ${scs.length ? `<div class="sec-h">${t("caScenesN")}</div><div class="scenes">${scs.map((s) => `${s.num}. ${esc(s.heading)}`).join("<br/>")}</div>` : ""}`;
  }

  function openPrint(titleText: string, inner: string) {
    const STYLES = `<style>
      @page{size:A4;margin:0.8in;} *{box-sizing:border-box;} body{font-family:"Helvetica Neue",Arial,sans-serif;color:#131a28;margin:0;}
      .profile{padding-bottom:8px;}
      .profile-page{page-break-after:always;}
      .profile-page:last-child{page-break-after:auto;}
      .hdr{display:flex;gap:20px;border-bottom:2px solid #6b93c9;padding-bottom:16px;margin-bottom:16px;}
      .ph{width:1.8in;height:2.2in;object-fit:cover;border:1px solid #ccc;border-radius:4px;background:#eee;}
      .ph-ph{width:1.8in;height:2.2in;border:1px solid #ccc;border-radius:4px;background:#ecf0f8;display:flex;align-items:center;justify-content:center;color:#bbb;font-size:40px;}
      h1{font-size:22pt;margin:0 0 4px;text-transform:uppercase;letter-spacing:.04em;}
      .role{font-size:11pt;color:#888;}
      .meta{margin-top:10px;font-size:10pt;line-height:1.7;}
      .sec-h{font-size:9pt;text-transform:uppercase;letter-spacing:.12em;color:#3a5d8c;margin:18px 0 6px;}
      .bio{font-size:11pt;line-height:1.6;white-space:pre-wrap;}
      .scenes{font-size:10pt;line-height:1.7;}
      .badge{display:inline-block;padding:2px 10px;border-radius:10px;font-size:9pt;border:1px solid #6b93c9;color:#3a5d8c;}
      .looks{display:flex;flex-wrap:wrap;gap:12px;}
      .looks figure{margin:0;width:1.7in;}
      .looks img{width:1.7in;height:1.7in;object-fit:cover;border:1px solid #ccc;border-radius:4px;}
      .looks figcaption{font-size:8pt;color:#888;text-align:center;margin-top:3px;}
    </style>`;
    const html = `<!doctype html><html><head><meta charset="utf-8"><title>${titleText.replace(/</g, "&lt;")}</title>${STYLES}</head><body>${inner}<script>window.onload=function(){window.focus();window.print();}</script></body></html>`;
    const w = window.open("", "_blank", "width=800,height=1000");
    if (!w) { alert("Allow pop-ups to print."); return; }
    w.document.open(); w.document.write(html); w.document.close();
  }

  function printProfile(c: Character) {
    openPrint(c.name, `<div class="profile">${buildProfileHTML(c)}</div>`);
  }

  function printAll() {
    if (characters.length === 0) return;
    const inner = [...characters].sort((a, b) => a.name.localeCompare(b.name))
      .map((c) => `<section class="profile-page">${buildProfileHTML(c)}</section>`).join("");
    openPrint("Cast — All Characters", inner);
  }

  const openChar = characters.find((c) => c.id === openId) || null;
  const openActor = openChar?.cast_member_id ? castMap[openChar.cast_member_id] : null;
  const confirmed = characters.filter((c) => c.casting_status === "confirmed").length;

  return (
    <div style={{ display: "flex", flexDirection: "column", height: "100%", background: "var(--c-0a0e17)" }}>
      <input ref={fileRef} type="file" accept="image/*" hidden onChange={onPickImage} />
      <input ref={galleryRef} type="file" accept="image/*" hidden onChange={onPickGallery} />

      {/* Topbar */}
      <div style={{ height: 48, background: "var(--c-0e131f)", borderBottom: "1px solid var(--c-182032)", display: "flex", alignItems: "center", padding: "0 16px", gap: 10, flexShrink: 0 }}>
        <Drama size={16} color="var(--c-e86a6a)" />
        <div style={{ fontFamily: "Anton, sans-serif", fontSize: 17, letterSpacing: ".06em", color: "var(--c-e6ebf5)", flex: 1 }}>{t("caTitle")}</div>
        <button onClick={printAll} disabled={characters.length === 0}
          style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "6px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", color: "var(--c-7e8aa6)", cursor: characters.length ? "pointer" : "not-allowed", opacity: characters.length ? 1 : 0.4, display: "flex", alignItems: "center", gap: 5 }}>
          <Printer size={12} /> {t("caPrintAll")}
        </button>
        <button onClick={() => setAddOpen(true)}
          style={{ background: "var(--c-6b93c9)", color: "var(--c-0a0e17)", border: "none", borderRadius: 6, padding: "6px 14px", fontSize: 11, fontFamily: "DM Mono, monospace", fontWeight: 500, cursor: "pointer", display: "flex", alignItems: "center", gap: 5 }}>
          <Plus size={13} /> {t("caAddCharacter")}
        </button>
      </div>

      <div style={{ flex: 1, overflowY: "auto", padding: 20 }}>
        {loading ? (
          <p style={{ color: "var(--c-586b8a)", fontFamily: "DM Mono, monospace", fontSize: 12 }}>{t("cLoading")}</p>
        ) : characters.length === 0 ? (
          <div style={{ textAlign: "center", marginTop: 80 }}>
            <p style={{ color: "var(--c-586b8a)", fontFamily: "DM Mono, monospace", fontSize: 13, lineHeight: 1.7 }}>
              {t("caEmpty")}
            </p>
          </div>
        ) : (
          <div style={{ display: "grid", gridTemplateColumns: "repeat(auto-fill, minmax(190px, 1fr))", gap: 14, maxWidth: 1100, margin: "0 auto" }}>
            {characters.sort((a, b) => a.name.localeCompare(b.name)).map((c) => {
              const actor = c.cast_member_id ? castMap[c.cast_member_id] : null;
              const s = stat(c.casting_status);
              const scCount = scenesFor(c.id).length;
              return (
                <div key={c.id} onClick={() => setOpenId(c.id)}
                  style={{ background: "var(--c-0f1521)", border: "1px solid var(--c-1d2740)", borderRadius: 10, overflow: "hidden", cursor: "pointer", transition: "border-color .15s" }}
                  onMouseEnter={(e) => (e.currentTarget.style.borderColor = "var(--c-364563)")}
                  onMouseLeave={(e) => (e.currentTarget.style.borderColor = "var(--c-1d2740)")}>
                  <div style={{ aspectRatio: "3/3.4", background: "var(--c-141b2b)", display: "flex", alignItems: "center", justifyContent: "center", position: "relative" }}>
                    {c.image_url
                      ? <img src={c.image_url} alt={c.name} style={{ width: "100%", height: "100%", objectFit: "cover" }} />
                      : <span style={{ fontSize: 30, color: "var(--c-364563)", fontWeight: 700, fontFamily: "Anton, sans-serif" }}>{c.name.slice(0, 2).toUpperCase()}</span>}
                    <span style={{ position: "absolute", top: 8, right: 8, fontSize: 9, fontFamily: "DM Mono, monospace", padding: "2px 7px", borderRadius: 10, background: s.bg, color: s.color, border: `1px solid ${s.color}44` }}>{t(s.labelKey)}</span>
                  </div>
                  <div style={{ padding: "10px 12px" }}>
                    <div style={{ fontSize: 13, color: "var(--c-e6ebf5)", fontWeight: 600, whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }}>{c.name}</div>
                    <div style={{ fontSize: 11, color: actor ? "var(--c-6b93c9)" : "var(--c-586b8a)", fontFamily: "DM Mono, monospace", marginTop: 3, whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }}>
                      {actor ? actor.name : t("caUncastDash")}
                    </div>
                    <div style={{ fontSize: 10, color: "var(--c-3d4c66)", fontFamily: "DM Mono, monospace", marginTop: 4, display: "flex", alignItems: "center", gap: 4 }}>
                      <Film size={10} /> {scCount} {t("caScenesWord")}
                    </div>
                  </div>
                </div>
              );
            })}
          </div>
        )}
      </div>

      {/* Status bar */}
      <div style={{ height: 32, background: "var(--c-121824)", borderTop: "1px solid var(--c-293550)", display: "flex", alignItems: "center", padding: "0 16px", flexShrink: 0 }}>
        {[`${characters.length} ${t("caCharacters")}`, `${confirmed} ${t("caCastCount")}`, `${characters.filter((c) => !c.cast_member_id).length} ${t("caUncastCount")}`].map((l, i) => (
          <div key={i} style={{ fontSize: 11, color: "var(--c-7e8aa6)", fontFamily: "DM Mono, monospace", padding: "0 12px", borderRight: "1px solid var(--c-233149)", height: "100%", display: "flex", alignItems: "center", whiteSpace: "nowrap" }}>{l}</div>
        ))}
      </div>

      {/* ── Profile modal ── */}
      {openChar && (
        <div onClick={() => setOpenId(null)}
          style={{ position: "fixed", inset: 0, background: "rgba(0,0,0,0.7)", display: "flex", alignItems: "center", justifyContent: "center", zIndex: 50, padding: 24 }}>
          <div onClick={(e) => e.stopPropagation()}
            style={{ background: "var(--c-0e131f)", border: "1px solid var(--c-233149)", borderRadius: 12, width: 720, maxWidth: "100%", maxHeight: "90vh", overflow: "hidden", display: "flex", flexDirection: "column" }}>
            {/* header */}
            <div style={{ display: "flex", alignItems: "center", padding: "14px 18px", borderBottom: "1px solid var(--c-182032)", gap: 10 }}>
              <Drama size={16} color="var(--c-e86a6a)" />
              <span style={{ fontFamily: "Anton, sans-serif", fontSize: 18, letterSpacing: ".06em", color: "var(--c-e6ebf5)" }}>{openChar.name}</span>
              {openActor && <span style={{ fontSize: 12, color: "var(--c-6b93c9)", fontFamily: "DM Mono, monospace" }}>· {openActor.name}</span>}
              <span style={{ flex: 1 }} />
              <button onClick={() => printProfile(openChar)} title="Print profile"
                style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 5, padding: "5px 10px", color: "var(--c-7e8aa6)", cursor: "pointer", display: "flex", alignItems: "center", gap: 5, fontSize: 11, fontFamily: "DM Mono, monospace" }}>
                <Printer size={12} /> Print
              </button>
              <button onClick={() => removeCharacter(openChar.id)} title="Delete character"
                style={{ background: "transparent", border: "1px solid var(--c-5e2a1a)", borderRadius: 5, padding: "5px 9px", color: "var(--c-e86a6a)", cursor: "pointer", display: "flex" }}>
                <Trash2 size={13} />
              </button>
              <button onClick={() => setOpenId(null)} style={{ background: "transparent", border: "none", color: "var(--c-586b8a)", cursor: "pointer" }}><X size={18} /></button>
            </div>

            <div style={{ display: "flex", gap: 18, padding: 18, overflowY: "auto" }}>
              {/* headshot */}
              <div style={{ flexShrink: 0 }}>
                <div onClick={() => fileRef.current?.click()}
                  style={{ width: 170, height: 210, borderRadius: 8, background: "var(--c-141b2b)", border: "1px solid var(--c-233149)", overflow: "hidden", cursor: "pointer", display: "flex", alignItems: "center", justifyContent: "center", position: "relative" }}>
                  {openChar.image_url
                    ? <img src={openChar.image_url} alt={openChar.name} style={{ width: "100%", height: "100%", objectFit: "cover" }} />
                    : <span style={{ fontSize: 36, color: "var(--c-364563)", fontWeight: 700, fontFamily: "Anton, sans-serif" }}>{openChar.name.slice(0, 2).toUpperCase()}</span>}
                  <div style={{ position: "absolute", bottom: 0, left: 0, right: 0, background: "rgba(0,0,0,0.6)", color: "var(--c-aab4cc)", fontSize: 10, fontFamily: "DM Mono, monospace", padding: "5px 0", textAlign: "center", display: "flex", alignItems: "center", justifyContent: "center", gap: 5 }}>
                    <Upload size={11} /> {openChar.image_url ? t("caChangeHeadshot") : t("caHeadshot")}
                  </div>
                </div>

                {/* Looks gallery */}
                <div style={{ marginTop: 10, width: 170 }}>
                  <div style={{ fontSize: 9, color: "var(--c-586b8a)", textTransform: "uppercase", letterSpacing: ".12em", fontFamily: "DM Mono, monospace", marginBottom: 6, display: "flex", justifyContent: "space-between", alignItems: "center" }}>
                    <span>{t("caLooks")}</span>
                    <button onClick={() => galleryRef.current?.click()} title="Add a look"
                      style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 4, color: "var(--c-7e8aa6)", cursor: "pointer", display: "flex", alignItems: "center", gap: 3, fontSize: 9, fontFamily: "DM Mono, monospace", padding: "2px 6px" }}>
                      <Plus size={10} /> {t("cAdd")}
                    </button>
                  </div>
                  <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: 6 }}>
                    {(openChar.gallery ?? []).map((g, i) => (
                      <div key={i} style={{ position: "relative", borderRadius: 5, overflow: "hidden", border: "1px solid var(--c-233149)", background: "var(--c-141b2b)" }}>
                        <img src={g.url} alt={g.label} style={{ width: "100%", height: 70, objectFit: "cover", display: "block" }} />
                        <div style={{ position: "absolute", bottom: 0, left: 0, right: 0, background: "rgba(0,0,0,0.65)", color: "var(--c-c2cadd)", fontSize: 8, fontFamily: "DM Mono, monospace", padding: "2px 4px", whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }}>{g.label}</div>
                        <button onClick={() => removeGalleryImage(openChar.id, i)}
                          style={{ position: "absolute", top: 2, right: 2, width: 16, height: 16, borderRadius: "50%", background: "rgba(0,0,0,0.6)", border: "none", color: "var(--c-e86a6a)", cursor: "pointer", display: "flex", alignItems: "center", justifyContent: "center", padding: 0 }}>
                          <X size={10} />
                        </button>
                      </div>
                    ))}
                    {(openChar.gallery ?? []).length === 0 && (
                      <div onClick={() => galleryRef.current?.click()}
                        style={{ gridColumn: "1 / -1", border: "1px dashed var(--c-233149)", borderRadius: 5, padding: "12px 4px", textAlign: "center", color: "var(--c-364563)", cursor: "pointer", fontSize: 9, fontFamily: "DM Mono, monospace" }}>
                        {t("caPosePh")}
                      </div>
                    )}
                  </div>
                </div>
              </div>

              {/* details */}
              <div style={{ flex: 1, minWidth: 0, display: "flex", flexDirection: "column", gap: 14 }}>
                {/* casting status */}
                <div>
                  <div style={{ fontSize: 9, color: "var(--c-586b8a)", textTransform: "uppercase", letterSpacing: ".12em", fontFamily: "DM Mono, monospace", marginBottom: 6 }}>{t("caCastingStatus")}</div>
                  <div style={{ display: "flex", gap: 6 }}>
                    {STATUS.map((s) => (
                      <button key={s.key} onClick={() => patch(openChar.id, { casting_status: s.key })}
                        style={{ fontSize: 11, fontFamily: "DM Mono, monospace", padding: "5px 12px", borderRadius: 6, cursor: "pointer", background: openChar.casting_status === s.key ? s.bg : "transparent", color: openChar.casting_status === s.key ? s.color : "var(--c-61708e)", border: `1px solid ${openChar.casting_status === s.key ? s.color + "55" : "var(--c-233149)"}` }}>
                        {t(s.labelKey)}
                      </button>
                    ))}
                  </div>
                </div>

                {/* actor */}
                <div>
                  <div style={{ fontSize: 9, color: "var(--c-586b8a)", textTransform: "uppercase", letterSpacing: ".12em", fontFamily: "DM Mono, monospace", marginBottom: 6 }}>{t("caPlayedBy")}</div>
                  <select value={openChar.cast_member_id ?? ""}
                    onChange={(e) => { const v = e.target.value; if (v === "__new__") addCastAndAssign(openChar.id, openChar.name); else patch(openChar.id, { cast_member_id: v || null }); }}
                    style={{ width: "100%", background: "var(--c-0a0e17)", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "8px 10px", fontSize: 12, color: openActor ? "var(--c-6b93c9)" : "var(--c-7e8aa6)", fontFamily: "DM Mono, monospace", cursor: "pointer" }}>
                    <option value="">{t("caUnassigned")}</option>
                    {cast.map((c) => <option key={c.id} value={c.id}>{c.name}</option>)}
                    <option value="__new__">{t("caNewActor")}</option>
                  </select>
                  {openActor && (
                    <div style={{ display: "flex", gap: 8, marginTop: 8 }}>
                      <div style={{ flex: 1, display: "flex", alignItems: "center", gap: 6, background: "var(--c-0a0e17)", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "6px 9px" }}>
                        <Mail size={12} color="var(--c-586b8a)" />
                        <input defaultValue={openActor.email ?? ""} key={`em-${openActor.id}`}
                          onBlur={(e) => updateActor(openActor.id, { email: e.target.value || null })}
                          placeholder="email" type="email"
                          style={{ flex: 1, background: "transparent", border: "none", outline: "none", fontSize: 11, color: "var(--c-aab4cc)", fontFamily: "DM Mono, monospace" }} />
                      </div>
                      <div style={{ flex: 1, display: "flex", alignItems: "center", gap: 6, background: "var(--c-0a0e17)", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "6px 9px" }}>
                        <Phone size={12} color="var(--c-586b8a)" />
                        <input defaultValue={openActor.phone ?? ""} key={`ph-${openActor.id}`}
                          onBlur={(e) => updateActor(openActor.id, { phone: e.target.value || null })}
                          placeholder="phone"
                          style={{ flex: 1, background: "transparent", border: "none", outline: "none", fontSize: 11, color: "var(--c-aab4cc)", fontFamily: "DM Mono, monospace" }} />
                      </div>
                    </div>
                  )}
                </div>

                {/* bio */}
                <div>
                  <div style={{ fontSize: 9, color: "var(--c-586b8a)", textTransform: "uppercase", letterSpacing: ".12em", fontFamily: "DM Mono, monospace", marginBottom: 6 }}>{t("caBio")}</div>
                  <textarea defaultValue={openChar.description ?? ""}
                    onBlur={(e) => patch(openChar.id, { description: e.target.value })}
                    placeholder={t("caBioPh")}
                    style={{ width: "100%", minHeight: 110, background: "var(--c-0a0e17)", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "10px 12px", fontSize: 12, color: "var(--c-c2cadd)", fontFamily: "DM Sans, sans-serif", lineHeight: 1.6, resize: "vertical", outline: "none" }} />
                </div>

                {/* scenes */}
                <div>
                  <div style={{ fontSize: 9, color: "var(--c-586b8a)", textTransform: "uppercase", letterSpacing: ".12em", fontFamily: "DM Mono, monospace", marginBottom: 6 }}>{t("caScenesN")} ({scenesFor(openChar.id).length})</div>
                  <div style={{ display: "flex", flexWrap: "wrap", gap: 5 }}>
                    {scenesFor(openChar.id).map((s) => (
                      <span key={s.id} title={s.heading} style={{ fontSize: 10, fontFamily: "DM Mono, monospace", background: "var(--c-182032)", color: "var(--c-7e8aa6)", border: "1px solid var(--c-233149)", borderRadius: 4, padding: "3px 7px" }}>{s.num}</span>
                    ))}
                    {scenesFor(openChar.id).length === 0 && <span style={{ fontSize: 11, color: "var(--c-3d4c66)", fontFamily: "DM Mono, monospace" }}>{t("caNotTagged")}</span>}
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      )}

      {/* Add modal */}
      {addOpen && (
        <div style={{ position: "fixed", inset: 0, background: "rgba(0,0,0,0.7)", display: "flex", alignItems: "center", justifyContent: "center", zIndex: 50 }}>
          <div style={{ background: "var(--c-0e131f)", border: "1px solid var(--c-233149)", borderRadius: 12, width: 380, padding: 24 }}>
            <div style={{ display: "flex", justifyContent: "space-between", marginBottom: 18 }}>
              <span style={{ fontFamily: "Anton, sans-serif", fontSize: 20, letterSpacing: ".08em", color: "var(--c-e6ebf5)" }}>{t("caAddTitle")}</span>
              <button onClick={() => setAddOpen(false)} style={{ background: "transparent", border: "none", color: "var(--c-586b8a)", cursor: "pointer" }}><X size={18} /></button>
            </div>
            <input value={newName} autoFocus onChange={(e) => setNewName(e.target.value)}
              onKeyDown={(e) => { if (e.key === "Enter") addCharacter(); }}
              placeholder={t("caCharacterName")}
              style={{ width: "100%", background: "var(--c-0a0e17)", border: "1px solid var(--c-233149)", borderRadius: 4, padding: "8px 12px", fontSize: 13, color: "var(--c-e6ebf5)", outline: "none", marginBottom: 16 }} />
            <div style={{ display: "flex", justifyContent: "flex-end", gap: 10 }}>
              <button onClick={() => setAddOpen(false)} style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 6, padding: "7px 14px", fontSize: 12, color: "var(--c-61708e)", cursor: "pointer", fontFamily: "DM Mono, monospace" }}>{t("cCancel")}</button>
              <button onClick={addCharacter} style={{ background: "var(--c-6b93c9)", color: "var(--c-0a0e17)", border: "none", borderRadius: 6, padding: "7px 16px", fontSize: 12, fontWeight: 500, cursor: "pointer", fontFamily: "DM Mono, monospace" }}>{t("cAdd")}</button>
            </div>
          </div>
        </div>
      )}
    </div>
  );
}
