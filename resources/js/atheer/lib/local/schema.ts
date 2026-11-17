// ── أثير local schema ────────────────────────────────────────────────────────
// Single source of truth: defines every table's columns + types. Used to
// generate SQLite DDL AND to drive the adapter (column lists, JSON columns,
// timestamp defaults). Mirrors the cloud Postgres schema, minus auth/RLS.

export type ColType = "pk" | "text" | "int" | "real" | "bool" | "json" | "ts" | "created" | "updated";

export const TABLES: Record<string, Record<string, ColType>> = {
  majarra_projects: {
    id: "pk", owner_id: "text", title: "text", logline: "text", genre: "text",
    status: "text", shoot_days: "int", shoot_start: "text", shoot_end: "text",
    cover_url: "text", title_page: "json", created_at: "created", updated_at: "updated",
  },
  majarra_screenplay: {
    id: "pk", project_id: "text", blocks: "json", locked: "bool", locked_at: "ts",
    updated_at: "updated",
  },
  majarra_screenplay_notes: {
    id: "pk", project_id: "text", quote: "text", body: "text", block_id: "text",
    start_offset: "int", end_offset: "int", created_at: "created",
  },
  majarra_elements: {
    id: "pk", project_id: "text", category: "text", name: "text",
    cast_member_id: "text", image_url: "text", description: "text",
    casting_status: "text", gallery: "json", custom_label: "text", created_at: "created",
  },
  majarra_element_tags: {
    id: "pk", project_id: "text", element_id: "text", block_id: "text",
    scene_id: "text", quote: "text", start_offset: "int", end_offset: "int",
    created_at: "created",
  },
  majarra_crew: {
    id: "pk", project_id: "text", name: "text", name_ar: "text", role: "text",
    department: "text", email: "text", phone: "text", status: "text",
    emergency_contact: "text", notes: "text", created_at: "created",
  },
  majarra_shoot_days: {
    id: "pk", project_id: "text", day_number: "int", shoot_date: "text",
    location: "text", location_address: "text", parking: "text",
    general_call: "text", estimated_hours: "real", notes: "text", created_at: "created",
  },
  majarra_strips: {
    id: "pk", project_id: "text", shoot_day_id: "text", scene_id: "text",
    sort_order: "int", created_at: "created",
  },
  majarra_script_versions: {
    id: "pk", project_id: "text", label: "text", blocks: "json", is_lock: "bool",
    color: "text", created_at: "created",
  },
  majarra_budget: {
    id: "pk", project_id: "text", name: "text", department: "text",
    above_below: "text", estimated: "real", actual: "real", created_at: "created",
  },
  majarra_shots: {
    id: "pk", project_id: "text", scene_id: "text", shot_number: "text",
    description: "text", shot_type: "text", lens: "text", movement: "text",
    angle: "text", status: "text", characters: "json", notes: "text", created_at: "created",
  },
  majarra_call_sheets: {
    id: "pk", project_id: "text", schedule_day_id: "text", title: "text",
    general_call: "text", location: "text", weather: "text", notes: "text",
    published: "bool", created_at: "created",
  },
  majarra_scratchpad: {
    // content = free-writing text, sketch = the drawing canvas as a PNG data URL
    id: "pk", project_id: "text", content: "text", sketch: "text", updated_at: "updated",
  },
  // Floor plan: one top-down plan per scene (cameras, lights, actors, set pieces)
  majarra_floorplans: {
    id: "pk", project_id: "text", scene_id: "text", items: "json", updated_at: "updated",
  },
  // Storyboard: a frame = re-editable 3D setup (scene_3d) + its rendered PNG (image).
  // scene_id = screenplay block id (same convention as shots); shot_id optional link.
  majarra_storyboard_frames: {
    id: "pk", project_id: "text", scene_id: "text", shot_id: "text",
    image: "text", scene_3d: "json", caption: "text", lens: "text",
    sort_order: "int", created_at: "created", updated_at: "updated",
  },
  // legacy / sharing — kept for compatibility (harmless offline)
  majarra_scenes: {
    id: "pk", project_id: "text", scene_number: "text", heading: "text",
    synopsis: "text", location: "text", int_ext: "text", day_night: "text",
    page_count: "real", status: "text", cast_ids: "json", notes: "text",
    sort_order: "int", created_at: "created",
  },
  majarra_project_members: {
    id: "pk", project_id: "text", user_id: "text", email: "text", role: "text",
    name: "text", department: "text", created_at: "created",
  },
};

// Unique constraints (one row per project for these)
const UNIQUE: Record<string, string[]> = {
  majarra_screenplay: ["project_id"],
  majarra_scratchpad: ["project_id"],
  majarra_floorplans: ["project_id", "scene_id"], // one plan per scene
};

function sqlType(t: ColType): string {
  switch (t) {
    case "int": case "bool": return "INTEGER";
    case "real": return "REAL";
    default: return "TEXT"; // pk, text, json, ts, created, updated
  }
}

export function ddl(): string {
  const stmts: string[] = ["PRAGMA journal_mode=WAL;", "PRAGMA foreign_keys=ON;"];
  for (const [table, cols] of Object.entries(TABLES)) {
    const lines: string[] = [];
    for (const [col, type] of Object.entries(cols)) {
      let line = `  "${col}" ${sqlType(type)}`;
      if (type === "pk") line += " PRIMARY KEY";
      lines.push(line);
    }
    const uniq = UNIQUE[table];
    if (uniq) lines.push(`  UNIQUE (${uniq.map((c) => `"${c}"`).join(", ")})`);
    stmts.push(`CREATE TABLE IF NOT EXISTS "${table}" (\n${lines.join(",\n")}\n);`);
  }
  return stmts.join("\n");
}

// Derived metadata for the adapter
export const COLUMNS: Record<string, string[]> = Object.fromEntries(
  Object.entries(TABLES).map(([t, cols]) => [t, Object.keys(cols)])
);
export const JSON_COLS: Record<string, Set<string>> = Object.fromEntries(
  Object.entries(TABLES).map(([t, cols]) => [t, new Set(Object.keys(cols).filter((c) => cols[c] === "json"))])
);
export const BOOL_COLS: Record<string, Set<string>> = Object.fromEntries(
  Object.entries(TABLES).map(([t, cols]) => [t, new Set(Object.keys(cols).filter((c) => cols[c] === "bool"))])
);
export function metaOf(table: string) {
  const cols = TABLES[table] || {};
  return {
    columns: Object.keys(cols),
    json: JSON_COLS[table] ?? new Set<string>(),
    bool: BOOL_COLS[table] ?? new Set<string>(),
    hasCreated: Object.values(cols).includes("created"),
    hasUpdated: Object.values(cols).includes("updated"),
    pk: Object.keys(cols).find((c) => cols[c] === "pk") ?? "id",
  };
}

// Embedded relationship resolution (PostgREST-style `table(cols)` selects)
export const EMBED: Record<string, Record<string, { kind: "one" | "count"; fk: string; ref: string }>> = {
  majarra_element_tags: { majarra_elements: { kind: "one", fk: "element_id", ref: "id" } },
  majarra_projects:     { majarra_project_members: { kind: "count", fk: "id", ref: "project_id" } },
};
