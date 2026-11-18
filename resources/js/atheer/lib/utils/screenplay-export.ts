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
// Latin text uses Courier, as screenplays always have. Any line with Arabic uses
// Amiri (SIL Open Font License, /atheer-assets/fonts), with the PDF library's
// own Arabic shaping (joined letters) and right-to-left ordering. A script that
// is mostly Arabic gets the mirrored layout the print view uses.

const ARABIC = /[؀-ۿݐ-ݿࢠ-ࣿﭐ-﷿ﹰ-﻿]/;
const hasArabic = (s: string) => ARABIC.test(s);

let amiriCache: Promise<{ regular: string; bold: string }> | null = null;

/** The Amiri font files as base64, fetched once and only when a PDF needs them. */
function loadAmiri() {
  if (!amiriCache) {
    const get = async (file: string) => {
      const res = await fetch(`${window.location.origin}/atheer-assets/fonts/${file}`);
      if (!res.ok) throw new Error(`Font ${file} could not be loaded`);
      const bytes = new Uint8Array(await res.arrayBuffer());
      let binary = "";
      for (let i = 0; i < bytes.length; i += 0x8000) binary += String.fromCharCode(...bytes.subarray(i, i + 0x8000));
      return btoa(binary);
    };
    amiriCache = Promise.all([get("Amiri-Regular.ttf"), get("Amiri-Bold.ttf")]).then(([regular, bold]) => ({ regular, bold }));
    amiriCache.catch(() => { amiriCache = null; });
  }
  return amiriCache;
}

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
  const centerX  = marginL + textW / 2;

  const fontSize = 12;
  const lineH    = 6.35; // 12pt line height in mm (1pt = 0.353mm, ×1.5)

  const allText = [title, tp.screenplay_title ?? "", tp.authors ?? "", ...blocks.map((b) => b.text)].join("\n");
  const needsArabic = hasArabic(allText);
  if (needsArabic) {
    const amiri = await loadAmiri();
    doc.addFileToVFS("Amiri-Regular.ttf", amiri.regular);
    doc.addFont("Amiri-Regular.ttf", "Amiri", "normal");
    doc.addFileToVFS("Amiri-Bold.ttf", amiri.bold);
    doc.addFont("Amiri-Bold.ttf", "Amiri", "bold");
  }

  // Mostly Arabic → right-to-left page layout, like the print view.
  const textBlocks = blocks.filter((b) => b.text.trim());
  const rtl = textBlocks.length > 0 && textBlocks.filter((b) => hasArabic(b.text)).length * 2 >= textBlocks.length;

  /** Pick the font for this text: Amiri for Arabic, Courier otherwise. */
  function useFont(text: string | string[], bold = false) {
    const s = Array.isArray(text) ? text.join(" ") : text;
    doc.setFont(hasArabic(s) ? "Amiri" : "courier", bold ? "bold" : "normal");
  }

  /** Draw text; Arabic lines are reordered right-to-left by the PDF library. */
  function put(text: string | string[], x: number, yPos: number, align: "left" | "right" | "center", bold = false) {
    useFont(text, bold);
    const s = Array.isArray(text) ? text.join(" ") : text;
    const opts: Record<string, unknown> = { align };
    if (hasArabic(s)) Object.assign(opts, { isInputVisual: false, isOutputVisual: true, isInputRtl: true, isOutputRtl: false });
    doc.text(text, x, yPos, opts);
  }

  /** Wrap text to a width, measuring with the font it will be drawn in. */
  function wrap(text: string, width: number, bold = false): string[] {
    useFont(text, bold);
    return doc.splitTextToSize(text, width);
  }

  doc.setFont("courier", "normal");
  doc.setFontSize(fontSize);

  let y = marginT;
  let pageNum = 1;

  // Page number helper
  function addPageNumber() {
    doc.setFontSize(10);
    doc.setFont("courier", "normal");
    if (rtl) doc.text(`${pageNum}.`, marginL, marginT - 8, { align: "left" });
    else doc.text(`${pageNum}.`, pageW - marginR, marginT - 8, { align: "right" });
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
  doc.setFontSize(14);
  put((tp.screenplay_title || title || "Untitled").toUpperCase(), cx, ty, "center", true);
  doc.setFontSize(fontSize);
  put(rtl ? "تأليف" : "Written by", cx, ty + 14, "center");
  if (tp.authors) put(tp.authors, cx, ty + 22, "center");
  const bottomLines = [tp.copyright, tp.draft_info, tp.contact_info].filter(Boolean) as string[];
  bottomLines.forEach((l, i) => {
    const yy = pageH - marginB - (bottomLines.length - i) * lineH;
    if (rtl) put(l, pageW - marginR, yy, "right");
    else put(l, marginL, yy, "left");
  });

  // ── Script starts on its own page, numbered from 1 ──
  doc.addPage();
  pageNum = 1;
  y = marginT;
  addPageNumber();

  // Where each element goes. Right-to-left mirrors the page: headings and
  // action hang from the right margin; names, dialogue and directions are centred.
  const startX = rtl ? pageW - marginR : marginL;
  const startAlign = rtl ? "right" : "left";

  for (const block of blocks) {
    if (!block.text.trim()) continue;

    switch (block.type) {

      case "scene_heading": {
        checkPage(lineH * 2);
        y += lineH * 0.8;
        const wrapped = wrap(block.text.toUpperCase(), textW, true);
        checkPage(wrapped.length * lineH);
        put(wrapped, startX, y, startAlign, true);
        y += wrapped.length * lineH;
        break;
      }

      case "action": {
        y += lineH * 0.5;
        const wrapped = wrap(block.text, textW);
        checkPage(wrapped.length * lineH);
        put(wrapped, startX, y, startAlign);
        y += wrapped.length * lineH;
        break;
      }

      case "character": {
        y += lineH * 1.2;
        checkPage(lineH);
        if (rtl) put(block.text, centerX, y, "center", true);
        // Character name at ~3.7 inches from left
        else put(block.text.toUpperCase(), marginL + textW * 0.37, y, "left", true);
        y += lineH;
        break;
      }

      case "dialogue": {
        const dialogueW = textW * 0.65;
        const wrapped = wrap(block.text, dialogueW);
        checkPage(wrapped.length * lineH);
        if (rtl) put(wrapped, centerX, y, "center");
        else put(wrapped, marginL + textW * 0.12, y, "left");
        y += wrapped.length * lineH;
        break;
      }

      case "parenthetical": {
        const parenW = textW * 0.5;
        const wrapped = wrap(block.text, parenW);
        checkPage(wrapped.length * lineH);
        if (rtl) put(wrapped, centerX, y, "center");
        else put(wrapped, marginL + textW * 0.22, y, "left");
        y += wrapped.length * lineH;
        break;
      }

      case "transition": {
        y += lineH * 0.8;
        checkPage(lineH);
        if (rtl) put(block.text, marginL, y, "left");
        else put(block.text.toUpperCase(), pageW - marginR, y, "right");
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
