"use client";

// Per-module error boundary: if one module throws during render, the rest of
// the app keeps working — the user sees a recoverable panel, and the error is
// appended to the crash log via the Electron bridge.
import React from "react";

type Props = { children: React.ReactNode };
type State = { error: Error | null };

export default class ModuleErrorBoundary extends React.Component<Props, State> {
  state: State = { error: null };

  static getDerivedStateFromError(error: Error): State {
    return { error };
  }

  componentDidCatch(error: Error, info: React.ErrorInfo) {
    try {
      (window as any).atheer?.logError?.("module", `${error.message}\n${error.stack}\n${info.componentStack}`);
    } catch {}
  }

  render() {
    if (!this.state.error) return this.props.children;
    const ar = typeof document !== "undefined" && document.documentElement.dir === "rtl";
    return (
      <div style={{ flex: 1, display: "flex", alignItems: "center", justifyContent: "center", background: "var(--c-0a0e17)", padding: 30 }}>
        <div style={{ maxWidth: 460, textAlign: "center" }}>
          <div style={{ fontSize: 34, marginBottom: 12 }}>🎬</div>
          <div style={{ fontSize: 16, fontWeight: 700, color: "var(--c-e6ebf5)", marginBottom: 8, fontFamily: ar ? "Tajawal, sans-serif" : "DM Sans, sans-serif" }}>
            {ar ? "حدث خطأ في هذه الوحدة" : "Something went wrong in this module"}
          </div>
          <div style={{ fontSize: 12.5, lineHeight: 1.7, color: "var(--c-7e8aa6)", marginBottom: 18, fontFamily: ar ? "Tajawal, sans-serif" : "DM Sans, sans-serif" }}>
            {ar
              ? "مشروعك بأمان، فكل تعديل يُحفظ فور كتابته. أعد تحميل الوحدة للمتابعة."
              : "Your project is safe. Every edit is saved the moment you make it. Reload the module to continue."}
          </div>
          <div style={{ fontSize: 10.5, color: "var(--c-3d4c66)", fontFamily: "DM Mono, monospace", marginBottom: 18, wordBreak: "break-word" }}>
            {String(this.state.error.message).slice(0, 160)}
          </div>
          <button
            onClick={() => { this.setState({ error: null }); }}
            style={{ background: "var(--c-6b93c9)", color: "var(--c-0a0e17)", border: "none", borderRadius: 7, padding: "9px 22px", fontSize: 13, fontWeight: 700, cursor: "pointer", fontFamily: "DM Mono, monospace", marginInlineEnd: 8 }}>
            {ar ? "إعادة المحاولة" : "Try again"}
          </button>
          <button
            onClick={() => window.location.reload()}
            style={{ background: "transparent", color: "var(--c-7e8aa6)", border: "1px solid var(--c-233149)", borderRadius: 7, padding: "9px 22px", fontSize: 13, cursor: "pointer", fontFamily: "DM Mono, monospace" }}>
            {ar ? "إعادة تحميل التطبيق" : "Reload app"}
          </button>
        </div>
      </div>
    );
  }
}
