"use client";

import { useEffect, useRef, useState } from "react";
import { createClient } from "@/lib/supabase/client";
import { useI18n } from "@/lib/i18n/context";

type TitlePageData = {
  screenplay_title: string;
  authors: string;
  copyright: string;
  draft_info: string;
  contact_info: string;
};

const DEFAULTS: TitlePageData = {
  screenplay_title: "",
  authors: "",
  copyright: `Copyright (c) ${new Date().getFullYear()}`,
  draft_info: "",
  contact_info: "",
};

export default function TitlePageEditor({ projectId }: { projectId: string }) {
  const supabase = createClient();
  const { t } = useI18n();
  const [data, setData] = useState<TitlePageData>(DEFAULTS);
  const [projectTitle, setProjectTitle] = useState("");
  const saveTimer = useRef<ReturnType<typeof setTimeout>>();

  useEffect(() => {
    supabase
      .from("majarra_projects")
      .select("title_page, title")
      .eq("id", projectId)
      .single()
      .then(({ data: row }) => {
        if (!row) return;
        const tp = (row.title_page ?? {}) as Partial<TitlePageData>;
        setProjectTitle(row.title ?? "");
        setData({
          // leave empty unless the writer set a custom title — print falls back to the live project title
          screenplay_title: tp.screenplay_title ?? "",
          authors:          tp.authors          ?? "",
          copyright:        tp.copyright         ?? "",
          draft_info:       tp.draft_info        ?? "",
          contact_info:     tp.contact_info      ?? "",
        });
      });
  }, [projectId]);

  async function persist(next: TitlePageData) {
    const { error } = await supabase
      .from("majarra_projects")
      .update({ title_page: next })
      .eq("id", projectId);
    if (error) { alert("Title page save failed: " + error.message); }
  }
  const dataRef = useRef(data);
  const dirtyRef = useRef(false);
  dataRef.current = data;

  function flush() {
    clearTimeout(saveTimer.current);
    if (dirtyRef.current) { dirtyRef.current = false; persist(dataRef.current); }
  }
  function update(field: keyof TitlePageData, value: string) {
    const next = { ...data, [field]: value };
    setData(next);
    dataRef.current = next;
    dirtyRef.current = true;
    clearTimeout(saveTimer.current);
    saveTimer.current = setTimeout(() => { dirtyRef.current = false; persist(next); }, 800);
  }

  // ALWAYS-SAVED: flush on unmount (navigate away) / tab hide / close.
  useEffect(() => {
    const onHide = () => { if (document.visibilityState === "hidden") flush(); };
    window.addEventListener("beforeunload", flush);
    document.addEventListener("visibilitychange", onHide);
    return () => {
      flush();
      window.removeEventListener("beforeunload", flush);
      document.removeEventListener("visibilitychange", onHide);
    };
    // eslint-disable-next-line
  }, []);

  const fieldStyle: React.CSSProperties = {
    fontFamily: "'Courier Prime', 'Cousine', 'Courier New', Courier, monospace",
    fontSize: 13,
    color: "var(--paper-text)",
    background: "transparent",
    border: "none",
    outline: "none",
    width: "100%",
    textAlign: "center",
    lineHeight: 1.8,
    resize: "none",
  };

  const bottomFieldStyle: React.CSSProperties = {
    ...fieldStyle,
    textAlign: "left",
    fontSize: 12,
  };

  return (
    <div style={{ display: "flex", flexDirection: "column", height: "100%", background: "var(--c-0a0e17)" }}>

      {/* Top bar */}
      <div style={{
        height: 40, background: "var(--c-0c111b)", borderBottom: "1px solid var(--c-182032)",
        display: "flex", alignItems: "center", padding: "0 16px", flexShrink: 0,
      }}>
        <span style={{ flex: 1, fontSize: 10, color: "var(--c-2d3b57)", fontFamily: "DM Mono, monospace" }}>
          {t("clickToEdit")}
        </span>
      </div>

      {/* Page canvas */}
      <div style={{ flex: 1, overflowY: "auto", background: "var(--c-161d2e)", padding: "56px 32px" }}>
        <div style={{
          maxWidth: 660, margin: "0 auto",
          background: "var(--paper-bg)",
          minHeight: 900,
          boxShadow: "0 8px 56px rgba(0,0,0,0.6)",
          boxSizing: "border-box",
          padding: "80px 96px 80px 96px",
          display: "flex",
          flexDirection: "column",
          position: "relative",
        }}>

          {/* ── Center block — title + author ── */}
          <div style={{ flex: 1, display: "flex", flexDirection: "column", alignItems: "center", justifyContent: "center", gap: 0 }}>

            {/* Title */}
            <input
              value={data.screenplay_title}
              onChange={(e) => update("screenplay_title", e.target.value)}
              onBlur={flush}
              placeholder={projectTitle || t("titleLabel")}
              style={{
                ...fieldStyle,
                fontSize: 16,
                fontWeight: 700,
                textTransform: "uppercase",
                letterSpacing: "0.04em",
                marginBottom: 28,
              }}
            />

            {/* Written by */}
            <div style={{ fontFamily: "'Courier Prime', 'Cousine', 'Courier New', monospace", fontSize: 13, color: "var(--paper-text)", textAlign: "center", lineHeight: 1.8 }}>
              {t("writtenBy")}
            </div>

            {/* Author */}
            <input
              value={data.authors}
              onChange={(e) => update("authors", e.target.value)}
              placeholder={t("authorName")}
              style={{ ...fieldStyle, marginBottom: 0 }}
            />
          </div>

          {/* ── Bottom block — copyright, draft, contact ── */}
          <div style={{ display: "flex", flexDirection: "column", gap: 4 }}>
            <textarea
              value={data.copyright}
              onChange={(e) => update("copyright", e.target.value)}
              placeholder={t("copyrightPlaceholder")}
              rows={1}
              style={{ ...bottomFieldStyle, height: "auto", overflow: "hidden" }}
              onInput={(e) => {
                const el = e.currentTarget;
                el.style.height = "auto";
                el.style.height = el.scrollHeight + "px";
              }}
            />
            <textarea
              value={data.draft_info}
              onChange={(e) => update("draft_info", e.target.value)}
              placeholder={t("draftInfo")}
              rows={1}
              style={{ ...bottomFieldStyle, height: "auto", overflow: "hidden" }}
              onInput={(e) => {
                const el = e.currentTarget;
                el.style.height = "auto";
                el.style.height = el.scrollHeight + "px";
              }}
            />
            <textarea
              value={data.contact_info}
              onChange={(e) => update("contact_info", e.target.value)}
              placeholder={t("contactInfo")}
              rows={2}
              style={{ ...bottomFieldStyle, height: "auto", overflow: "hidden" }}
              onInput={(e) => {
                const el = e.currentTarget;
                el.style.height = "auto";
                el.style.height = el.scrollHeight + "px";
              }}
            />
          </div>

        </div>
      </div>
    </div>
  );
}
