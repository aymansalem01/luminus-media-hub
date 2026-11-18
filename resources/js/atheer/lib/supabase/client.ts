// أثير on the web — the "supabase" client talks to the hub.
// Every page imports createClient() from here. It keeps the exact query
// shapes the desktop app used (.from().select/insert/update/delete/upsert/
// eq/neq/ilike/order/limit/single) and sends each one to
// POST /atheer/projects/{id}/data, where the server checks the project,
// the person's role, the table and every column.
import { getBoot } from "@/lib/web/boot";

type Result<T = any> = { data: T; error: { message: string } | null };
type Filter = { col: string; op: "=" | "!=" | "ilike"; val: any };

// One queue for every request, so saves land in the order they were made
// and a read never overtakes an earlier save.
let queue: Promise<unknown> = Promise.resolve();

function showProblem(message: string) {
  const id = "atheer-save-problem";
  let el = document.getElementById(id);
  if (!el) {
    el = document.createElement("div");
    el.id = id;
    el.setAttribute("role", "alert");
    Object.assign(el.style, {
      position: "fixed", insetInline: "16px", bottom: "16px", zIndex: "100000", maxWidth: "560px", marginInline: "auto",
      background: "#ff4b2b", color: "#fff", padding: "10px 16px", borderRadius: "12px", font: "500 13px/1.5 sans-serif",
      boxShadow: "0 8px 30px rgba(0,0,0,.35)",
    });
    document.body.appendChild(el);
  }
  el.textContent = message;
  clearTimeout((el as any)._t);
  (el as any)._t = setTimeout(() => el?.remove(), 8000);
}

async function send<T>(body: Record<string, unknown>, isWrite: boolean): Promise<Result<T>> {
  const boot = getBoot();
  const ar = boot.lang === "ar";
  const json = JSON.stringify(body);
  try {
    const res = await fetch(boot.dataUrl, {
      method: "POST",
      credentials: "same-origin",
      // keepalive lets a last save finish while the tab closes (browsers allow it for small bodies only)
      keepalive: isWrite && json.length < 60000,
      headers: { "Content-Type": "application/json", Accept: "application/json", "X-CSRF-TOKEN": boot.csrf, "X-Requested-With": "XMLHttpRequest" },
      body: json,
    });
    let out: any = null;
    try { out = await res.json(); } catch { /* not JSON */ }
    if (res.ok && out) return out as Result<T>;

    const message: string =
      out?.error?.message ??
      (res.status === 403 ? (ar ? "لا يمكنك تعديل هذا المشروع." : "You can't change this project.")
        : res.status === 419 || res.status === 401 ? (ar ? "انتهت الجلسة. أعد تحميل الصفحة وسجّل الدخول." : "Your session has ended. Reload the page and sign in.")
        : res.status === 413 ? (ar ? "هذا الحفظ أكبر من المسموح." : "This save is too large.")
        : (ar ? "تعذّر الحفظ. حاول مجدداً." : "Could not save. Please try again."));
    if (isWrite) showProblem(message);
    return { data: (body.single ? null : []) as T, error: { message } };
  } catch {
    const message = ar ? "لا يوجد اتصال بالخادم. لم يُحفظ آخر تعديل." : "No connection to the server. Your last change was not saved.";
    if (isWrite) showProblem(message);
    return { data: (body.single ? null : []) as T, error: { message } };
  }
}

class QueryBuilder<T = any> implements PromiseLike<Result<T>> {
  private filters: Filter[] = [];
  private _select: string | null = null;
  private _order: { col: string; asc: boolean } | null = null;
  private _limit: number | null = null;
  private _single = false;
  private mode: "select" | "insert" | "update" | "delete" | "upsert" = "select";
  private payload: any = null;
  private conflict: string[] = [];
  private returning = false;
  private promise: Promise<Result<T>> | null = null;

  constructor(private table: string) {}

  select(cols = "*") {
    if (this.mode === "select") this._select = cols;
    else this.returning = true;
    return this;
  }
  eq(col: string, val: any) { this.filters.push({ col, op: "=", val }); return this; }
  neq(col: string, val: any) { this.filters.push({ col, op: "!=", val }); return this; }
  ilike(col: string, val: any) { this.filters.push({ col, op: "ilike", val }); return this; }
  order(col: string, opts?: { ascending?: boolean }) { this._order = { col, asc: opts?.ascending !== false }; return this; }
  limit(n: number) { this._limit = n; return this; }
  single() { this._single = true; return this; }
  maybeSingle() { this._single = true; return this; }

  // Writes start by themselves (a fire-and-forget save must still happen);
  // any chained .eq()/.select() is applied first because this waits a microtask.
  private autorun() { queueMicrotask(() => { this.run(); }); }
  insert(rows: any) { this.mode = "insert"; this.payload = rows; this.autorun(); return this; }
  update(obj: any) { this.mode = "update"; this.payload = obj; this.autorun(); return this; }
  delete() { this.mode = "delete"; this.autorun(); return this; }
  upsert(rows: any, opts?: { onConflict?: string }) {
    this.mode = "upsert"; this.payload = rows;
    this.conflict = opts?.onConflict ? opts.onConflict.split(",").map((s) => s.trim()) : [];
    this.autorun();
    return this;
  }

  private run(): Promise<Result<T>> {
    if (this.promise) return this.promise;
    const isWrite = this.mode !== "select";
    if (isWrite && !getBoot().canEdit) {
      // Read-only (Viewer, lecturer, ended access): never even ask, and say so.
      const message = getBoot().lang === "ar" ? "هذا المشروع للقراءة فقط بالنسبة لك." : "This project is read-only for you.";
      showProblem(message);
      this.promise = Promise.resolve({ data: (this._single ? null : []) as T, error: { message } });
      return this.promise;
    }
    const body = {
      table: this.table, mode: this.mode, filters: this.filters, order: this._order, limit: this._limit,
      single: this._single, returning: this.returning, select: this._select, payload: this.payload, on_conflict: this.conflict,
    };
    const p = queue.then(() => send<T>(body, isWrite));
    queue = p.catch(() => undefined);
    this.promise = p;
    return p;
  }

  then<R1 = Result<T>, R2 = never>(
    onfulfilled?: ((v: Result<T>) => R1 | PromiseLike<R1>) | null,
    onrejected?: ((reason: any) => R2 | PromiseLike<R2>) | null,
  ): PromiseLike<R1 | R2> {
    return this.run().then(onfulfilled, onrejected);
  }
}

const client = {
  from(table: string) { return new QueryBuilder(table); },
  rpc(_name: string, _args?: any) { return Promise.resolve({ data: null, error: null }) as any; },
  auth: {
    async getUser() { return { data: { user: { id: "me" } }, error: null }; },
    async signOut() { return { error: null }; },
  },
};

export function createClient() {
  return client;
}
