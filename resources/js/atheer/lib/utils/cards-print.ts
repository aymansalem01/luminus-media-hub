export type PrintCard = { number: number; heading: string; synopsis: string };
export type CardGroup = { name: string | null; cards: PrintCard[] };

function esc(s: string) {
  return s.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;");
}

export function printCards(title: string, groups: CardGroup[], landscape = false) {
  const groupsHtml = groups.map((g) => {
    const cards = g.cards.map((c) => `
      <div class="card">
        <div class="card-top">
          <span class="num">${c.number}</span>
          <span class="head">${esc(c.heading || "—")}</span>
        </div>
        <div class="syn">${esc(c.synopsis || "")}</div>
      </div>`).join("");
    const header = g.name ? `<div class="act-h">${esc(g.name)}</div>` : "";
    return `${header}<div class="grid">${cards}</div>`;
  }).join("");

  const html = `<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8" />
<title>${esc(title)} — Cards</title>
<style>
  @page { size: A4 ${landscape ? "landscape" : "portrait"}; margin: 0.5in; }
  * { box-sizing: border-box; }
  html, body { margin: 0; padding: 0; }
  body { font-family: "Helvetica Neue", Arial, sans-serif; color: #131a28; background: #fff; }

  @media screen {
    body { background: #5a5a5e; padding: 24px; }
    .page { background: #fff; max-width: ${landscape ? "11.69in" : "8.27in"}; margin: 0 auto; padding: 0.5in; box-shadow: 0 6px 30px rgba(0,0,0,.5); }
  }

  .act-h { font-size: 13pt; font-weight: 700; letter-spacing: .06em; text-transform: uppercase;
           color: #3a5d8c; border-bottom: 1px solid #c2cadd; padding-bottom: 4px; margin: 18px 0 10px; }
  .act-h:first-child { margin-top: 0; }

  .grid { display: grid; grid-template-columns: repeat(${landscape ? 4 : 3}, 1fr); gap: 0.16in; margin-bottom: 6px; }

  .card {
    border: 1px solid #b8b2a4; border-radius: 5px; background: #fffdf7;
    padding: 8px 10px; min-height: 1.5in; display: flex; flex-direction: column;
    break-inside: avoid; page-break-inside: avoid;
    box-shadow: 0 1px 2px rgba(0,0,0,.08);
  }
  .card-top { display: flex; align-items: baseline; gap: 6px; margin-bottom: 6px; }
  .num { background: #6b93c9; color: #0a0e17; font-family: "Courier New", monospace;
         font-size: 8.5pt; font-weight: 700; padding: 1px 6px; border-radius: 3px; flex-shrink: 0; }
  .head { font-family: "Courier New", monospace; font-size: 8.5pt; font-weight: 700;
          text-transform: uppercase; letter-spacing: .02em; line-height: 1.3; }
  .syn { font-size: 9pt; line-height: 1.45; color: #233149; white-space: pre-wrap; flex: 1; }
</style>
</head>
<body>
  <div class="page">${groupsHtml}</div>
  <script>window.onload = function(){ window.focus(); window.print(); };</script>
</body>
</html>`;

  const w = window.open("", "_blank", "width=1000,height=1000");
  if (!w) { alert("Allow pop-ups to print the cards."); return; }
  w.document.open();
  w.document.write(html);
  w.document.close();
}
