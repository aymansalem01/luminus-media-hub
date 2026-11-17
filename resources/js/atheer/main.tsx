// أثير on the web — starts the section named by the hub page.
import { createRoot } from "react-dom/client";
import { setBoot, type Boot } from "@/lib/web/boot";
import { I18nProvider } from "@/lib/i18n/context";
import { ThemeProvider } from "@/lib/theme";
import ModuleErrorBoundary from "@/components/ui/ModuleErrorBoundary";
import ScreenplayPage from "@/pages/ScreenplayPage";
import "./theme-tokens.css";
import "./atheer.css";

const root = document.getElementById("atheer-root");
if (root) {
  setBoot(JSON.parse(root.dataset.boot || "{}") as Boot);

  const sections: Record<string, () => JSX.Element> = {
    screenplay: () => <ScreenplayPage />,
  };
  const Section = sections[(root.dataset.section as string) || "screenplay"] ?? sections.screenplay;

  createRoot(root).render(
    <ThemeProvider>
      <I18nProvider>
        <ModuleErrorBoundary>
          <Section />
        </ModuleErrorBoundary>
      </I18nProvider>
    </ThemeProvider>,
  );
}
