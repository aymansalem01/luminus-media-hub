// What the hub page tells the ATHEER app when it starts (see atheer/editor.blade.php).
export type Boot = {
  projectId: string;
  section: string;
  canEdit: boolean;
  dataUrl: string;
  csrf: string;
  lang: "ar" | "en";
  localeUrl: string; // /locale/{lang}, keeps the hub's language in step
};

let boot: Boot | null = null;

export function setBoot(b: Boot) {
  boot = b;
}

// Read from the page itself, so it works even when a module asks for the
// settings while it is still loading (before main.tsx has run).
export function getBoot(): Boot {
  if (!boot) {
    const raw = document.getElementById("atheer-root")?.dataset.boot;
    if (!raw) throw new Error("ATHEER started without its settings");
    boot = JSON.parse(raw) as Boot;
  }
  return boot;
}
