<?php

namespace App\Http\Controllers\Academy;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\LessonProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * The learner-facing course player.
 */
class LearningController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();

        $courses = $user->enrolledCourses()
            ->published()
            ->with('modules.lessons')
            ->latest('scm_enrollments.created_at')
            ->get();

        $completed = LessonProgress::query()
            ->where('user_id', $user->id)
            ->pluck('lesson_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        $progress = $courses->mapWithKeys(function (Course $course) use ($completed) {
            $lessonIds = $course->allLessons()->pluck('id')->all();
            $done = count(array_intersect($lessonIds, $completed));
            $total = count($lessonIds);

            return [$course->id => [
                'done' => $done,
                'total' => $total,
                'percent' => $total ? (int) round($done * 100 / $total) : 0,
            ]];
        });

        // Scheduled live sessions that have not finished yet, soonest first.
        $upcomingSessions = $courses
            ->flatMap(fn (Course $course) => $course->allLessons()->map(fn (Lesson $lesson) => ['course' => $course, 'lesson' => $lesson]))
            ->filter(fn (array $entry) => in_array($entry['lesson']->sessionState(), ['upcoming', 'soon', 'live'], true))
            ->sortBy(fn (array $entry) => $entry['lesson']->session_starts_at)
            ->take(5)
            ->values();

        return view('academy.learn.dashboard', [
            'courses' => $courses,
            'progress' => $progress,
            'upcomingSessions' => $upcomingSessions,
        ]);
    }

    public function course(Request $request, Course $course): View
    {
        $this->authorize('learn', $course);

        // Resume at the first lesson not yet completed.
        $lessons = $this->loadCourse($course)->allLessons();
        $completed = $this->completedLessonIds($request, $lessons);
        $lesson = $lessons->first(fn (Lesson $entry) => ! in_array($entry->id, $completed, true)) ?? $lessons->first();

        return view('academy.learn.player', $this->playerData($request, $course, $lesson));
    }

    public function lesson(Request $request, Course $course, Lesson $lesson): View
    {
        $this->authorize('learn', $course);
        $this->assertLessonBelongsToCourse($course, $lesson);

        $this->loadCourse($course);

        return view('academy.learn.player', $this->playerData($request, $course, $lesson));
    }

    public function complete(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        $this->authorize('learn', $course);
        $this->assertLessonBelongsToCourse($course, $lesson);

        LessonProgress::firstOrCreate(
            ['user_id' => $request->user()->id, 'lesson_id' => $lesson->id],
            ['completed_at' => now()],
        );

        return back()->with('success', __('Lesson marked complete.'));
    }

    public function attachment(Request $request, Course $course, Lesson $lesson)
    {
        $this->authorize('learn', $course);
        $this->assertLessonBelongsToCourse($course, $lesson);

        abort_unless($lesson->hasAttachment(), 404);
        abort_unless(Storage::disk('local')->exists($lesson->file_path), 404);

        return Storage::disk('local')->download($lesson->file_path, $lesson->downloadName());
    }

    /**
     * Stream a playable attachment inline, with byte-range support so video can seek.
     */
    public function media(Request $request, Course $course, Lesson $lesson): BinaryFileResponse
    {
        $this->authorize('learn', $course);
        $this->assertLessonBelongsToCourse($course, $lesson);

        $media = $lesson->inlineMedia();

        abort_unless($media !== null, 404);
        abort_unless(Storage::disk('local')->exists($lesson->file_path), 404);

        return response()->file(Storage::disk('local')->path($lesson->file_path), [
            'Content-Type' => $media['mime'],
            'Content-Disposition' => HeaderUtils::makeDisposition(
                HeaderUtils::DISPOSITION_INLINE,
                $lesson->downloadName(),
                Str::ascii($lesson->downloadName()) ?: 'lesson-file',
            ),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    private function loadCourse(Course $course): Course
    {
        return $course->load('modules.lessons');
    }

    /**
     * @return array<string, mixed>
     */
    private function playerData(Request $request, Course $course, ?Lesson $lesson): array
    {
        $lessons = $course->allLessons()->values();
        $completed = $this->completedLessonIds($request, $lessons);
        $lesson?->loadMissing('links');

        $index = $lesson ? $lessons->search(fn (Lesson $entry) => $entry->id === $lesson->id) : false;

        return [
            'course' => $course,
            'lesson' => $lesson,
            'completed' => $completed,
            'total' => $lessons->count(),
            'position' => $index === false ? null : $index + 1,
            'previousLesson' => $index === false || $index === 0 ? null : $lessons[$index - 1],
            'nextLesson' => $index === false ? null : $lessons->get($index + 1),
        ];
    }

    /**
     * @param  Collection<int, Lesson>  $lessons
     * @return array<int, int>
     */
    private function completedLessonIds(Request $request, Collection $lessons): array
    {
        return LessonProgress::query()
            ->where('user_id', $request->user()->id)
            ->whereIn('lesson_id', $lessons->pluck('id'))
            ->pluck('lesson_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function assertLessonBelongsToCourse(Course $course, Lesson $lesson): void
    {
        abort_unless($lesson->module !== null && $lesson->module->course_id === $course->id, 404);
    }
}
