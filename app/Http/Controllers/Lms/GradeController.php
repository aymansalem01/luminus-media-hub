<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\Lms\Course;
use App\Models\Lms\GradeEntry;
use App\Models\Lms\GradeItem;
use App\Models\Lms\Rubric;
use App\Support\BrightspaceRubric;
use App\Support\Gradebook;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Rubrics, the course gradebook (items, weights, scores, release),
 * and a student's own grades.
 */
class GradeController extends Controller
{
    /** Most level columns and criterion rows a rubric may have. */
    private const LEVELS = 12;

    private const CRITERIA = 40;

    // ── Rubrics ──────────────────────────────────────────────────────────

    public function rubrics(Course $course): View
    {
        Gate::authorize('teach', $course);

        return view('lms.rubrics.index', ['course' => $course, 'canTeach' => true, 'rubrics' => $course->rubrics]);
    }

    public function createRubric(Course $course): View
    {
        Gate::authorize('teach', $course);

        return view('lms.rubrics.form', ['course' => $course, 'rubric' => null, 'maxLevels' => self::LEVELS, 'maxCriteria' => self::CRITERIA]);
    }

    public function storeRubric(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('teach', $course);

        $course->rubrics()->create($this->rubricData($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('lms.rubrics', $course)->with('success', __('Rubric saved.'));
    }

    /** A rubric exported from Brightspace as XML. */
    public function importRubric(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('teach', $course);

        $request->validate(['file' => ['required', 'file', 'max:1024', 'mimes:xml,txt']]);

        $parsed = BrightspaceRubric::parse((string) file_get_contents($request->file('file')->getRealPath()));
        if (! $parsed) {
            return back()->withErrors(['file' => __('This file could not be read as a Brightspace rubric export.')]);
        }

        $course->rubrics()->create($parsed + ['created_by' => $request->user()->id]);

        return back()->with('success', __('Rubric ":title" was imported.', ['title' => $parsed['title']]));
    }

    public function editRubric(Course $course, Rubric $rubric): View
    {
        Gate::authorize('teach', $course);
        abort_unless($rubric->course_id === $course->id, 404);

        return view('lms.rubrics.form', ['course' => $course, 'rubric' => $rubric, 'maxLevels' => self::LEVELS, 'maxCriteria' => self::CRITERIA]);
    }

    public function updateRubric(Request $request, Course $course, Rubric $rubric): RedirectResponse
    {
        Gate::authorize('teach', $course);
        abort_unless($rubric->course_id === $course->id, 404);

        $rubric->update($this->rubricData($request));

        return redirect()->route('lms.rubrics', $course)->with('success', __('Rubric saved.'));
    }

    public function destroyRubric(Course $course, Rubric $rubric): RedirectResponse
    {
        Gate::authorize('teach', $course);
        abort_unless($rubric->course_id === $course->id, 404);

        $rubric->delete();

        return back()->with('success', __('Rubric deleted.'));
    }

    // ── Gradebook (teachers) ─────────────────────────────────────────────

    public function gradebook(Course $course): View
    {
        Gate::authorize('teach', $course);

        $items = $course->gradeItems;
        $students = $course->students()->orderByRaw('student_number is null')->orderBy('student_number')->orderBy('name')->get();
        $entries = GradeEntry::whereIn('grade_item_id', $items->pluck('id'))->get()->groupBy('student_id');

        return view('lms.grading.gradebook', [
            'course' => $course, 'canTeach' => true, 'items' => $items, 'students' => $students,
            'entries' => $entries->map->keyBy('grade_item_id'),
            'standings' => $students->mapWithKeys(fn ($student) => [$student->id => Gradebook::standing($items, ($entries->get($student->id) ?? collect())->keyBy('grade_item_id'))]),
            'totalWeight' => round($items->sum('weight_percent'), 2),
        ]);
    }

    /** Names, maximum scores and weights. Assignment items keep their name and maximum. */
    public function saveItems(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('teach', $course);

        $data = $request->validate([
            'items' => ['array'],
            'items.*.name' => ['nullable', 'string', 'max:255'],
            'items.*.max_score' => ['nullable', 'numeric', 'min:1', 'max:1000'],
            'items.*.weight_percent' => ['required', 'numeric', 'min:0', 'max:100'],
            'new.name' => ['nullable', 'string', 'max:255'],
            'new.max_score' => ['nullable', 'numeric', 'min:1', 'max:1000'],
            'new.weight_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        DB::transaction(function () use ($data, $course) {
            foreach ($course->gradeItems as $item) {
                $input = $data['items'][$item->id] ?? null;
                if (! $input) {
                    continue;
                }
                $changes = ['weight_percent' => $input['weight_percent']];
                if ($item->linked_type === GradeItem::TYPE_MANUAL) {
                    $changes['name'] = filled($input['name'] ?? null) ? $input['name'] : $item->name;
                    $changes['max_score'] = $input['max_score'] ?? $item->max_score;
                }
                $item->update($changes);
            }

            if (filled($data['new']['name'] ?? null)) {
                $course->gradeItems()->create([
                    'name' => $data['new']['name'],
                    'max_score' => $data['new']['max_score'] ?? 100,
                    'weight_percent' => $data['new']['weight_percent'] ?? 0,
                    'linked_type' => GradeItem::TYPE_MANUAL,
                    'position' => (int) $course->gradeItems()->max('position') + 1,
                ]);
            }
        });

        $total = round((float) $course->gradeItems()->sum('weight_percent'), 2);

        return back()->with('success', abs($total - 100) < 0.01
            ? __('Grade items saved. Weights add up to 100%.')
            : __('Grade items saved. Weights add up to :total%, not 100%.', ['total' => $total]));
    }

    public function destroyItem(Course $course, GradeItem $item): RedirectResponse
    {
        Gate::authorize('teach', $course);
        abort_unless($item->course_id === $course->id, 404);

        if ($item->linked_type !== GradeItem::TYPE_MANUAL) {
            return back()->withErrors(['items' => __('This item belongs to an assignment or a quiz. Delete that to remove it.')]);
        }
        $item->delete();

        return back()->with('success', __('Grade item deleted.'));
    }

    /** Scores typed straight into the gradebook, and releasing grades to students. */
    public function saveScores(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('teach', $course);

        $request->validate(['scores' => ['array'], 'scores.*' => ['array'], 'scores.*.*' => ['nullable', 'numeric', 'min:0', 'max:1000']]);

        $items = $course->gradeItems->keyBy('id');
        $studentIds = $course->students()->pluck('users.id')->all();
        $release = $request->input('action') === 'release';

        $notified = collect();
        DB::transaction(function () use ($request, $items, $studentIds, $release, &$notified) {
            // Only this course's items and its enrolled students are ever written.
            foreach ((array) $request->input('scores', []) as $itemId => $row) {
                $item = $items->get((int) $itemId);
                if (! $item) {
                    continue;
                }
                foreach ((array) $row as $studentId => $score) {
                    if (! in_array((int) $studentId, $studentIds, true)) {
                        continue;
                    }
                    $entry = GradeEntry::firstOrNew(['grade_item_id' => $item->id, 'student_id' => (int) $studentId]);
                    $new = $score === null || $score === '' ? null : min((float) $score, $item->max_score);
                    if (! $entry->exists && $new === null) {
                        continue;
                    }
                    if ($entry->score !== $new) {
                        $entry->fill(['score' => $new, 'graded_by' => $request->user()->id, 'graded_at' => now()]);
                    }
                    $entry->save();
                }
            }

            if ($release) {
                $pending = GradeEntry::whereIn('grade_item_id', $items->keys())->whereIn('student_id', $studentIds)
                    ->whereNotNull('score')->whereNull('released_at');
                $notified = (clone $pending)->distinct()->pluck('student_id');
                $pending->update(['released_at' => now()]);
            }
        });

        if ($notified->isNotEmpty()) {
            \App\Support\Notify::userIds($notified, 'grade', 'New grades are out in :course.', ['course' => $course->code], route('lms.grades', $course));
        }

        return back()->with('success', $release ? __('Scores saved and all grades released to students.') : __('Scores saved. Unreleased grades stay hidden from students.'));
    }

    // ── My grades (students) ─────────────────────────────────────────────

    public function myGrades(Request $request, Course $course): View
    {
        Gate::authorize('view', $course);

        $items = $course->gradeItems;
        // Students only ever get released entries.
        $entries = GradeEntry::whereIn('grade_item_id', $items->pluck('id'))
            ->where('student_id', $request->user()->id)->whereNotNull('released_at')->get()->keyBy('grade_item_id');

        return view('lms.grading.mine', [
            'course' => $course, 'canTeach' => Gate::allows('teach', $course),
            'items' => $items, 'entries' => $entries, 'standing' => Gradebook::standing($items, $entries),
        ]);
    }

    // ── helpers ──────────────────────────────────────────────────────────

    /**
     * Build the stored rubric from the builder form. Levels and criteria
     * arrive keyed by a form key; existing ones carry their id so earlier
     * grading selections stay attached to the same cells.
     *
     * @return array<string, mixed>
     */
    private function rubricData(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'levels' => ['required', 'array', 'min:1', 'max:'.self::LEVELS],
            'levels.*.id' => ['nullable', 'string', 'max:40'],
            'levels.*.title' => ['required', 'string', 'max:60'],
            'levels.*.points' => ['required', 'numeric', 'min:0', 'max:1000'],
            'criteria' => ['required', 'array', 'min:1', 'max:'.self::CRITERIA],
            'criteria.*.id' => ['nullable', 'string', 'max:40'],
            'criteria.*.title' => ['required', 'string', 'max:255'],
            'criteria.*.description' => ['nullable', 'string', 'max:1000'],
            'criteria.*.cells' => ['array'],
            'criteria.*.cells.*' => ['nullable', 'string', 'max:1000'],
            'criteria.*.points' => ['array'],
            'criteria.*.points.*' => ['nullable', 'numeric', 'min:0', 'max:1000'],
        ]);

        $used = [];
        $id = function (?string $given, string $prefix) use (&$used): string {
            $id = is_string($given) && preg_match('/^[A-Za-z0-9_-]{1,40}$/', $given) && ! in_array($given, $used, true)
                ? $given
                : $prefix.Str::lower(Str::random(8));
            $used[] = $id;

            return $id;
        };

        $levels = [];
        foreach ($data['levels'] as $key => $level) {
            $levels[$key] = ['id' => $id($level['id'] ?? null, 'l'), 'title' => $level['title'], 'points' => (float) $level['points']];
        }

        $criteria = [];
        foreach ($data['criteria'] as $row) {
            $cells = [];
            foreach ($levels as $key => $level) {
                $custom = $row['points'][$key] ?? null;
                $cells[] = [
                    'level_id' => $level['id'],
                    // A cell follows its level's points unless it was given its own.
                    'points' => $custom !== null && $custom !== '' ? (float) $custom : $level['points'],
                    'description' => $row['cells'][$key] ?? null,
                ];
            }
            $criteria[] = ['id' => $id($row['id'] ?? null, 'c'), 'title' => $row['title'], 'description' => $row['description'] ?? null, 'cells' => $cells];
        }

        return [
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'levels' => array_values($levels),
            'criteria' => $criteria,
        ];
    }
}
