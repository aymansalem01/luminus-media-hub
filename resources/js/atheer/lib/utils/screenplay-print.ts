import type { Block } from "@/components/screenplay/ScreenplayEditor";

export type TitlePage = {
  screenplay_title?: string;
  authors?: string;
  copyright?: string;
  draft_info?: string;
  contact_info?: string;
};

export type PrintNote = {
  quote: string;
  body: string;
  block_id: string | null;
  start_offset: number | null;
  end_offset: number | null;
};

function esc(s: string) {
  return s.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
}

const CLASS: Record<string, string> = {
  scene_heading: "sh", action: "ac", character: "ch",
  dialogue: "di", parenthetical: "pa", transition: "tr",
};

type Opts = { withNotes?: boolean; notes?: PrintNote[]; lang?: "en" | "ar" };

export function printScreenplay(blocks: Block[], title: string, tp: TitlePage, opts: Opts = {}) {
  const withNotes = !!opts.withNotes;
  const notes = opts.notes ?? [];
  const ar = opts.lang === "ar";
  const dir = ar ? "rtl" : "ltr";

  // map each real note to a block — by block_id, else by matching quote text
  const notesByBlock: Record<string, PrintNote[]> = {};
  const orphans: PrintNote[] = [];
  if (withNotes) {
    const ids = new Set(blocks.map((b) => b.id));
    for (const n of notes) {
      if (!n.body || !n.body.trim()) continue; // only real notes
      let key = n.block_id && ids.has(n.block_id) ? n.block_id : null;
      if (!key && n.quote) {
        const hit = blocks.find((b) => b.text.includes(n.quote));
        if (hit) key = hit.id;
      }
      if (key) (notesByBlock[key] ??= []).push(n);
      else orphans.push(n);
    }
  }

  const body = blocks
    .filter((b) => b.text.trim())
    .map((b) => {
      const cls = CLASS[b.type] ?? "ac";
      const upper = !ar && (b.type === "scene_heading" || b.type === "character" || b.type === "transition");
      const text = upper ? esc(b.text).toUpperCase() : esc(b.text);

      const bn = withNotes ? (notesByBlock[b.id] ?? []) : [];
      if (bn.length === 0) return `<p class="${cls}">${text}</p>`;

      // floated sticky notes — they stack & push each other down (no overlap)
      const stickies = bn.map((n) => `<div class="note">${esc(n.body.trim())}</div>`).join("");
      return stickies + `<p class="${cls}">${text}</p>`;
    })
    .join("") +
    (orphans.length
      ? `<div class="orphans"><div class="orphans-h">General notes</div>${orphans.map((n) => `<div class="note onote">${esc(n.body.trim())}</div>`).join("")}</div>`
      : "");

  const titleText = esc(tp.screenplay_title || title || "Untitled");
  const author = tp.authors ? esc(tp.authors) : "";
  const bottom = [tp.copyright, tp.draft_info, tp.contact_info]
    .filter(Boolean).map((l) => `<div>${esc(l as string)}</div>`).join("");

  const titlePage = `
    <section class="title-page">
      <div class="tp-center">
        <div class="tp-title">${titleText}</div>
        <div class="tp-by">${ar ? "كتابة" : "Written by"}</div>
        <div class="tp-author">${author}</div>
      </div>
      <div class="tp-bottom">${bottom}</div>
    </section>`;

  // Notes mode: tighter page margins + a note gutter that lives INSIDE the printable area.
  // Margins mirror for RTL (wide binding margin on the right); notes gutter on the inline-end side.
  const pageMargin = withNotes
    ? (ar ? "0.8in 1.1in 0.8in 0.6in" : "0.8in 0.6in 0.8in 1.1in")
    : (ar ? "1in 1.5in 1in 1in" : "1in 1in 1in 1.5in");
  const gutter = withNotes ? "2.0in" : "0";
  const bodyFont = ar ? `"Cousine", "Tajawal", monospace` : `"Courier New", Courier, monospace`;

  const html = `<!doctype html>
<html lang="${ar ? "ar" : "en"}" dir="${dir}">
<head>
<meta charset="utf-8" />
<title>${titleText}${withNotes ? (ar ? " — نسخة المخرج" : " — Director's Copy") : ""}</title>
<link rel="preconnect" href="https://fonts.googleapis.com" />
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
<link href="https://fonts.googleapis.com/css2?family=Cousine:ital,wght@0,400;0,700;1,400&family=Tajawal:wght@400;500;700&display=swap" rel="stylesheet" />
<style>
  @page { size: A4; margin: ${pageMargin}; }
  * { box-sizing: border-box; }
  html, body { margin: 0; padding: 0; }
  body { font-family: ${bodyFont}; font-size: 12pt; line-height: 1; color: #000; background: #fff; direction: ${dir}; }

  @media screen {
    body { background: #5a5a5e; padding: 24px 0; }
    .sheet { background: #fff; width: 8.27in; min-height: 11.69in;
             margin: 0 auto 20px; padding: ${pageMargin};
             box-shadow: 0 6px 30px rgba(0,0,0,.5); }
  }

  /* gutter for the notes lives in content padding (inline-end), NOT the page margin → it prints */
  .script { position: relative; padding-inline-end: ${gutter}; }
  .script::after { content: ""; display: block; clear: both; }

  p { margin: 0; white-space: pre-wrap; }
  .ac { margin-top: 12pt; }
  .sh { margin-top: 18pt; font-weight: bold; ${ar ? "" : "text-transform: uppercase;"} }
  .ch { margin-top: 12pt; font-weight: bold; ${ar ? "text-align: center;" : "margin-left: 1.7in; text-transform: uppercase;"} }
  .di { ${ar ? "padding: 0 1in; text-align: center;" : "margin-left: 0.8in; margin-right: 1.0in;"} }
  .pa { ${ar ? "text-align: center; font-style: italic;" : "margin-left: 1.2in;"} }
  .tr { margin-top: 12pt; ${ar ? "text-align: left;" : "text-align: right; text-transform: uppercase;"} }

  /* sticky notes float into the gutter (inline-end) and stack so they never overlap */
  .note {
    float: ${ar ? "left" : "right"}; clear: ${ar ? "left" : "right"}; width: 1.8in;
    margin-${ar ? "left" : "right"}: -2.0in; margin-bottom: 7px;
    background: #fff8c6; border: 1px solid #e2d68c; border-radius: 3px;
    padding: 5px 7px; box-shadow: 1px 1px 3px rgba(0,0,0,.18);
    font-family: "Helvetica Neue", Arial, sans-serif; font-size: 7.5pt; line-height: 1.3;
    color: #2a2a22; white-space: pre-wrap; text-transform: none; font-weight: normal;
    page-break-inside: avoid; break-inside: avoid; text-align: ${ar ? "right" : "left"}; direction: ${dir};
  }
  .orphans { margin-top: 24pt; page-break-before: always; }
  .orphans-h { font-family: "Helvetica Neue", Arial, sans-serif; font-size: 9pt; color: #555; text-transform: uppercase; letter-spacing: .1em; margin-bottom: 8px; }
  .onote { width: 3in; margin-bottom: 8px; }

  .title-page { height: 9.69in; display: flex; flex-direction: column; page-break-after: always; break-after: page; }
  .tp-center { flex: 1; display: flex; flex-direction: column; align-items: center; justify-content: center; text-align: center; }
  .tp-title { font-weight: bold; text-transform: uppercase; letter-spacing: .04em; }
  .tp-by { margin-top: 24pt; }
  .tp-author { margin-top: 6pt; }
  .tp-bottom { font-size: 11pt; }
  .tp-bottom div { margin-top: 2pt; }
</style>
</head>
<body>
  <div class="sheet">
    ${titlePage}
    <div class="script">${body}</div>
  </div>
  <script>window.onload = function(){ window.focus(); window.print(); };</script>
</body>
</html>`;

  const w = window.open("", "_blank", "width=1000,height=1000");
  if (!w) { alert("Allow pop-ups to print the screenplay."); return; }
  w.document.open();
  w.document.write(html);
  w.document.close();
}
