"use client";

import { useState, useRef, useEffect } from "react";
import { Download, ChevronDown, Loader2 } from "lucide-react";
import { exportAsPDF, exportAsTXT, exportAsDOCX, exportAsFDX } from "@/lib/utils/screenplay-export";
import { createClient } from "@/lib/supabase/client";
import type { TitlePage } from "@/lib/utils/screenplay-print";
import type { Block } from "./ScreenplayEditor";

type Props = { blocks: Block[]; title: string; projectId: string };

export default function ExportButton({ blocks, title, projectId }: Props) {
  const supabase = createClient();
  const [open, setOpen] = useState(false);
  const [loading, setLoading] = useState<"pdf"|"txt"|"docx"|"fdx"|null>(null);
  const ref = useRef<HTMLDivElement>(null);

  async function getTitlePage(): Promise<TitlePage> {
    const { data } = await supabase
      .from("majarra_projects").select("title_page, title").eq("id", projectId).single();
    const tp: TitlePage = (data?.title_page as TitlePage) || {};
    if (!tp.screenplay_title && data?.title) tp.screenplay_title = data.title;
    return tp;
  }

  useEffect(() => {
    function onClickOutside(e: MouseEvent) {
      if (ref.current && !ref.current.contains(e.target as Node)) setOpen(false);
    }
    document.addEventListener("mousedown", onClickOutside);
    return () => document.removeEventListener("mousedown", onClickOutside);
  }, []);

  async function handle(type: "pdf"|"txt"|"docx"|"fdx") {
    setOpen(false);
    setLoading(type);
    try {
      const tp = await getTitlePage();
      if (type === "pdf")  await exportAsPDF(blocks, title, tp);
      if (type === "txt")  exportAsTXT(blocks, title, tp);
      if (type === "docx") await exportAsDOCX(blocks, title, tp);
      if (type === "fdx")  exportAsFDX(blocks, title, tp);
    } finally {
      setLoading(null);
    }
  }

  // native menu (File ▸ Export Screenplay ▸ …) triggers the same export
  const handleRef = useRef(handle);
  handleRef.current = handle;
  useEffect(() => {
    const atheer: any = (typeof window !== "undefined") ? (window as any).atheer : null;
    if (!atheer?.onMenu) return;
    return atheer.onMenu((p: any) => {
      if (p?.type === "export") handleRef.current((p.format as any) || "pdf");
    });
  }, []);

  return (
    <div ref={ref} style={{ position: "relative" }}>
      <button
        onClick={() => setOpen(v => !v)}
        disabled={!!loading}
        style={{
          display: "flex", alignItems: "center", gap: 5,
          padding: "4px 10px", borderRadius: 5, cursor: "pointer",
          background: "transparent", border: "1px solid var(--c-233149)",
          color: "var(--c-7e8aa6)", fontSize: 10, fontFamily: "DM Mono, monospace",
        }}
      >
        {loading
          ? <Loader2 size={12} style={{ animation: "spin 1s linear infinite" }} />
          : <Download size={12} />}
        Export
        <ChevronDown size={10} />
      </button>

      {open && (
        <div style={{
          position: "absolute", top: "calc(100% + 4px)", right: 0,
          background: "var(--c-0e131f)", border: "1px solid var(--c-233149)", borderRadius: 6,
          overflow: "hidden", zIndex: 100, minWidth: 110,
          boxShadow: "0 8px 24px rgba(0,0,0,0.4)",
        }}>
          {(["pdf","docx","fdx","txt"] as const).map(fmt => (
            <button key={fmt} onClick={() => handle(fmt)}
              style={{
                display: "block", width: "100%", textAlign: "left",
                padding: "8px 14px", fontSize: 11, fontFamily: "DM Mono, monospace",
                background: "transparent", border: "none", cursor: "pointer",
                color: "var(--c-aab4cc)", textTransform: "uppercase", letterSpacing: ".06em",
              }}
              onMouseEnter={e => (e.currentTarget.style.background = "var(--c-182236)")}
              onMouseLeave={e => (e.currentTarget.style.background = "transparent")}
            >
              .{fmt}
            </button>
          ))}
        </div>
      )}
      <style>{`@keyframes spin { from{transform:rotate(0deg)} to{transform:rotate(360deg)} }`}</style>
    </div>
  );
}
