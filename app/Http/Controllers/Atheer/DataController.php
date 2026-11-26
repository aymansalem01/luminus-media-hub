<?php

namespace App\Http\Controllers\Atheer;

use App\Http\Controllers\Controller;
use App\Models\Atheer\Project;
use App\Models\Atheer\Record;
use App\Models\User;
use App\Notifications\HubNotice;
use Carbon\CarbonInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The one way ATHEER's editors read and write a project's data. They send
 * the same small query shapes the desktop app used (select / insert /
 * update / upsert / delete with eq, neq and ilike filters); this answers
 * them for ONE project only.
 *
 * Safety: the project comes from the URL and is checked with the policy
 * (view to read, update to write). Tables and columns must be in
 * config/atheer.php. project_id on every row is forced to this project,
 * so no query can reach another project. Saves count towards the owner's
 * storage and stop at the quota.
 */
class DataController extends Controller
{
    private const MODES = ['select', 'insert', 'update', 'delete', 'upsert'];

    /** @var array<int, true> People whose recent save this request replaces. */
    private array $replacedEditors = [];

    public function query(Request $request, Project $project): JsonResponse
    {
        abort_if(strlen((string) $request->getContent()) > config('atheer.max_request_bytes'), 413);

        $q = $request->validate([
            'table' => ['required', 'string', 'max:48'],
            'mode' => ['required', 'in:'.implode(',', self::MODES)],
            'filters' => ['array', 'max:12'],
            'filters.*.col' => ['required', 'string', 'max:48'],
            'filters.*.op' => ['required', 'in:=,!=,ilike'],
            'filters.*.val' => ['nullable'],
            'order' => ['nullable', 'array'],
            'order.col' => ['required_with:order', 'string', 'max:48'],
            'order.asc' => ['boolean'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:5000'],
            'single' => ['boolean'],
            'returning' => ['boolean'],
            'select' => ['nullable', 'string', 'max:500'],
            'payload' => ['nullable'],
            'on_conflict' => ['array', 'max:4'],
            'on_conflict.*' => ['string', 'max:48'],
        ]);

        Gate::authorize($q['mode'] === 'select' ? 'view' : 'update', $project);

        foreach ($q['filters'] ?? [] as $filter) {
            abort_unless(! isset($filter['val']) || is_scalar($filter['val']), 422);
        }

        $this->replacedEditors = [];

        try {
            $data = $q['table'] === 'majarra_projects'
                ? $this->projectRow($project, $q)
                : $this->records($project, $q);
        } catch (RuntimeException $e) {
            $this->replacedEditors = [];

            return response()->json(['data' => ($q['single'] ?? false) ? null : [], 'error' => ['message' => $e->getMessage()]], 422);
        }

        $this->warnReplacedEditors($project);

        return response()->json(['data' => $data, 'error' => null]);
    }

    // ── The project row itself ───────────────────────────────────────────

    private function projectRow(Project $project, array $q): mixed
    {
        $row = $this->projectAsRow($project);

        if ($q['mode'] === 'select') {
            $rows = collect([$row])->filter(fn ($r) => $this->matches($r, $q['filters'] ?? [], config('atheer.project_columns'), $project));

            return $this->shape($rows, $q);
        }

        if ($q['mode'] !== 'update' || ! is_array($q['payload'] ?? null)) {
            throw new RuntimeException(__('This change is not allowed.'));
        }
        $changes = Arr::only($q['payload'], config('atheer.project_editable'));
        $this->noteReplacedEditor($project->updated_by, $project->updated_at);
        $project->fill($changes);
        $project->updated_by = auth()->id();
        $project->save();

        return ($q['returning'] ?? false) ? $this->shape(collect([$this->projectAsRow($project->fresh())]), $q) : null;
    }

    /** @return array<string, mixed> */
    private function projectAsRow(Project $project): array
    {
        return [
            ...$project->only(['id', 'owner_id', 'title', 'logline', 'genre', 'status', 'shoot_days', 'shoot_start', 'shoot_end']),
            // Always an object, as in the desktop app ({} until the writer fills it in).
            'title_page' => $project->title_page ?: new \stdClass,
            'created_at' => $project->created_at?->toIso8601String(),
            'updated_at' => $project->updated_at?->toIso8601String(),
            // The desktop app asks for the member count this way.
            'majarra_project_members' => [['count' => $project->members()->count()]],
        ];
    }

    // ── Project records ──────────────────────────────────────────────────

    private function records(Project $project, array $q): mixed
    {
        $table = $q['table'];
        $columns = config("atheer.tables.$table");
        if (! $columns) {
            throw new RuntimeException(__('Unknown data table.'));
        }
        $cols = array_keys($columns);

        foreach ([...array_column($q['filters'] ?? [], 'col'), $q['order']['col'] ?? 'id', ...($q['on_conflict'] ?? [])] as $col) {
            if (! in_array($col, $cols, true)) {
                throw new RuntimeException(__('Unknown column :col.', ['col' => $col]));
            }
        }

        return DB::transaction(function () use ($project, $q, $table, $columns, $cols) {
            $existing = Record::where('project_id', $project->id)->where('table_name', $table)->lockForUpdate()->get();
            $matching = fn () => $existing->filter(fn (Record $r) => $this->matches($r->data, $q['filters'] ?? [], $cols, $project));

            switch ($q['mode']) {
                case 'select':
                    return $this->shape($this->withEmbeds($project, $table, $matching()->map->data, $q['select'] ?? null), $q);

                case 'delete':
                    $matching()->each->delete();

                    return null;

                case 'update':
                    if (! is_array($q['payload'] ?? null) || array_is_list($q['payload'])) {
                        throw new RuntimeException(__('Nothing to save.'));
                    }
                    $changes = Arr::except($this->clean($q['payload'], $columns), ['id', 'project_id']);
                    $saved = $matching()->map(fn (Record $r) => $this->save($project, $r, [...$r->data, ...$changes], $columns));

                    return ($q['returning'] ?? false) ? $this->shape($saved->map->data, $q) : null;

                default: // insert, upsert
                    $rows = is_array($q['payload'] ?? null) ? (array_is_list($q['payload']) ? $q['payload'] : [$q['payload']]) : [];
                    if (! $rows || count($rows) > 500) {
                        throw new RuntimeException(__('Nothing to save.'));
                    }
                    $conflict = $q['on_conflict'] ?? [];
                    $saved = collect();
                    foreach ($rows as $raw) {
                        if (! is_array($raw)) {
                            throw new RuntimeException(__('Nothing to save.'));
                        }
                        $row = $this->clean($raw, $columns);
                        $row['id'] = (string) ($row['id'] ?? '') ?: (string) Str::uuid();
                        if (! preg_match('/^[A-Za-z0-9_-]{1,64}$/', $row['id'])) {
                            throw new RuntimeException(__('Invalid record id.'));
                        }

                        $keys = $conflict ?: ['id'];
                        $row['project_id'] = $project->id;
                        $found = $existing->first(fn (Record $r) => collect($keys)->every(fn ($k) => $this->same($r->data[$k] ?? null, $row[$k] ?? null)));

                        if ($found && $q['mode'] === 'insert') {
                            throw new RuntimeException(__('This record already exists.'));
                        }
                        if ($found) {
                            // Upsert keeps the existing id and creation time.
                            $merged = [...$found->data, ...Arr::except($row, ['id', 'created_at'])];
                            $saved->push($this->save($project, $found, $merged, $columns));
                        } else {
                            $record = $this->save($project, new Record(['project_id' => $project->id, 'table_name' => $table, 'record_id' => $row['id']]), $row, $columns, true);
                            $existing->push($record);
                            $saved->push($record);
                        }
                    }

                    return ($q['returning'] ?? false) ? $this->shape($saved->map->data, $q) : null;
            }
        });
    }

    /** Write one record, stamping times and checking the owner's storage. */
    private function save(Project $project, Record $record, array $row, array $columns, bool $isNew = false): Record
    {
        $now = now()->toIso8601String();
        foreach ($columns as $col => $type) {
            if ($type === 'created' && ($isNew || empty($row[$col]))) {
                $row[$col] = $row[$col] ?? $now;
            }
            if ($type === 'updated') {
                $row[$col] = $now;
            }
        }
        $row['project_id'] = $project->id;
        $bytes = strlen((string) json_encode($row));

        $quota = $project->owner->atheerQuotaBytes();
        $used = (int) Record::whereIn('project_id', Project::where('owner_id', $project->owner_id)->select('id'))->sum('bytes');
        if ($used - (int) $record->bytes + $bytes > $quota) {
            throw new RuntimeException(__('The project owner has used their :mb MB of storage. Delete images or old versions to make room.', ['mb' => number_format($quota / 1048576, 1)]));
        }

        $this->noteReplacedEditor($record->updated_by, $record->updated_at);
        $record->fill(['data' => $row, 'bytes' => $bytes]);
        $record->updated_by = auth()->id();
        $record->save();

        return $record;
    }

    /**
     * Remember who saved a row shortly before this request, so they can be
     * told their change was replaced. The last save still wins.
     */
    private function noteReplacedEditor(?int $editorId, ?CarbonInterface $changedAt): void
    {
        $me = auth()->id();

        if (! $editorId || $editorId === $me || ! $changedAt) {
            return;
        }

        if ($changedAt->lt(now()->subMinutes((int) config('atheer.conflict_minutes')))) {
            return;
        }

        $this->replacedEditors[$editorId] = true;
    }

    /**
     * Warn the other editor once per project, so a busy autosave does not
     * fill their bell. They only hear about it if they can still open the project.
     */
    private function warnReplacedEditors(Project $project): void
    {
        if ($this->replacedEditors === []) {
            return;
        }

        $me = auth()->user();

        foreach (User::whereIn('id', array_keys($this->replacedEditors))->get() as $editor) {
            if (! Gate::forUser($editor)->allows('view', $project)) {
                continue;
            }

            $key = 'atheer-conflict|'.$project->id.'|'.$editor->id;
            if (! Cache::add($key, true, now()->addMinutes((int) config('atheer.conflict_notice_minutes')))) {
                continue;
            }

            $editor->notify(new HubNotice(
                'atheer',
                ':name changed the ATHEER project ":title" while you were editing. Your last change may have been replaced.',
                ['name' => $me->name, 'title' => $project->title],
                route('atheer.project', $project),
            ));
        }
    }

    /**
     * Keep only known columns, in their declared types.
     *
     * @return array<string, mixed>
     */
    private function clean(array $raw, array $columns): array
    {
        $out = [];
        foreach ($raw as $col => $val) {
            $type = $columns[$col] ?? null;
            if (! $type || $col === 'project_id') {
                continue;
            }
            $out[$col] = match (true) {
                $val === null => null,
                $type === 'json' => $val,
                $type === 'bool' => (bool) $val,
                $type === 'int' => is_numeric($val) ? (int) $val : null,
                $type === 'real' => is_numeric($val) ? (float) $val : null,
                default => is_scalar($val) ? (string) $val : null,
            };
        }

        return $out;
    }

    /** @param  array<int, array{col: string, op: string, val: mixed}>  $filters */
    private function matches(array $row, array $filters, array $cols, Project $project): bool
    {
        foreach ($filters as $f) {
            $value = $f['col'] === 'project_id' ? $project->id : ($row[$f['col']] ?? null);
            $ok = match ($f['op']) {
                '=' => $this->same($value, $f['val']),
                '!=' => ! $this->same($value, $f['val']),
                'ilike' => is_scalar($value) && preg_match('/^'.str_replace('%', '.*', preg_quote((string) $f['val'], '/')).'$/iu', (string) $value) === 1,
            };
            if (! $ok) {
                return false;
            }
        }

        return true;
    }

    private function same(mixed $a, mixed $b): bool
    {
        if ($a === null || $b === null) {
            return $a === $b;
        }
        if (is_bool($a) || is_bool($b)) {
            return (bool) $a === (bool) $b;
        }

        return (string) $a === (string) $b;
    }

    /** Attach `table(cols)` relations named in the select, within this project. */
    private function withEmbeds(Project $project, string $table, Collection $rows, ?string $select): Collection
    {
        preg_match_all('/(\w+)\s*\(/', (string) $select, $m);
        foreach (array_unique($m[1]) as $relation) {
            $def = config("atheer.embeds.$table.$relation");
            if (! $def) {
                continue;
            }
            $related = Record::where('project_id', $project->id)->where('table_name', $relation)->get()->map->data->keyBy($def['ref']);
            $rows = $rows->map(fn ($row) => [...$row, $relation => $related->get($row[$def['fk']] ?? '')]);
        }

        return $rows;
    }

    private function shape(Collection $rows, array $q): mixed
    {
        if ($order = $q['order'] ?? null) {
            $rows = $rows->sortBy(fn ($r) => $r[$order['col']] ?? null, SORT_NATURAL, ! ($order['asc'] ?? true));
        }
        $rows = $rows->values();
        if ($limit = $q['limit'] ?? null) {
            $rows = $rows->take($limit);
        }

        return ($q['single'] ?? false) ? $rows->first() : $rows->all();
    }
}
