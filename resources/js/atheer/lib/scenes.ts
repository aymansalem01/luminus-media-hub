// Single source of truth for "scenes" across modules.
// Scenes are derived from the screenplay blocks (scene_heading). A scene's id
// is its block id — the same id breakdown element_tags.scene_id points to.

export type Scene = {
  id: string;        // screenplay block id
  number: number;    // sequential 1..n
  heading: string;   // raw heading text
  int_ext: string | null;
  location: string;
  day_night: string | null;
};

const DAYNIGHT = ["DAY", "NIGHT", "DAWN", "DUSK", "MORNING", "EVENING", "CONTINUOUS", "LATER", "MAGIC HOUR", "SUNSET", "SUNRISE"];

export function parseHeading(text: string): { int_ext: string | null; location: string; day_night: string | null } {
  let t = (text || "").trim();

  let int_ext: string | null = null;
  const ie = t.match(/^(INT\.?\/EXT\.?|EXT\.?\/INT\.?|I\/E|E\/I|INT\.?|EXT\.?)/i);
  if (ie) {
    const v = ie[0].toUpperCase();
    int_ext = v.includes("/") || v === "I/E" || v === "E/I" ? "INT/EXT" : v.startsWith("INT") ? "INT" : "EXT";
    t = t.slice(ie[0].length);
  }
  t = t.replace(/^[\s.\-–—:]+/, "");

  let day_night: string | null = null;
  const dn = t.match(new RegExp(`[-–—]\\s*(${DAYNIGHT.join("|")})\\s*$`, "i"));
  if (dn) { day_night = dn[1].toUpperCase(); t = t.slice(0, dn.index); }

  const location = t.replace(/[\s.\-–—:]+$/, "").trim();
  return { int_ext, location, day_night };
}

export function parseScenes(blocks: { id: string; type: string; text: string }[] | null | undefined): Scene[] {
  const out: Scene[] = [];
  let n = 0;
  for (const b of blocks ?? []) {
    if (b.type === "scene_heading" && b.text?.trim()) {
      n++;
      out.push({ id: b.id, number: n, heading: b.text, ...parseHeading(b.text) });
    }
  }
  return out;
}

// Movie-Magic-ish strip colour by INT/EXT + time of day
export function stripColor(int_ext: string | null, day_night: string | null): string {
  const ext = int_ext === "EXT";
  const night = day_night === "NIGHT" || day_night === "DUSK";
  if (ext && night) return "#e86a6a";   // EXT night — red
  if (ext) return "#6b9ae8";            // EXT day — blue
  if (night) return "#6b93c9";          // INT night — gold
  return "#6aaa6a";                     // INT day — green
}
