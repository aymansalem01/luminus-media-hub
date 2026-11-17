<?php

namespace App\Support;

use App\Models\Lms\Assignment;
use App\Models\Lms\Course;
use App\Models\Lms\GradeItem;
use App\Models\Lms\Quiz;
use Illuminate\Support\Facades\DB;

/**
 * Makes a new course for a new intake from an existing one: the teaching
 * material comes across, the people and their work do not.
 *
 * Copied: lessons with their pages, drawings and files; rubrics; assignments;
 * quizzes with their questions; grade items and weights; the instructors.
 * Never copied: students, submissions, quiz attempts, grades, live classes,
 * or due dates (those belong to the old intake).
 */
class CourseDuplicator
{
    public const PARTS = ['lessons', 'rubrics', 'assignments', 'quizzes', 'grades'];

    public function __construct(private CoursePackage $package) {}

    /**
     * @param  array{code: string, intake: string, title_ar: string, title_en: string}  $details
     * @param  array<int, string>  $parts  which of PARTS to bring across
     */
    public function duplicate(Course $from, array $details, array $parts): Course
    {
        $wants = fn (string $part) => in_array($part, $parts, true);

        return DB::transaction(function () use ($from, $details, $wants) {
            $course = Course::create([
                'code' => $details['code'],
                'intake' => $details['intake'],
                'title_ar' => $details['title_ar'],
                'title_en' => $details['title_en'],
                'description_ar' => $from->description_ar,
                'description_en' => $from->description_en,
                // Every copy remembers the master subject it is a run of.
                'subject_id' => $from->subject_id ?? $from->id,
                'intake_id' => $details['intake_id'] ?? null,
                'semester_id' => $details['semester_id'] ?? null,
                'requirement' => $from->requirement,
                'credit_hours' => $from->credit_hours,
                // Always a draft: the new intake's instructor reviews it before students see it.
                'status' => Course::STATUS_DRAFT,
            ]);
            $course->forceFill(['copied_from_id' => $from->id])->save();
            // The new intake sits in the same study plans and needs the same prerequisites.
            $course->programs()->sync($from->programs()->pluck('lms_programs.id'));
            $course->prerequisites()->sync($from->prerequisites()->pluck('lms_courses.id'));
            $course->instructors()->sync($from->instructors()->pluck('users.id'));

            if ($wants('lessons')) {
                $this->package->copy($from, $course);
            }

            // Old rubric id → new rubric id, so copied assignments keep their rubric.
            $rubricIds = [];
            if ($wants('rubrics')) {
                foreach ($from->rubrics as $rubric) {
                    $copy = $course->rubrics()->create($rubric->only(['title', 'description', 'levels', 'criteria', 'overall_levels', 'created_by']));
                    $rubricIds[$rubric->id] = $copy->id;
                }
            }

            // Old grade item id → new grade item id, for carrying the weights over.
            $itemIds = [];

            if ($wants('assignments')) {
                foreach ($from->assignments as $assignment) {
                    /** @var Assignment $copy */
                    $copy = $course->assignments()->create([
                        'title' => $assignment->title,
                        'instructions' => $assignment->instructions,
                        'max_score' => $assignment->max_score,
                        'rubric_id' => $rubricIds[$assignment->rubric_id] ?? null,
                        'due_at' => null,
                        'status' => 'draft',
                    ]);
                    $itemIds[$assignment->grade_item_id] = $copy->fresh()->grade_item_id;
                }
            }

            if ($wants('quizzes')) {
                foreach ($from->quizzes()->with('questions')->get() as $quiz) {
                    /** @var Quiz $copy */
                    $copy = $course->quizzes()->create([
                        'title' => $quiz->title,
                        'description' => $quiz->description,
                        'time_limit_minutes' => $quiz->time_limit_minutes,
                        'max_attempts' => $quiz->max_attempts,
                        'due_at' => null,
                        'status' => 'draft',
                    ]);
                    foreach ($quiz->questions as $question) {
                        // makeVisible: the answer key is hidden from arrays by default.
                        $copy->questions()->create($question->makeVisible('correct_answer')->only(['text', 'type', 'options', 'correct_answer', 'points', 'char_limit', 'position']));
                    }
                    $copy = $copy->fresh();
                    $copy->syncGradeItemMaximum();
                    $itemIds[$quiz->grade_item_id] = $copy->grade_item_id;
                }
            }

            if ($wants('grades')) {
                foreach ($from->gradeItems as $item) {
                    if ($item->linked_type === GradeItem::TYPE_MANUAL) {
                        $course->gradeItems()->create($item->only(['name', 'max_score', 'weight_percent', 'linked_type', 'position']));
                    } elseif ($newId = $itemIds[$item->id] ?? null) {
                        GradeItem::whereKey($newId)->update(['weight_percent' => $item->weight_percent, 'position' => $item->position]);
                    }
                }
            }

            return $course;
        });
    }
}
