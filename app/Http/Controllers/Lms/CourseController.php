<?php

namespace App\Http\Controllers\Lms;

use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Models\Lms\Course;
use App\Models\Lms\GradeEntry;
use App\Models\Lms\Lesson;
use App\Models\Lms\LiveSession;
use App\Models\Lms\Program;
use App\Models\Lms\Submission;
use App\Models\Lms\Topic;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * What students and instructors see: the dashboard, a course, its content
 * and its live classes. Instructors also manage content and live classes here.
 */
class CourseController extends Controller
{
    private const FILE_RULES = ['nullable', 'file', 'max:51200', 'mimes:pdf,doc,docx,ppt,pptx,xls,xlsx,txt,zip,jpg,jpeg,png,webp,mp3,wav,mp4,mov'];

    public function dashboard(Request $request): View
    {
        $user = $request->user();

        if (! $user) {
            return view('hub.lms');
        }

        $this->ensureCollegeAccount($request);

        $courses = $this->myCourses($user);
        $upcoming = $this->sessions($courses)->reject->hasEnded()->take(5);
        $role = $user->isAdmin() ? 'admin' : ($user->isInstructor() ? 'instructor' : 'student');

        // Assignment and grade numbers arrive with the assignments part.
        $stats = match ($role) {
            'student' => [
                [__('Enrolled Courses'), $courses->count(), 'courses'],
                [__('Assignments Done'), Submission::where('student_id', $user->id)->count(), 'tasks'],
                [__('Avg. Grade'), $this->averagePercent($user), 'trend'],
                [__('Upcoming Sessions'), $upcoming->count(), 'live'],
            ],
            'instructor' => [
                [__('LMS:Courses'), $courses->count(), 'courses'],
                [__('Total Students'), DB::table('lms_enrollments')->whereIn('course_id', $courses->pluck('id'))->distinct()->count('user_id'), 'people'],
                [__('Pending Grades'), $this->pendingCount($courses), 'tasks'],
                [__('Upcoming Sessions'), $upcoming->count(), 'live'],
            ],
            'admin' => [
                [__('All Users'), User::whereIn('account_type', [AccountType::SchoolStudent->value, AccountType::Staff->value])->count(), 'people'],
                [__('LMS:Courses'), $courses->count(), 'courses'],
                [__('Programs'), Program::count(), 'program'],
                [__('Upcoming Sessions'), $upcoming->count(), 'live'],
            ],
        };

        return view('lms.dashboard', compact('courses', 'upcoming', 'role', 'stats'));
    }

    public function courses(Request $request): View
    {
        $this->ensureCollegeAccount($request);

        return view('lms.courses', ['courses' => $this->myCourses($request->user())]);
    }

    public function live(Request $request): View
    {
        $this->ensureCollegeAccount($request);

        return view('lms.live', ['sessions' => $this->sessions($this->myCourses($request->user()))]);
    }

    public function show(Course $course): View
    {
        return $this->coursePage($course, 'overview');
    }

    public function courseLive(Course $course): View
    {
        return $this->coursePage($course, 'live');
    }

    public function courseContent(Course $course): View
    {
        Gate::authorize('teach', $course);

        return $this->coursePage($course, 'content');
    }

    private function coursePage(Course $course, string $tab): View
    {
        Gate::authorize('view', $course);

        return view('lms.course', [
            'course' => $course->load(['lessons.topics', 'liveSessions', 'instructors', 'program']),
            'canTeach' => Gate::allows('teach', $course),
            'tab' => $tab,
        ]);
    }

    public function topic(Course $course, Topic $topic): View
    {
        Gate::authorize('view', $course);
        $this->ensureTopicIn($course, $topic);

        return view('lms.topic', ['course' => $course, 'topic' => $topic, 'canTeach' => Gate::allows('teach', $course)]);
    }

    public function download(Course $course, Topic $topic): StreamedResponse
    {
        Gate::authorize('view', $course);
        $this->ensureTopicIn($course, $topic);
        abort_unless($topic->file_path && Storage::disk('local')->exists($topic->file_path), 404);

        return Storage::disk('local')->download($topic->file_path, $topic->file_name);
    }

    /**
     * Students reach the meeting only through this check, never a raw link.
     */
    public function join(Course $course, LiveSession $session): RedirectResponse
    {
        Gate::authorize('view', $course);
        abort_unless($session->course_id === $course->id, 404);

        return redirect()->away($session->meeting_url);
    }

    // ── Instructor: lessons ──────────────────────────────────────────────

    public function storeLesson(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('teach', $course);

        $course->lessons()->create($this->titles($request) + ['position' => (int) $course->lessons()->max('position') + 1]);

        return back()->with('success', __('Lesson added.'));
    }

    public function updateLesson(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('teach', $course);
        abort_unless($lesson->course_id === $course->id, 404);

        $lesson->update($this->titles($request));

        return back()->with('success', __('Lesson updated.'));
    }

    public function destroyLesson(Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('teach', $course);
        abort_unless($lesson->course_id === $course->id, 404);

        foreach ($lesson->topics as $topic) {
            $this->deleteFile($topic);
        }
        $lesson->delete();

        return back()->with('success', __('Lesson deleted.'));
    }

    // ── Instructor: topics ───────────────────────────────────────────────

    public function createTopic(Course $course, Lesson $lesson): View
    {
        Gate::authorize('teach', $course);
        abort_unless($lesson->course_id === $course->id, 404);

        return view('lms.topic-form', ['course' => $course, 'lesson' => $lesson, 'topic' => null]);
    }

    public function storeTopic(Request $request, Course $course, Lesson $lesson): RedirectResponse
    {
        Gate::authorize('teach', $course);
        abort_unless($lesson->course_id === $course->id, 404);

        $topic = $lesson->topics()->create($this->topicData($request) + ['position' => (int) $lesson->topics()->max('position') + 1]);
        $this->storeFile($request, $topic);

        return redirect()->route('lms.course.content', $course)->with('success', __('Topic added.'));
    }

    public function editTopic(Course $course, Topic $topic): View
    {
        Gate::authorize('teach', $course);
        $this->ensureTopicIn($course, $topic);

        return view('lms.topic-form', ['course' => $course, 'lesson' => $topic->lesson, 'topic' => $topic]);
    }

    public function updateTopic(Request $request, Course $course, Topic $topic): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureTopicIn($course, $topic);

        $topic->update($this->topicData($request));
        $this->storeFile($request, $topic);

        return redirect()->route('lms.topic', [$course, $topic])->with('success', __('Topic updated.'));
    }

    public function destroyTopic(Course $course, Topic $topic): RedirectResponse
    {
        Gate::authorize('teach', $course);
        $this->ensureTopicIn($course, $topic);

        $this->deleteFile($topic);
        $topic->delete();

        return redirect()->route('lms.course.content', $course)->with('success', __('Topic deleted.'));
    }

    // ── Instructor: live classes ─────────────────────────────────────────

    public function storeLive(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('teach', $course);

        $course->liveSessions()->create($this->liveData($request) + ['created_by' => $request->user()->id]);

        return back()->with('success', __('Live class scheduled.'));
    }

    public function updateLive(Request $request, Course $course, LiveSession $session): RedirectResponse
    {
        Gate::authorize('teach', $course);
        abort_unless($session->course_id === $course->id, 404);

        $session->update($this->liveData($request));

        return back()->with('success', __('Live class updated.'));
    }

    public function destroyLive(Course $course, LiveSession $session): RedirectResponse
    {
        Gate::authorize('teach', $course);
        abort_unless($session->course_id === $course->id, 404);

        $session->delete();

        return back()->with('success', __('Live class deleted.'));
    }

    // ── helpers ──────────────────────────────────────────────────────────

    /** A student's average across their released, scored grades. */
    private function averagePercent(User $user): string
    {
        $average = GradeEntry::query()
            ->join('lms_grade_items', 'lms_grade_items.id', '=', 'lms_grade_entries.grade_item_id')
            ->where('student_id', $user->id)->whereNotNull('released_at')->whereNotNull('score')->where('max_score', '>', 0)
            ->avg(DB::raw('score / max_score * 100'));

        return $average === null ? '—' : round((float) $average).'%';
    }

    /**
     * Submissions in these courses that have no score yet.
     *
     * @param  Collection<int, Course>  $courses
     */
    private function pendingCount(Collection $courses): int
    {
        return Submission::query()
            ->join('lms_assignments', 'lms_assignments.id', '=', 'lms_submissions.assignment_id')
            ->whereIn('lms_assignments.course_id', $courses->pluck('id'))
            ->whereNotExists(fn ($q) => $q->from('lms_grade_entries')
                ->whereColumn('lms_grade_entries.grade_item_id', 'lms_assignments.grade_item_id')
                ->whereColumn('lms_grade_entries.student_id', 'lms_submissions.student_id')
                ->whereNotNull('lms_grade_entries.score'))
            ->count();
    }

    private function ensureCollegeAccount(Request $request): void
    {
        abort_unless($request->user()->group() === 'school', 403, __('The LMS is for college students and staff.'));
    }

    /** @return Collection<int, Course> */
    private function myCourses(User $user): Collection
    {
        return Course::query()->visibleTo($user)->with(['program', 'instructors'])->orderBy('code')->get();
    }

    /**
     * Recent and coming live classes for a set of courses, soonest first.
     *
     * @param  Collection<int, Course>  $courses
     * @return Collection<int, LiveSession>
     */
    private function sessions(Collection $courses): Collection
    {
        return LiveSession::query()
            ->whereIn('course_id', $courses->pluck('id'))
            ->where('starts_at', '>=', now()->subDays(14))
            ->with('course')->orderBy('starts_at')->limit(50)->get();
    }

    /** @return array<string, string> */
    private function titles(Request $request): array
    {
        return $request->validate([
            'title_en' => ['required', 'string', 'max:255'],
            'title_ar' => ['required', 'string', 'max:255'],
        ]);
    }

    /** @return array<string, mixed> */
    private function topicData(Request $request): array
    {
        $data = $request->validate([
            'title_en' => ['required', 'string', 'max:255'],
            'title_ar' => ['required', 'string', 'max:255'],
            'body_en' => ['nullable', 'string', 'max:50000'],
            'body_ar' => ['nullable', 'string', 'max:50000'],
            'video_url' => ['nullable', 'url:https', 'max:500'],
            'file' => self::FILE_RULES,
        ]);
        unset($data['file']);

        return $data;
    }

    /** @return array<string, mixed> */
    private function liveData(Request $request): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'starts_at' => ['required', 'date'],
            'duration_minutes' => ['required', 'integer', Rule::in([30, 45, 60, 90, 120, 180])],
            // https only: never javascript: or other schemes in a join link.
            'meeting_url' => ['required', 'url:https', 'max:500'],
            'recording_url' => ['nullable', 'url:https', 'max:500'],
        ]);
    }

    private function storeFile(Request $request, Topic $topic): void
    {
        if (! $file = $request->file('file')) {
            return;
        }

        $this->deleteFile($topic);
        // Stored under a random name on the private disk; only served through download().
        $topic->forceFill([
            'file_path' => $file->store('lms/topics', 'local'),
            'file_name' => mb_substr($file->getClientOriginalName(), -200),
        ])->save();
    }

    private function deleteFile(Topic $topic): void
    {
        if ($topic->file_path) {
            Storage::disk('local')->delete($topic->file_path);
        }
    }

    private function ensureTopicIn(Course $course, Topic $topic): void
    {
        abort_unless($topic->lesson()->where('course_id', $course->id)->exists(), 404);
    }
}
