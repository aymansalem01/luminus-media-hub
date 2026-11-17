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

export function getBoot(): Boot {
  if (!boot) throw new Error("ATHEER started without its settings");
  return boot;
}
