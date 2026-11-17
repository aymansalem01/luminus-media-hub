import type { Block } from "@/components/screenplay/ScreenplayEditor";
import type { TitlePage } from "./screenplay-print";

// ─── Helpers ─────────────────────────────────────────────────────────────────

function downloadBlob(blob: Blob, filename: string) {
  const url = URL.createObjectURL(blob);
  const a = document.createElement("a");
  a.href = url;
  a.download = filename;
  a.click();
  URL.revokeObjectURL(url);
}

function slugify(title: string) {
  return title.replace(/[^a-zA-Z0-9؀-ۿ]+/g, "_").replace(/^_|_$/g, "") || "screenplay";
}

function xmlEsc(s: string) {
  return (s ?? "")
    .replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;")
    .replace(/"/g, "&quot;").replace(/'/g, "&apos;");
}

// ─── FDX Export (Final Draft) ──────────────────────────────────────────────────

const FDX_TYPE: Record<Block["type"], string> = {
  scene_heading: "Scene Heading",
  action:        "Action",
  character:     "Character",
  parenthetical: "Parenthetical",
  dialogue:      "Dialogue",
  transition:    "Transition",
};

export function exportAsFDX(blocks: Block[], title: string, tp: TitlePage = {}) {
  const paras = blocks
    .filter((b) => b.text.trim())
    .map((b) => {
      const t = FDX_TYPE[b.type] || "Action";
      const text = b.type === "scene_heading" || b.type === "character" || b.type === "transition"
        ? b.text.toUpperCase() : b.text;
      return `    <Paragraph Type="${t}"><Text>${xmlEsc(text)}</Text></Paragraph>`;
    })
    .join("\n");

  // Title page (Final Draft uses a separate content block)
  const tpName = tp.screenplay_title || title || "Untitled";
  const tpParas = [
    `      <Paragraph Alignment="Center"><Text>${xmlEsc(tpName.toUpperCase())}</Text></Paragraph>`,
    `      <Paragraph Alignment="Center"><Text></Text></Paragraph>`,
    `      <Paragraph Alignment="Center"><Text>Written by</Text></Paragraph>`,
    tp.authors ? `      <Paragraph Alignment="Center"><Text>${xmlEsc(tp.authors)}</Text></Paragraph>` : "",
    tp.copyright ? `      <Paragraph Alignment="Left"><Text>${xmlEsc(tp.copyright)}</Text></Paragraph>` : "",
    tp.draft_info ? `      <Paragraph Alignment="Left"><Text>${xmlEsc(tp.draft_info)}</Text></Paragraph>` : "",
    tp.contact_info ? `      <Paragraph Alignment="Left"><Text>${xmlEsc(tp.contact_info)}</Text></Paragraph>` : "",
  ].filter(Boolean).join("\n");

  const xml = `<?xml version="1.0" encoding="UTF-8" standalone="no"?>
<FinalDraft DocumentType="Script" Template="No" Version="5">
  <Content>
${paras}
  </Content>
  <TitlePage>
    <Content>
${tpParas}
    </Content>
  </TitlePage>
</FinalDraft>`;

  downloadBlob(new Blob([xml], { type: "application/xml;charset=utf-8" }), `${slugify(title)}.fdx`);
}

// ─── TXT Export ──────────────────────────────────────────────────────────────

export function exportAsTXT(blocks: Block[], title: string, tp: TitlePage = {}) {
  const lines: string[] = [];

  // ── Title page ──
  const titleText = (tp.screenplay_title || title || "Untitled").toUpperCase();
  const tpLines: string[] = ["", "", "", "", "", "", "", "", titleText, "", "Written by", ""];
  if (tp.authors) tpLines.push(tp.authors);
  tpLines.push("", "", "", "", "", "", "", "");
  [tp.copyright, tp.draft_info, tp.contact_info].forEach((l) => { if (l) tpLines.push(l); });
  // center the upper block roughly
  const centered = tpLines.map((l) => (l && l !== tp.copyright && l !== tp.draft_info && l !== tp.contact_info)
    ? " ".repeat(Math.max(0, Math.floor((60 - l.length) / 2))) + l : l);
  lines.push(...centered);
  lines.push("\f"); // form feed → page break

  for (const block of blocks) {
    if (!block.text.trim()) continue;

    switch (block.type) {
      case "scene_heading":
        lines.push("\n" + block.text.toUpperCase());
        break;
      case "action":
        lines.push("\n" + block.text);
        break;
      case "character":
        lines.push("\n" + " ".repeat(22) + block.text.toUpperCase());
        break;
      case "dialogue":
        // Wrap at ~35 chars, indented
        block.text.split("\n").forEach(line => {
          lines.push(" ".repeat(10) + line);
        });
        break;
      case "parenthetical":
        lines.push(" ".repeat(15) + block.text);
        break;
      case "transition":
        lines.push("\n" + " ".repeat(48) + block.text.toUpperCase());
        break;
    }
  }

  const content = lines.join("\n");
  downloadBlob(new Blob([content], { type: "text/plain;charset=utf-8" }), `${slugify(title)}.txt`);
}

// ─── PDF Export ───────────────────────────────────────────────────────────────

export async function exportAsPDF(blocks: Block[], title: string, tp: TitlePage = {}) {
  const { jsPDF } = await import("jspdf");

  // A4: 210×297mm
  const doc = new jsPDF({ unit: "mm", format: "a4", orientation: "portrait" });

  const pageW    = 210;
  const pageH    = 297;
  const marginL  = 38;   // left margin (wider for action)
  const marginR  = 25;
  const marginT  = 25;
  const marginB  = 25;
  const textW    = pageW - marginL - marginR;  // ~147mm

  const fontSize = 12;
  const lineH    = 6.35; // 12pt line height in mm (1pt = 0.353mm, ×1.5)
  const charW    = pageW * 0.55; // character name center start

  doc.setFont("courier", "normal");
  doc.setFontSize(fontSize);

  let y = marginT;
  let pageNum = 1;

  // Page number helper
  function addPageNumber() {
    doc.setFontSize(10);
    doc.setFont("courier", "normal");
    doc.text(`${pageNum}.`, pageW - marginR, marginT - 8, { align: "right" });
    doc.setFontSize(fontSize);
  }

  function newPage() {
    doc.addPage();
    pageNum++;
    y = marginT;
    addPageNumber();
  }

  function checkPage(neededMM: number) {
    if (y + neededMM > pageH - marginB) newPage();
  }

  // ── Title page (unnumbered) ──
  const cx = pageW / 2;
  const ty = pageH * 0.42;
  doc.setFont("courier", "bold");
  doc.setFontSize(14);
  doc.text((tp.screenplay_title || title || "Untitled").toUpperCase(), cx, ty, { align: "center" });
  doc.setFont("courier", "normal");
  doc.setFontSize(fontSize);
  doc.text("Written by", cx, ty + 14, { align: "center" });
  if (tp.authors) doc.text(tp.authors, cx, ty + 22, { align: "center" });
  const bottomLines = [tp.copyright, tp.draft_info, tp.contact_info].filter(Boolean) as string[];
  bottomLines.forEach((l, i) => {
    doc.text(l, marginL, pageH - marginB - (bottomLines.length - i) * lineH);
  });

  // ── Script starts on its own page, numbered from 1 ──
  doc.addPage();
  pageNum = 1;
  y = marginT;
  addPageNumber();

  for (const block of blocks) {
    if (!block.text.trim()) continue;

    switch (block.type) {

      case "scene_heading": {
        checkPage(lineH * 2);
        y += lineH * 0.8;
        doc.setFont("courier", "bold");
        const wrapped = doc.splitTextToSize(block.text.toUpperCase(), textW);
        checkPage(wrapped.length * lineH);
        doc.text(wrapped, marginL, y);
        y += wrapped.length * lineH;
        doc.setFont("courier", "normal");
        break;
      }

      case "action": {
        y += lineH * 0.5;
        const wrapped = doc.splitTextToSize(block.text, textW);
        checkPage(wrapped.length * lineH);
        doc.text(wrapped, marginL, y);
        y += wrapped.length * lineH;
        break;
      }

      case "character": {
        y += lineH * 1.2;
        doc.setFont("courier", "bold");
        checkPage(lineH);
        // Center character name at ~3.7 inches from left
        const charX = marginL + textW * 0.37;
        doc.text(block.text.toUpperCase(), charX, y);
        y += lineH;
        doc.setFont("courier", "normal");
        break;
      }

      case "dialogue": {
        const dialogueX = marginL + textW * 0.12;
        const dialogueW = textW * 0.65;
        const wrapped = doc.splitTextToSize(block.text, dialogueW);
        checkPage(wrapped.length * lineH);
        doc.text(wrapped, dialogueX, y);
        y += wrapped.length * lineH;
        break;
      }

      case "parenthetical": {
        const parenX = marginL + textW * 0.22;
        const parenW = textW * 0.5;
        const wrapped = doc.splitTextToSize(block.text, parenW);
        checkPage(wrapped.length * lineH);
        doc.text(wrapped, parenX, y);
        y += wrapped.length * lineH;
        break;
      }

      case "transition": {
        y += lineH * 0.8;
        checkPage(lineH);
        doc.text(block.text.toUpperCase(), pageW - marginR, y, { align: "right" });
        y += lineH;
        break;
      }
    }
  }

  doc.save(`${slugify(title)}.pdf`);
}

// ─── DOCX Export ─────────────────────────────────────────────────────────────

export async function exportAsDOCX(blocks: Block[], title: string, tp: TitlePage = {}) {
  const {
    Document, Packer, Paragraph, TextRun,
    AlignmentType, PageOrientation, convertInchesToTwip, PageBreak,
  } = await import("docx");

  const paragraphs: InstanceType<typeof Paragraph>[] = [];

  // ── Title page ──
  paragraphs.push(new Paragraph({ spacing: { before: convertInchesToTwip(3.2) } }));
  paragraphs.push(new Paragraph({
    children: [new TextRun({ text: (tp.screenplay_title || title || "Untitled").toUpperCase(), bold: true, font: "Courier New", size: 28 })],
    alignment: AlignmentType.CENTER, spacing: { after: 240 },
  }));
  paragraphs.push(new Paragraph({
    children: [new TextRun({ text: "Written by", font: "Courier New", size: 24 })],
    alignment: AlignmentType.CENTER, spacing: { after: 120 },
  }));
  if (tp.authors) paragraphs.push(new Paragraph({
    children: [new TextRun({ text: tp.authors, font: "Courier New", size: 24 })],
    alignment: AlignmentType.CENTER,
  }));
  [tp.copyright, tp.draft_info, tp.contact_info].forEach((l) => {
    if (l) paragraphs.push(new Paragraph({
      children: [new TextRun({ text: l, font: "Courier New", size: 22 })],
      spacing: { before: 120 },
    }));
  });
  paragraphs.push(new Paragraph({ children: [new PageBreak()] }));

  for (const block of blocks) {
    if (!block.text.trim()) continue;

    switch (block.type) {

      case "scene_heading":
        paragraphs.push(new Paragraph({
          children: [new TextRun({ text: block.text.toUpperCase(), bold: true, font: "Courier New", size: 24 })],
          spacing: { before: 240, after: 0 },
          indent: { left: convertInchesToTwip(1.5) },
        }));
        break;

      case "action":
        paragraphs.push(new Paragraph({
          children: [new TextRun({ text: block.text, font: "Courier New", size: 24 })],
          spacing: { before: 120, after: 0 },
          indent: { left: convertInchesToTwip(1.5) },
        }));
        break;

      case "character":
        paragraphs.push(new Paragraph({
          children: [new TextRun({ text: block.text.toUpperCase(), bold: true, font: "Courier New", size: 24 })],
          spacing: { before: 240, after: 0 },
          indent: { left: convertInchesToTwip(3.7) },
        }));
        break;

      case "dialogue":
        paragraphs.push(new Paragraph({
          children: [new TextRun({ text: block.text, font: "Courier New", size: 24 })],
          spacing: { before: 0, after: 0 },
          indent: { left: convertInchesToTwip(2.5), right: convertInchesToTwip(2.5) },
        }));
        break;

      case "parenthetical":
        paragraphs.push(new Paragraph({
          children: [new TextRun({ text: block.text, font: "Courier New", size: 24, italics: true })],
          spacing: { before: 0, after: 0 },
          indent: { left: convertInchesToTwip(3.0) },
        }));
        break;

      case "transition":
        paragraphs.push(new Paragraph({
          children: [new TextRun({ text: block.text.toUpperCase(), font: "Courier New", size: 24 })],
          alignment: AlignmentType.RIGHT,
          spacing: { before: 240, after: 0 },
          indent: { right: convertInchesToTwip(1.0) },
        }));
        break;
    }
  }

  const doc = new Document({
    sections: [{
      properties: {
        page: {
          size: { width: convertInchesToTwip(8.27), height: convertInchesToTwip(11.69) }, // A4
          margin: {
            top: convertInchesToTwip(1), bottom: convertInchesToTwip(1),
            left: convertInchesToTwip(1.5), right: convertInchesToTwip(1),
          },
        },
      },
      children: paragraphs,
    }],
  });

  const buffer = await Packer.toBlob(doc);
  downloadBlob(buffer, `${slugify(title)}.docx`);
}
