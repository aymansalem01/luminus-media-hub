import * as XLSX from "xlsx";
import { CAT_MAP } from "@/lib/breakdown";

type El = { id: string; category: string; name: string; custom_label?: string | null };
type Tag = { id: string; element_id: string; scene_id: string | null; quote: string };
type Scene = { id: string; text: string; index: number };

function slug(title: string) {
  return title.replace(/[^a-zA-Z0-9؀-ۿ]+/g, "_").replace(/^_|_$/g, "") || "breakdown";
}

function catLabel(e: El) {
  return e.category === "custom"
    ? (e.custom_label?.trim() || "Other")
    : (CAT_MAP[e.category]?.label ?? e.category);
}

export function exportBreakdown(title: string, elements: El[], tags: Tag[], scenes: Scene[]) {
  const sceneNum: Record<string, number> = {};
  scenes.forEach((s) => { sceneNum[s.id] = s.index + 1; });
  const elMap = Object.fromEntries(elements.map((e) => [e.id, e]));

  // ── Sheet 1: By Element ──
  const byElement = elements
    .map((e) => {
      const nums = Array.from(new Set(
        tags.filter((t) => t.element_id === e.id && t.scene_id)
          .map((t) => sceneNum[t.scene_id!]).filter((n): n is number => n != null)
      )).sort((a, b) => a - b);
      return {
        Category: catLabel(e),
        Element: e.name,
        Scenes: nums.join(", "),
        "Scene Count": nums.length,
      };
    })
    .sort((a, b) => a.Category.localeCompare(b.Category) || a.Element.localeCompare(b.Element));

  // ── Sheet 2: By Scene ──
  const byScene: Record<string, string | number>[] = [];
  scenes.forEach((s) => {
    tags.filter((t) => t.scene_id === s.id).forEach((t) => {
      const e = elMap[t.element_id];
      if (!e) return;
      byScene.push({
        "Scene #": s.index + 1,
        Heading: s.text,
        Category: catLabel(e),
        Element: e.name,
      });
    });
  });

  const wb = XLSX.utils.book_new();

  const ws1 = XLSX.utils.json_to_sheet(byElement.length ? byElement : [{ Category: "", Element: "", Scenes: "", "Scene Count": "" }]);
  ws1["!cols"] = [{ wch: 16 }, { wch: 30 }, { wch: 26 }, { wch: 12 }];
  XLSX.utils.book_append_sheet(wb, ws1, "By Element");

  const ws2 = XLSX.utils.json_to_sheet(byScene.length ? byScene : [{ "Scene #": "", Heading: "", Category: "", Element: "" }]);
  ws2["!cols"] = [{ wch: 8 }, { wch: 38 }, { wch: 16 }, { wch: 30 }];
  XLSX.utils.book_append_sheet(wb, ws2, "By Scene");

  XLSX.writeFile(wb, `${slug(title)}_breakdown.xlsx`);
}
