import type { Block, BlockType } from "@/components/screenplay/ScreenplayEditor";

function uid() {
  return typeof crypto !== "undefined"
    ? crypto.randomUUID()
    : Math.random().toString(36).slice(2);
}

// ─── Regexes ──────────────────────────────────────────────────────────────────

const SCENE_HEADING_RE  = /^(\d+\s+)?(INT\.|EXT\.|INT\/EXT\.|I\/E\.|داخلي|خارجي|داخلي\/خارجي)\s*.+/i;
const TRANSITION_RE     = /^(FADE\s+IN[:.]*|FADE\s+OUT[:.]*|FADE\s+TO[:.]*|CUT\s+TO[:.]*|SMASH\s+CUT[:.]*|MATCH\s+CUT[:.]*|JUMP\s+CUT[:.]*|DISSOLVE\s+TO[:.]*|WIPE\s+TO[:.]*|IRIS\s+IN[:.]*|IRIS\s+OUT[:.]*|BACK\s+TO[:.]*|INTERCUT[:.]*)\s*$/i;
const PARENTHETICAL_RE  = /^\s*\(.*\)\s*$/;
const PAGE_NUMBER_RE    = /^\d+\.?\s*$/;

// Character name: ALL CAPS base, optionally followed by (cont'd), (V.O.), (O.S.), etc.
// e.g. JUDE, DR.NASSER, JUDE (CONT'D), LINA (V.O.)
const CHARACTER_BASE_RE = /^[A-Z][A-Z0-9 '\-\.\/]{0,39}(\s*\([^)]{1,20}\))?$/;

function isCharacterName(line: string): boolean {
  if (!CHARACTER_BASE_RE.test(line)) return false;
  if (line.length > 50) return false;
  // Must have at least one uppercase letter and no more than 5 words in the base part
  const base = line.replace(/\s*\(.*\)/, "").trim();
  const words = base.split(/\s+/);
  if (words.length > 5) return false;
  // Must be predominantly uppercase (allows dots, numbers)
  const letters = base.replace(/[^a-zA-Z]/g, "");
  const upperCount = (letters.match(/[A-Z]/g) ?? []).length;
  return letters.length === 0 || upperCount / letters.length >= 0.8;
}

// ─── Indentation helpers ──────────────────────────────────────────────────────

function leadingSpaces(line: string): number {
  return line.length - line.trimStart().length;
}

// ─── Core text → blocks ───────────────────────────────────────────────────────
/**
 * Converts raw screenplay text (from TXT, PDF, or DOCX extraction) into Block[].
 *
 * Handles two main patterns:
 *  1. FadeIn / Highland TXT export — uses consistent indentation
 *  2. Generic plain text — uses keyword/caps detection
 */
export function parseScreenplayText(raw: string): Block[] {
  // Normalise line endings
  const lines = raw.replace(/\r\n/g, "\n").replace(/\r/g, "\n").split("\n");

  // ── Analyse indentation distribution to calibrate thresholds ──────────────
  const indents = lines
    .filter((l) => l.trim().length > 0)
    .map(leadingSpaces);

  const maxIndent  = Math.max(...indents, 0);
  const noIndentData = maxIndent <= 4; // PDF stripped indentation
  const charThreshold  = maxIndent > 10 ? Math.round(maxIndent * 0.55) : 18;
  const dialogThreshold = maxIndent > 10 ? Math.round(maxIndent * 0.25) : 8;
  const parenThreshold  = maxIndent > 10 ? Math.round(maxIndent * 0.35) : 12;

  const blocks: Block[] = [];
  let prevType: BlockType = "action";

  for (let i = 0; i < lines.length; i++) {
    const raw_line = lines[i];
    const line     = raw_line.trimEnd();
    const trimmed  = line.trim();

    // Skip blank lines and bare page numbers
    if (!trimmed) continue;
    if (PAGE_NUMBER_RE.test(trimmed)) continue;

    const indent = leadingSpaces(line);
    const type   = detectType(trimmed, indent, prevType, charThreshold, dialogThreshold, parenThreshold, noIndentData);

    blocks.push({ id: uid(), type, text: trimmed });

    prevType = type;
  }

  return blocks.length > 0 ? blocks : [{ id: uid(), type: "action", text: "" }];
}

function detectType(
  line: string,
  indent: number,
  prev: BlockType,
  charThreshold: number,
  dialogThreshold: number,
  parenThreshold: number,
  noIndentData: boolean,
): BlockType {

  // 1. Skip bare page numbers (e.g. "4." or "12")
  if (PAGE_NUMBER_RE.test(line)) return "action"; // will be filtered later

  // 2. Transition keywords — always win
  if (TRANSITION_RE.test(line)) return "transition";

  // 3. Scene heading — INT. / EXT. prefix
  if (SCENE_HEADING_RE.test(line)) return "scene_heading";

  // 4. Parenthetical
  if (PARENTHETICAL_RE.test(line)) return "parenthetical";

  // 5. When indentation IS available, use it
  if (!noIndentData) {
    // High indent + caps → character
    if (indent >= charThreshold && isCharacterName(line)) return "character";
    // Medium indent after character/parenthetical → dialogue
    if (indent >= dialogThreshold && (prev === "character" || prev === "dialogue" || prev === "parenthetical")) {
      return "dialogue";
    }
  }

  // 6. Caps-based fallback (works even when PDF strips indentation)
  if (isCharacterName(line)) {
    // If previous was dialogue/action and this is caps → new character
    return "character";
  }

  // 7. Context-based: after character or parenthetical → dialogue
  if (prev === "character" || prev === "parenthetical") {
    return "dialogue";
  }

  // 8. After dialogue, short lines that continue speech → still dialogue
  if (prev === "dialogue" && line.length < 120 && !SCENE_HEADING_RE.test(line)) {
    return "dialogue";
  }

  // 9. Everything else → action
  return "action";
}

// ─── PDF extraction ───────────────────────────────────────────────────────────
// pdfjs worker via a blob module-worker: fetching the code ourselves and spawning
// the Worker directly sidesteps every workerSrc failure mode (MIME type, path,
// module resolution) that silently hangs getDocument forever.
let pdfWorkerReady = false;
async function getPdfjs() {
  const pdfjsLib = await import("pdfjs-dist");
  if (!pdfWorkerReady) {
    const res = await fetch("/atheer-assets/pdf.worker.min.mjs");
    if (!res.ok) throw new Error(`PDF engine missing (worker ${res.status})`);
    const code = await res.text();
    const url = URL.createObjectURL(new Blob([code], { type: "text/javascript" }));
    (pdfjsLib.GlobalWorkerOptions as any).workerPort = new Worker(url, { type: "module" });
    pdfWorkerReady = true;
  }
  return pdfjsLib;
}

// hard timeout so a wedged engine surfaces as an error instead of spinning forever
function withTimeout<T>(p: Promise<T>, ms: number, what: string): Promise<T> {
  return Promise.race([
    p,
    new Promise<T>((_, rej) => setTimeout(() => rej(new Error(`${what} timed out. Try a different PDF or a .txt/.docx export.`)), ms)),
  ]);
}

export async function extractTextFromPDF(file: File): Promise<string> {
  const pdfjsLib = await withTimeout(getPdfjs(), 20000, "PDF engine startup");

  const arrayBuffer = await file.arrayBuffer();
  const pdf = await withTimeout(
    pdfjsLib.getDocument({ data: arrayBuffer }).promise,
    60000,
    "Opening the PDF"
  );

  // Extract ALL pages in parallel — the old sequential per-page awaits made big
  // scripts crawl (each page is an independent worker round-trip). Fan out,
  // then join in page order.
  const pageTexts = await withTimeout(Promise.all(
    Array.from({ length: pdf.numPages }, (_, i) => i + 1).map(async (pageNo) => {
      const page = await pdf.getPage(pageNo);
      const content = await page.getTextContent();

      // Reconstruct lines by grouping items with similar Y coordinates
      type Item = { str: string; x: number; y: number };
      const items: Item[] = (content.items as any[])
        .filter((it) => it.str)
        .map((it) => ({
          str: it.str as string,
          x: Math.round(it.transform[4]),
          y: Math.round(it.transform[5]),
        }));

      // Group by Y (same line)
      const lineMap = new Map<number, Item[]>();
      for (const item of items) {
        const key = item.y;
        if (!lineMap.has(key)) lineMap.set(key, []);
        lineMap.get(key)!.push(item);
      }

      // Sort lines top→bottom (PDF Y axis is inverted)
      let pageText = "";
      const sortedYs = Array.from(lineMap.keys()).sort((a, b) => b - a);
      for (const y of sortedYs) {
        const raw = lineMap.get(y)!;
        const combined = raw.map(it => it.str).join("");

        // Detect Arabic / RTL content
        const isArabic = /[؀-ۿݐ-ݿﭐ-﷿ﹰ-﻿]/.test(combined);

        let lineItems: Item[];
        if (isArabic) {
          // RTL: sort right-to-left (highest X first)
          lineItems = raw.sort((a, b) => b.x - a.x);
        } else {
          lineItems = raw.sort((a, b) => a.x - b.x);
        }

        // For LTR: indent based on X position. For RTL: no artificial indent
        let indent = "";
        if (!isArabic) {
          const minX = Math.min(...lineItems.map((it) => it.x));
          const indentSpaces = Math.round((lineItems[0].x - minX) / 6);
          indent = " ".repeat(Math.max(0, indentSpaces));
        }

        pageText += indent + lineItems.map((it) => it.str).join("") + "\n";
      }
      return pageText + "\n";
    })
  ), 90000, "Reading PDF pages");

  return pageTexts.join("");
}

// ─── DOCX extraction ──────────────────────────────────────────────────────────
export async function extractTextFromDOCX(file: File): Promise<string> {
  const mammoth = await import("mammoth");
  const arrayBuffer = await file.arrayBuffer();
  const result = await mammoth.extractRawText({ arrayBuffer });
  return result.value;
}

// ─── TXT extraction ───────────────────────────────────────────────────────────
export async function extractTextFromTXT(file: File): Promise<string> {
  return new Promise((resolve, reject) => {
    const reader = new FileReader();
    reader.onload = (e) => resolve(e.target?.result as string ?? "");
    reader.onerror = reject;
    reader.readAsText(file, "utf-8");
  });
}

// ─── Unified import ───────────────────────────────────────────────────────────
export async function importScreenplay(file: File): Promise<Block[]> {
  const ext = file.name.split(".").pop()?.toLowerCase() ?? "";

  let text = "";
  if (ext === "pdf") {
    text = await extractTextFromPDF(file);
  } else if (ext === "docx" || ext === "doc") {
    text = await extractTextFromDOCX(file);
  } else {
    text = await extractTextFromTXT(file);
  }

  return parseScreenplayText(text);
}
