// أثير on the web — starts the section named by the hub page.
import { lazy, Suspense, type ComponentType, type LazyExoticComponent } from "react";
import { createRoot } from "react-dom/client";
import { getBoot } from "@/lib/web/boot";
import { I18nProvider } from "@/lib/i18n/context";
import { ThemeProvider } from "@/lib/theme";
import ModuleErrorBoundary from "@/components/ui/ModuleErrorBoundary";
import "./theme-tokens.css";
import "./atheer.css";

// Each section loads only when opened.
const SECTIONS: Record<string, LazyExoticComponent<ComponentType>> = {
  screenplay: lazy(() => import("@/pages/ScreenplayPage")),
  schedule: lazy(() => import("@/pages/SchedulePage")),
  budget: lazy(() => import("@/pages/BudgetPage")),
  crew: lazy(() => import("@/pages/CrewPage")),
  characters: lazy(() => import("@/pages/CharactersPage")),
  shots: lazy(() => import("@/pages/ShotsPage")),
  storyboard: lazy(() => import("@/pages/StoryboardPage")),
  callsheets: lazy(() => import("@/pages/CallSheetsPage")),
  scratchpad: lazy(() => import("@/pages/ScratchpadPage")),
};

/**
 * Read-only people (Viewers, lecturers, ended access) can read and export
 * but not type: every field in the section is made read-only as it appears.
 * The server refuses their saves anyway; this just makes it obvious.
 */
function lockFields(root: HTMLElement) {
  const lock = () => {
    root.querySelectorAll<HTMLInputElement | HTMLTextAreaElement>("input:not([type=range]):not([type=file]), textarea").forEach((el) => { el.readOnly = true; });
    root.querySelectorAll<HTMLSelectElement>("select").forEach((el) => { el.disabled = true; });
    root.querySelectorAll<HTMLElement>("[contenteditable=true], [contenteditable='']").forEach((el) => { el.contentEditable = "false"; });
  };
  lock();
  new MutationObserver(lock).observe(root, { childList: true, subtree: true });
}

const root = document.getElementById("atheer-root");
if (root) {
  const boot = getBoot();
  const Section = SECTIONS[boot.section] ?? SECTIONS.screenplay;
  if (!boot.canEdit) lockFields(root);

  createRoot(root).render(
    <ThemeProvider>
      <I18nProvider>
        <ModuleErrorBoundary>
          <Suspense fallback={<div style={{ padding: 24, color: "var(--c-7e8aa6)" }}>…</div>}>
            <div style={{ height: "100%", display: "flex", flexDirection: "column", overflow: "hidden" }}>
              <Section />
            </div>
          </Suspense>
        </ModuleErrorBoundary>
      </I18nProvider>
    </ThemeProvider>,
  );
}
