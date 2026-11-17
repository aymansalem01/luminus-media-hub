"use client";

import { useState, useRef, useEffect } from "react";
import { Printer, ChevronDown, FileText, StickyNote } from "lucide-react";
import { createClient } from "@/lib/supabase/client";
import { printScreenplay, type TitlePage, type PrintNote } from "@/lib/utils/screenplay-print";
import { useI18n } from "@/lib/i18n/context";
import type { Block } from "./ScreenplayEditor";

type Props = { projectId: string; blocks: Block[]; title: string };

export default function PrintButton({ projectId, blocks, title }: Props) {
  const supabase = createClient();
  const { lang } = useI18n();
  const [open, setOpen] = useState(false);
  const [loading, setLoading] = useState(false);
  const ref = useRef<HTMLDivElement>(null);

  useEffect(() => {
    function onDoc(e: MouseEvent) { if (ref.current && !ref.current.contains(e.target as Node)) setOpen(false); }
    document.addEventListener("mousedown", onDoc);
    return () => document.removeEventListener("mousedown", onDoc);
  }, []);

  async function getTitlePage(): Promise<TitlePage> {
    const { data } = await supabase
      .from("majarra_projects").select("title_page, title").eq("id", projectId).single();
    const tp: TitlePage = (data?.title_page as TitlePage) || {};
    if (!tp.screenplay_title && data?.title) tp.screenplay_title = data.title;
    return tp;
  }

  async function run(withNotes: boolean) {
    setOpen(false);
    setLoading(true);
    try {
      const tp = await getTitlePage();
      let notes: PrintNote[] = [];
      if (withNotes) {
        const { data } = await supabase
          .from("majarra_screenplay_notes")
          .select("quote, body, block_id, start_offset, end_offset")
          .eq("project_id", projectId)
          .order("created_at", { ascending: true });
        notes = (data as PrintNote[]) ?? [];
      }
      printScreenplay(blocks, title, tp, { withNotes, notes, lang });
    } finally {
      setLoading(false);
    }
  }

  return (
    <div ref={ref} style={{ position: "relative" }}>
      <button onClick={() => setOpen((v) => !v)} disabled={loading}
        style={{ display: "flex", alignItems: "center", gap: 5, padding: "4px 10px", borderRadius: 5, cursor: "pointer", background: "transparent", border: "1px solid var(--c-233149)", color: "var(--c-7e8aa6)", fontSize: 10, fontFamily: "DM Mono, monospace" }}>
        <Printer size={12} />
        {loading ? "…" : "Print"}
        <ChevronDown size={10} />
      </button>

      {open && (
        <div style={{ position: "absolute", top: "calc(100% + 4px)", right: 0, background: "var(--c-0e131f)", border: "1px solid var(--c-233149)", borderRadius: 6, overflow: "hidden", zIndex: 100, minWidth: 184, boxShadow: "0 8px 24px rgba(0,0,0,0.4)" }}>
          <button onClick={() => run(false)}
            style={{ display: "flex", alignItems: "center", gap: 8, width: "100%", textAlign: "left", padding: "9px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", background: "transparent", border: "none", cursor: "pointer", color: "var(--c-aab4cc)" }}
            onMouseEnter={(e) => (e.currentTarget.style.background = "var(--c-182236)")}
            onMouseLeave={(e) => (e.currentTarget.style.background = "transparent")}>
            <FileText size={13} color="var(--c-7e8aa6)" /> Clean script
          </button>
          <button onClick={() => run(true)}
            style={{ display: "flex", alignItems: "center", gap: 8, width: "100%", textAlign: "left", padding: "9px 12px", fontSize: 11, fontFamily: "DM Mono, monospace", background: "transparent", border: "none", borderTop: "1px solid var(--c-182032)", cursor: "pointer", color: "var(--c-aab4cc)" }}
            onMouseEnter={(e) => (e.currentTarget.style.background = "var(--c-182236)")}
            onMouseLeave={(e) => (e.currentTarget.style.background = "transparent")}>
            <StickyNote size={13} color="var(--c-6b93c9)" /> Director&rsquo;s copy
            <span style={{ fontSize: 8, color: "var(--c-586b8a)", marginLeft: "auto" }}>+ notes</span>
          </button>
        </div>
      )}
    </div>
  );
}
