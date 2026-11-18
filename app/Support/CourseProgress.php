<?php

namespace App\Support;

use App\Models\Lms\Course;
use App\Models\Lms\GradeEntry;
use App\Models\Lms\QuizAttempt;
use App\Models\Lms\Submission;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * How each enrolled student is doing in a course: work handed in, overdue
 * work, quizzes done and their current grade (the same weighted grade as
 * the gradebook, over every mark entered so far), summed up as a status.
 */
class CourseProgress
{
    public const STATUSES = ['at_risk', 'needs_attention', 'no_data', 'on_track', 'excelling'];

    /** @return Collection<int, array<string, mixed>> one row per enrolled student */
    public static function for(Course $course): Collection
    {
        $students = $course->students()->orderByRaw('student_number is null')->orderBy('student_number')->orderBy('name')->get();
        $assignments = $course->assignments()->where('status', 'published')->get(['id', 'due_at']);
        $quizIds = $course->quizzes()->where('status', 'published')->pluck('id');
        $items = $course->gradeItems()->get();

        $submissions = Submission::whereIn('assignment_id', $assignments->pluck('id'))->whereNotNull('submitted_at')
            ->get(['assignment_id', 'student_id'])->groupBy('student_id');
        $quizzesDone = QuizAttempt::whereIn('quiz_id', $quizIds)->whereNotNull('submitted_at')
            ->get(['quiz_id', 'student_id'])->groupBy('student_id')->map(fn ($a) => $a->pluck('quiz_id')->unique()->count());
        $entries = GradeEntry::whereIn('grade_item_id', $items->pluck('id'))->whereNotNull('score')->get()->groupBy('student_id');

        return $students->map(function (User $student) use ($assignments, $quizIds, $items, $submissions, $quizzesDone, $entries) {
            $handedIn = ($submissions->get($student->id) ?? collect())->pluck('assignment_id')->unique();
            $overdue = $assignments->filter(fn ($a) => $a->due_at && $a->due_at->isPast() && ! $handedIn->contains($a->id))->count();
            $grade = Gradebook::standing($items, ($entries->get($student->id) ?? collect())->keyBy('grade_item_id'))['percent'];

            return [
                'student' => $student,
                'submitted' => $handedIn->count(),
                'assignments' => $assignments->count(),
                'overdue' => $overdue,
                'quizzes_done' => $quizzesDone->get($student->id, 0),
                'quizzes' => $quizIds->count(),
                'grade' => $grade,
                'status' => self::status($grade, $handedIn->count(), $overdue),
            ];
        });
    }

    /** Excelling 85%+, on track 70%+, needs attention 55%+, at risk below; two overdue pieces of work need attention. */
    public static function status(?float $grade, int $submitted, int $overdue): string
    {
        $status = match (true) {
            $grade === null && $submitted === 0 => $overdue > 0 ? 'at_risk' : 'no_data',
            $grade === null => 'on_track',
            $grade >= 85 => 'excelling',
            $grade >= 70 => 'on_track',
            $grade >= 55 => 'needs_attention',
            default => 'at_risk',
        };

        if ($overdue >= 2 && in_array($status, ['excelling', 'on_track', 'no_data'], true)) {
            $status = 'needs_attention';
        }

        return $status;
    }

    /** @return array<string, string> */
    public static function labels(): array
    {
        return [
            'at_risk' => __('At risk'),
            'needs_attention' => __('Needs attention'),
            'no_data' => __('No activity yet'),
            'on_track' => __('On track'),
            'excelling' => __('Excelling'),
        ];
    }
}
