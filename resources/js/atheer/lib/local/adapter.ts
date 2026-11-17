// ── أثير local data adapter ──────────────────────────────────────────────────
// Drop-in replacement for the supabase-js client, implementing the exact query
// subset the app uses (.from().select/insert/update/delete/upsert/eq/neq/ilike/
// order/limit/single/rpc) against a local SQLite database via an injected executor.

import { metaOf, EMBED } from "./schema";

export type Executor = {
  all: (sql: string, params: any[]) => any[];
  run: (sql: string, params: any[]) => { changes: number };
};

type Result<T = any> = { data: T; error: { message: string } | null };

function uid() {
  return typeof crypto !== "undefined" && crypto.randomUUID
    ? crypto.randomUUID() : Math.random().toString(36).slice(2) + Date.now().toString(36);
}
const nowISO = () => new Date().toISOString();

// Encode a JS value for a column when writing
function encodeVal(table: string, col: string, val: any): any {
  const m = metaOf(table);
  if (val === undefined) return undefined;
  if (val === null) return null;
  if (m.json.has(col)) return JSON.stringify(val);
  if (m.bool.has(col)) return val ? 1 : 0;
  return val;
}
// Decode a row read from SQLite back into JS shapes
function decodeRow(table: string, row: any): any {
  if (!row) return row;
  const m = metaOf(table);
  const out: any = {};
  for (const k of Object.keys(row)) {
    let v = row[k];
    if (v !== null && m.json.has(k)) { try { v = JSON.parse(v); } catch { /* leave */ } }
    else if (m.bool.has(k)) v = v === 1 || v === true;
    out[k] = v;
  }
  return out;
}

type Filter = { col: string; op: string; val: any };

class QueryBuilder<T = any> implements PromiseLike<Result<T>> {
  private filters: Filter[] = [];
  private _select: string | null = null;
  private _order: { col: string; asc: boolean } | null = null;
  private _limit: number | null = null;
  private _single = false;
  private mode: "select" | "insert" | "update" | "delete" | "upsert" = "select";
  private payload: any = null;
  private conflictCols: string[] = [];
  private returning = false; // whether a write should return rows (.select() chained)

  constructor(private exec: Executor, private table: string) {}

  // ── query shaping ──
  select(cols = "*") {
    if (this.mode === "select") this._select = cols;
    else this.returning = true; // insert/update/upsert + .select()
    return this;
  }
  eq(col: string, val: any)   { this.filters.push({ col, op: "=", val }); return this; }
  neq(col: string, val: any)  { this.filters.push({ col, op: "!=", val }); return this; }
  ilike(col: string, val: any){ this.filters.push({ col, op: "ilike", val }); return this; }
  order(col: string, opts?: { ascending?: boolean }) { this._order = { col, asc: opts?.ascending !== false }; return this; }
  limit(n: number) { this._limit = n; return this; }
  single() { this._single = true; return this; }
  maybeSingle() { this._single = true; return this; }

  // ── mutations ──
  // IMPORTANT: writes must never depend on someone awaiting them. This builder is
  // lazy (it runs inside then()), so a fire-and-forget `.upsert(...)` used to
  // silently do NOTHING — a whole class of data loss. Every mutation now
  // self-schedules on the microtask queue: any chained .select()/.single() is
  // applied synchronously before it fires, and awaiting still returns the
  // same (cached) result.
  private ran = false;
  private cached: Result<T> | null = null;

  private run(): Result<T> {
    if (!this.ran) { this.ran = true; this.cached = this.execute(); }
    return this.cached as Result<T>;
  }
  private autorun() { queueMicrotask(() => { try { this.run(); } catch {} }); }

  insert(rows: any | any[]) { this.mode = "insert"; this.payload = rows; this.autorun(); return this; }
  update(obj: any)          { this.mode = "update"; this.payload = obj;  this.autorun(); return this; }
  delete()                  { this.mode = "delete"; this.autorun(); return this; }
  upsert(rows: any | any[], opts?: { onConflict?: string }) {
    this.mode = "upsert"; this.payload = rows;
    this.conflictCols = opts?.onConflict ? opts.onConflict.split(",").map((s) => s.trim()) : [];
    this.autorun();
    return this;
  }

  // ── WHERE builder ──
  private where(): { sql: string; params: any[] } {
    if (!this.filters.length) return { sql: "", params: [] };
    const parts: string[] = [], params: any[] = [];
    for (const f of this.filters) {
      if (f.op === "ilike") { parts.push(`"${f.col}" LIKE ? COLLATE NOCASE`); params.push(String(f.val)); }
      else { parts.push(`"${f.col}" ${f.op} ?`); params.push(f.val); }
    }
    return { sql: " WHERE " + parts.join(" AND "), params };
  }

  // ── parse `select` into base cols + embedded relations ──
  private parseSelect(): { base: string; embeds: string[] } {
    const sel = this._select ?? "*";
    // split top-level commas (ignore commas inside parens)
    const tokens: string[] = []; let depth = 0, cur = "";
    for (const ch of sel) {
      if (ch === "(") depth++; if (ch === ")") depth--;
      if (ch === "," && depth === 0) { tokens.push(cur.trim()); cur = ""; }
      else cur += ch;
    }
    if (cur.trim()) tokens.push(cur.trim());
    const baseCols = tokens.filter((t) => !t.includes("("));
    const embeds = tokens.filter((t) => t.includes("("));
    const base = baseCols.length ? baseCols.map((c) => (c === "*" ? "*" : `"${c}"`)).join(", ") : "*";
    return { base, embeds };
  }

  private attachEmbeds(rows: any[], embeds: string[]) {
    if (!embeds.length) return rows;
    const rel = EMBED[this.table] || {};
    for (const e of embeds) {
      const m = e.match(/^(\w+)\s*\(([^)]*)\)$/);
      if (!m) continue;
      const relTable = m[1];
      const def = rel[relTable];
      if (!def) continue;
      for (const row of rows) {
        if (def.kind === "one") {
          const found = this.exec.all(`SELECT * FROM "${relTable}" WHERE "${def.ref}" = ? LIMIT 1`, [row[def.fk]]);
          row[relTable] = found.length ? decodeRow(relTable, found[0]) : null;
        } else { // count
          const c = this.exec.all(`SELECT COUNT(*) as count FROM "${relTable}" WHERE "${def.ref}" = ?`, [row[def.fk]]);
          row[relTable] = [{ count: c[0]?.count ?? 0 }];
        }
      }
    }
    return rows;
  }

  // ── execute ──
  private execute(): Result<T> {
    try {
      const m = metaOf(this.table);
      if (this.mode === "select") {
        const { base, embeds } = this.parseSelect();
        const w = this.where();
        let sql = `SELECT ${base} FROM "${this.table}"${w.sql}`;
        if (this._order) sql += ` ORDER BY "${this._order.col}" ${this._order.asc ? "ASC" : "DESC"}`;
        if (this._limit != null) sql += ` LIMIT ${this._limit}`;
        let rows = this.exec.all(sql, w.params).map((r) => decodeRow(this.table, r));
        rows = this.attachEmbeds(rows, embeds);
        return { data: (this._single ? (rows[0] ?? null) : rows) as T, error: null };
      }

      if (this.mode === "insert" || this.mode === "upsert") {
        const rows: any[] = Array.isArray(this.payload) ? this.payload : [this.payload];
        const inserted: any[] = [];
        for (const raw of rows) {
          const row = { ...raw };
          if (!row[m.pk]) row[m.pk] = uid();
          if (m.hasCreated && row["created_at"] == null) row["created_at"] = nowISO();
          if (m.hasUpdated) row["updated_at"] = nowISO();
          const cols = Object.keys(row).filter((c) => m.columns.includes(c) && row[c] !== undefined);
          const vals = cols.map((c) => encodeVal(this.table, c, row[c]));
          const ph = cols.map(() => "?").join(", ");
          let sql = `INSERT INTO "${this.table}" (${cols.map((c) => `"${c}"`).join(", ")}) VALUES (${ph})`;
          if (this.mode === "upsert" && this.conflictCols.length) {
            const upd = cols.filter((c) => !this.conflictCols.includes(c))
              .map((c) => `"${c}"=excluded."${c}"`).join(", ");
            sql += ` ON CONFLICT (${this.conflictCols.map((c) => `"${c}"`).join(", ")}) DO UPDATE SET ${upd}`;
          }
          this.exec.run(sql, vals);
          inserted.push(row);
        }
        const data = this.returning ? (this._single ? decodeRow(this.table, inserted[0]) : inserted.map((r) => decodeRow(this.table, r))) : null;
        return { data: data as T, error: null };
      }

      if (this.mode === "update") {
        const row = { ...this.payload };
        if (m.hasUpdated) row["updated_at"] = nowISO();
        const cols = Object.keys(row).filter((c) => m.columns.includes(c) && row[c] !== undefined);
        const setSql = cols.map((c) => `"${c}"=?`).join(", ");
        const setVals = cols.map((c) => encodeVal(this.table, c, row[c]));
        const w = this.where();
        this.exec.run(`UPDATE "${this.table}" SET ${setSql}${w.sql}`, [...setVals, ...w.params]);
        if (this.returning) {
          const sel = this.exec.all(`SELECT * FROM "${this.table}"${w.sql}`, w.params).map((r) => decodeRow(this.table, r));
          return { data: (this._single ? (sel[0] ?? null) : sel) as T, error: null };
        }
        return { data: null as T, error: null };
      }

      if (this.mode === "delete") {
        const w = this.where();
        this.exec.run(`DELETE FROM "${this.table}"${w.sql}`, w.params);
        return { data: null as T, error: null };
      }

      return { data: null as T, error: { message: "unknown mode" } };
    } catch (e: any) {
      return { data: (this._single ? null : []) as T, error: { message: e?.message ?? String(e) } };
    }
  }

  then<R1 = Result<T>, R2 = never>(
    onfulfilled?: ((v: Result<T>) => R1 | PromiseLike<R1>) | null,
    onrejected?: ((reason: any) => R2 | PromiseLike<R2>) | null
  ): PromiseLike<R1 | R2> {
    return Promise.resolve(this.run()).then(onfulfilled, onrejected);
  }
}

export function createLocalClient(exec: Executor) {
  return {
    from(table: string) { return new QueryBuilder(exec, table); },
    rpc(_name: string, _args?: any) {
      // Sharing/claim RPCs are no-ops offline
      return Promise.resolve({ data: null, error: null }) as any;
    },
    auth: {
      async getUser() { return { data: { user: { id: "local", email: "local@atheer.app" } }, error: null }; },
      async signOut() { return { error: null }; },
      async signInWithPassword() { return { data: { user: { id: "local" } }, error: null }; },
    },
  };
}
