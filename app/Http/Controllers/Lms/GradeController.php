<?php

namespace App\Http\Controllers\Lms;

use App\Http\Controllers\Controller;
use App\Models\Lms\Course;
use App\Models\Lms\GradeEntry;
use App\Models\Lms\GradeItem;
use App\Models\Lms\Rubric;
use App\Support\Gradebook;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * Rubrics, the course gradebook (items, weights, scores, release),
 * and a student's own grades.
 */
class GradeController extends Controller
{
    private const LEVELS = 4;

    private const CRITERIA = 6;

    // ── Rubrics ──────────────────────────────────────────────────────────

    public function rubrics(Course $course): View
    {
        Gate::authorize('teach', $course);

        return view('lms.rubrics.index', ['course' => $course, 'canTeach' => true, 'rubrics' => $course->rubrics]);
    }

    public function createRubric(Course $course): View
    {
        Gate::authorize('teach', $course);

        return view('lms.rubrics.form', ['course' => $course, 'rubric' => null, 'levelCount' => self::LEVELS, 'criteriaCount' => self::CRITERIA]);
    }

    public function storeRubric(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('teach', $course);

        $course->rubrics()->create($this->rubricData($request) + ['created_by' => $request->user()->id]);

        return redirect()->route('lms.rubrics', $course)->with('success', __('Rubric saved.'));
    }

    public function editRubric(Course $course, Rubric $rubric): View
    {
        Gate::authorize('teach', $course);
        abort_unless($rubric->course_id === $course->id, 404);

        return view('lms.rubrics.form', ['course' => $course, 'rubric' => $rubric, 'levelCount' => self::LEVELS, 'criteriaCount' => self::CRITERIA]);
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
        $students = $course->students()->orderBy('name')->get();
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

        DB::transaction(function () use ($request, $items, $studentIds, $release) {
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
                GradeEntry::whereIn('grade_item_id', $items->keys())->whereIn('student_id', $studentIds)
                    ->whereNotNull('score')->whereNull('released_at')->update(['released_at' => now()]);
            }
        });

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
     * Build the stored rubric from the grid form. Empty level columns and
     * empty criterion rows are dropped. Ids are positional, so editing a
     * rubric keeps earlier grading selections attached to the same cells.
     *
     * @return array<string, mixed>
     */
    private function rubricData(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'levels' => ['required', 'array', 'max:'.self::LEVELS],
            'levels.*' => ['nullable', 'string', 'max:60'],
            'criteria' => ['required', 'array', 'max:'.self::CRITERIA],
            'criteria.*.title' => ['nullable', 'string', 'max:255'],
            'criteria.*.points' => ['array'],
            'criteria.*.points.*' => ['nullable', 'numeric', 'min:0', 'max:1000'],
            'criteria.*.desc' => ['array'],
            'criteria.*.desc.*' => ['nullable', 'string', 'max:500'],
        ]);

        $levels = [];
        foreach ($data['levels'] as $index => $title) {
            if (filled($title)) {
                $levels[] = ['id' => 'l'.((int) $index + 1), 'title' => $title, 'index' => (int) $index];
            }
        }

        $criteria = [];
        foreach ($data['criteria'] as $index => $row) {
            if (blank($row['title'] ?? null)) {
                continue;
            }
            $criteria[] = [
                'id' => 'c'.((int) $index + 1),
                'title' => $row['title'],
                'cells' => array_map(fn ($level) => [
                    'level_id' => $level['id'],
                    'points' => (float) ($row['points'][$level['index']] ?? 0),
                    'description' => $row['desc'][$level['index']] ?? null,
                ], $levels),
            ];
        }

        abort_if($levels === [] || $criteria === [], 422, __('A rubric needs at least one level and one criterion.'));

        return [
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'levels' => array_map(fn ($level) => ['id' => $level['id'], 'title' => $level['title']], $levels),
            'criteria' => $criteria,
        ];
    }
}
