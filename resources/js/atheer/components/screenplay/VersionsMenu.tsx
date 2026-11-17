"use client";

import { useEffect, useRef, useState } from "react";
import { createClient } from "@/lib/supabase/client";
import { History, Lock, Plus, RotateCcw, Check } from "lucide-react";
import type { Block } from "./ScreenplayEditor";

type Version = {
  id: string;
  label: string;
  blocks: Block[];
  is_lock: boolean;
  color: string;
  created_at: string;
};

type Props = {
  projectId: string;
  blocks: Block[];
  onRestore: (blocks: Block[]) => void;
};

function when(iso: string) {
  const d = new Date(iso);
  return d.toLocaleDateString("en-US", { month: "short", day: "numeric" }) +
    " · " + d.toLocaleTimeString("en-US", { hour: "2-digit", minute: "2-digit" });
}

export default function VersionsMenu({ projectId, blocks, onRestore }: Props) {
  const supabase = createClient();
  const [open, setOpen] = useState(false);
  const [versions, setVersions] = useState<Version[]>([]);
  const [locked, setLocked] = useState(false);
  const [label, setLabel] = useState("");
  const [busy, setBusy] = useState(false);
  const [confirmLock, setConfirmLock] = useState(false);
  const ref = useRef<HTMLDivElement>(null);

  async function load() {
    const [{ data: vs }, { data: sp }] = await Promise.all([
      supabase.from("majarra_script_versions").select("*").eq("project_id", projectId).order("created_at", { ascending: false }),
      supabase.from("majarra_screenplay").select("locked").eq("project_id", projectId).single(),
    ]);
    setVersions((vs as unknown as Version[]) ?? []);
    setLocked(!!sp?.locked);
  }
  useEffect(() => { load(); }, [projectId]);

  useEffect(() => {
    function onDoc(e: MouseEvent) {
      if (ref.current && !ref.current.contains(e.target as Node)) { setOpen(false); setConfirmLock(false); }
    }
    if (open) document.addEventListener("mousedown", onDoc);
    return () => document.removeEventListener("mousedown", onDoc);
  }, [open]);

  async function saveVersion(asLock = false) {
    setBusy(true);
    const finalLabel = asLock ? "Shooting Script" : (label.trim() || `Draft — ${when(new Date().toISOString())}`);
    await supabase.from("majarra_script_versions").insert({
      project_id: projectId, label: finalLabel, blocks, is_lock: asLock,
      color: asLock ? "white" : "white",
    });
    if (asLock) {
      await supabase.from("majarra_screenplay").update({ locked: true, locked_at: new Date().toISOString() }).eq("project_id", projectId);
      setLocked(true);
    }
    setLabel(""); setConfirmLock(false); setBusy(false);
    load();
  }

  async function restore(v: Version) {
    if (!Array.isArray(v.blocks) || v.blocks.length === 0) return;
    onRestore(v.blocks);
    setOpen(false);
  }

  return (
    <div ref={ref} style={{ position: "relative" }}>
      <button onClick={() => setOpen((v) => !v)} title="Versions"
        style={{
          display: "flex", alignItems: "center", gap: 5, background: locked ? "var(--c-141d2e)" : "transparent",
          border: `1px solid ${locked ? "color-mix(in srgb, var(--c-6b93c9) 33%, transparent)" : "var(--c-233149)"}`, borderRadius: 5, padding: "4px 9px",
          cursor: "pointer", color: locked ? "var(--c-6b93c9)" : "var(--c-7e8aa6)", fontSize: 10, fontFamily: "DM Mono, monospace",
        }}>
        {locked ? <Lock size={12} /> : <History size={12} />}
        {locked ? "Shooting Script" : "Versions"}
        {!locked && versions.length > 0 && <span style={{ color: "var(--c-6b93c9)" }}>{versions.length}</span>}
      </button>

      {open && (
        <div style={{
          position: "absolute", top: "calc(100% + 6px)", right: 0, width: 280,
          background: "transparent", backgroundColor: "var(--c-111722)", border: "1px solid var(--c-233149)", borderRadius: 8,
          boxShadow: "0 10px 40px rgba(0,0,0,0.6)", zIndex: 200, overflow: "hidden",
        }}>
          {/* Save row */}
          <div style={{ padding: 12, borderBottom: "1px solid var(--c-182032)" }}>
            <div style={{ fontSize: 9, color: "var(--c-3d4c66)", textTransform: "uppercase", letterSpacing: ".14em", fontFamily: "DM Mono, monospace", marginBottom: 8 }}>Save a version</div>
            <div style={{ display: "flex", gap: 6 }}>
              <input value={label} onChange={(e) => setLabel(e.target.value)} placeholder="Draft 2…"
                onKeyDown={(e) => { if (e.key === "Enter") saveVersion(false); }}
                style={{ flex: 1, background: "var(--c-0a0e17)", border: "1px solid var(--c-233149)", borderRadius: 5, padding: "6px 9px", fontSize: 11, color: "var(--c-e6ebf5)", outline: "none", fontFamily: "DM Mono, monospace" }} />
              <button onClick={() => saveVersion(false)} disabled={busy}
                style={{ background: "var(--c-6b93c9)", color: "var(--c-0a0e17)", border: "none", borderRadius: 5, padding: "6px 10px", cursor: "pointer", display: "flex", alignItems: "center", gap: 4, fontSize: 11, fontFamily: "DM Mono, monospace", fontWeight: 500 }}>
                <Plus size={12} /> Save
              </button>
            </div>
          </div>

          {/* Lock row */}
          {!locked ? (
            <div style={{ padding: 12, borderBottom: "1px solid var(--c-182032)" }}>
              {!confirmLock ? (
                <button onClick={() => setConfirmLock(true)}
                  style={{ width: "100%", display: "flex", alignItems: "center", justifyContent: "center", gap: 6, background: "var(--c-141d2e)", border: "1px solid color-mix(in srgb, var(--c-6b93c9) 33%, transparent)", borderRadius: 6, padding: "8px", cursor: "pointer", color: "var(--c-6b93c9)", fontSize: 11, fontFamily: "DM Mono, monospace" }}>
                  <Lock size={12} /> Lock as Shooting Script
                </button>
              ) : (
                <div>
                  <p style={{ fontSize: 10, color: "var(--c-7e8aa6)", lineHeight: 1.5, marginBottom: 8, fontFamily: "DM Sans, sans-serif" }}>
                    Locking snapshots the current script as the <b style={{ color: "var(--c-6b93c9)" }}>Shooting Script</b>. Scene numbering is frozen for scheduling. You can keep editing as revisions.
                  </p>
                  <div style={{ display: "flex", gap: 6 }}>
                    <button onClick={() => setConfirmLock(false)} style={{ flex: 1, background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 5, padding: "6px", cursor: "pointer", color: "var(--c-7e8aa6)", fontSize: 11, fontFamily: "DM Mono, monospace" }}>Cancel</button>
                    <button onClick={() => saveVersion(true)} disabled={busy} style={{ flex: 1, background: "var(--c-6b93c9)", color: "var(--c-0a0e17)", border: "none", borderRadius: 5, padding: "6px", cursor: "pointer", fontSize: 11, fontWeight: 500, fontFamily: "DM Mono, monospace", display: "flex", alignItems: "center", justifyContent: "center", gap: 4 }}><Lock size={11} /> Confirm Lock</button>
                  </div>
                </div>
              )}
            </div>
          ) : (
            <div style={{ padding: "10px 12px", borderBottom: "1px solid var(--c-182032)", display: "flex", alignItems: "center", gap: 7, background: "var(--c-1a160e)" }}>
              <Lock size={13} color="var(--c-6b93c9)" />
              <span style={{ fontSize: 11, color: "var(--c-6b93c9)", fontFamily: "DM Mono, monospace" }}>Locked — Shooting Script</span>
            </div>
          )}

          {/* Version list */}
          <div style={{ maxHeight: 260, overflowY: "auto" }}>
            <div style={{ padding: "10px 12px 6px", fontSize: 9, color: "var(--c-3d4c66)", textTransform: "uppercase", letterSpacing: ".14em", fontFamily: "DM Mono, monospace" }}>History</div>
            {versions.length === 0 ? (
              <p style={{ fontSize: 10, color: "var(--c-2d3b57)", fontFamily: "DM Mono, monospace", padding: "4px 12px 12px" }}>No versions saved yet.</p>
            ) : versions.map((v) => (
              <div key={v.id} className="ver-row"
                style={{ display: "flex", alignItems: "center", gap: 8, padding: "8px 12px", borderTop: "1px solid var(--c-121824)" }}>
                <span style={{ width: 8, height: 8, borderRadius: "50%", flexShrink: 0, background: v.is_lock ? "var(--c-6b93c9)" : "var(--c-364563)" }} />
                <div style={{ flex: 1, minWidth: 0 }}>
                  <div style={{ fontSize: 11, color: v.is_lock ? "var(--c-6b93c9)" : "var(--c-aab4cc)", fontFamily: "DM Sans, sans-serif", display: "flex", alignItems: "center", gap: 5, whiteSpace: "nowrap", overflow: "hidden", textOverflow: "ellipsis" }}>
                    {v.is_lock && <Lock size={10} />}{v.label}
                  </div>
                  <div style={{ fontSize: 9, color: "var(--c-586b8a)", fontFamily: "DM Mono, monospace" }}>{when(v.created_at)}</div>
                </div>
                <button onClick={() => restore(v)} title="Restore this version"
                  style={{ background: "transparent", border: "1px solid var(--c-233149)", borderRadius: 4, padding: "3px 7px", cursor: "pointer", color: "var(--c-7e8aa6)", display: "flex", alignItems: "center", gap: 3, fontSize: 9, fontFamily: "DM Mono, monospace" }}>
                  <RotateCcw size={10} /> Restore
                </button>
              </div>
            ))}
          </div>
        </div>
      )}
    </div>
  );
}
