"use client";

import { useEffect, useRef, useState } from "react";
import { Upload, Loader2, AlertCircle } from "lucide-react";
import { importScreenplay } from "@/lib/utils/screenplay-parser";
import type { Block } from "./ScreenplayEditor";

type Props = {
  onImport: (blocks: Block[]) => void;
};

export default function ImportButton({ onImport }: Props) {
  const inputRef   = useRef<HTMLInputElement>(null);
  const [state, setState] = useState<"idle" | "loading" | "error">("idle");
  const [error, setError] = useState("");

  async function handleFile(file: File) {
    setState("loading");
    setError("");
    try {
      const blocks = await importScreenplay(file);
      onImport(blocks);
      setState("idle");
    } catch (e: any) {
      setError(e?.message ?? "Import failed");
      setState("error");
    }
  }

  function handleChange(e: React.ChangeEvent<HTMLInputElement>) {
    const file = e.target.files?.[0];
    if (file) handleFile(file);
    e.target.value = "";
  }

  function handleDrop(e: React.DragEvent) {
    e.preventDefault();
    const file = e.dataTransfer.files?.[0];
    if (file) handleFile(file);
  }

  // native menu (File ▸ Import Screenplay…): the main process shows the native
  // file dialog and sends us the file's bytes (a menu click is not a user
  // gesture, so opening the hidden <input type=file> from here is unreliable).
  const handleFileRef = useRef(handleFile);
  handleFileRef.current = handleFile;
  useEffect(() => {
    const atheer: any = (typeof window !== "undefined") ? (window as any).atheer : null;
    if (!atheer?.onMenu) return;
    return atheer.onMenu((p: any) => {
      if (p?.type === "import") { inputRef.current?.click(); return; }
      if (p?.type === "import-file" && p?.data) {
        const raw = p.data;
        const bytes: Uint8Array = raw instanceof Uint8Array ? raw : new Uint8Array(raw?.data ?? raw);
        const buf = bytes.slice().buffer as ArrayBuffer; // fresh ArrayBuffer for File()
        handleFileRef.current(new File([buf], p.name || "screenplay"));
      }
    });
  }, []);

  return (
    <>
      <input
        ref={inputRef}
        type="file"
        accept=".pdf,.txt,.doc,.docx"
        style={{ display: "none" }}
        onChange={handleChange}
      />

      <button
        onClick={() => inputRef.current?.click()}
        disabled={state === "loading"}
        title="Import screenplay (PDF, TXT, DOC, DOCX)"
        style={{
          display: "flex", alignItems: "center", gap: 5,
          padding: "4px 10px", borderRadius: 5, cursor: state === "loading" ? "wait" : "pointer",
          background: "transparent",
          border: "1px solid var(--c-233149)",
          color: state === "error" ? "var(--c-e86a6a)" : "var(--c-7e8aa6)",
          fontSize: 10, fontFamily: "DM Mono, monospace",
          transition: "border-color .15s, color .15s",
        }}
        onMouseEnter={e => {
          if (state !== "loading") {
            (e.currentTarget as HTMLButtonElement).style.borderColor = "var(--c-6b93c9)";
            (e.currentTarget as HTMLButtonElement).style.color = "var(--c-6b93c9)";
          }
        }}
        onMouseLeave={e => {
          (e.currentTarget as HTMLButtonElement).style.borderColor = "var(--c-233149)";
          (e.currentTarget as HTMLButtonElement).style.color = state === "error" ? "var(--c-e86a6a)" : "var(--c-7e8aa6)";
        }}
      >
        {state === "loading" ? (
          <Loader2 size={12} style={{ animation: "spin 1s linear infinite" }} />
        ) : state === "error" ? (
          <AlertCircle size={12} />
        ) : (
          <Upload size={12} />
        )}
        {state === "loading" ? "Importing…" : state === "error" ? error : "Import"}
      </button>

      <style>{`@keyframes spin { from { transform: rotate(0deg); } to { transform: rotate(360deg); } }`}</style>
    </>
  );
}
