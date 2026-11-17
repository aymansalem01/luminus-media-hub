<?php

namespace App\Http\Controllers\Lms;

use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Models\Lms\Announcement;
use App\Models\Lms\Course;
use App\Models\Lms\GradeEntry;
use App\Models\Lms\LiveSession;
use App\Models\Lms\Program;
use App\Models\Lms\Submission;
use App\Models\User;
use App\Support\LmsViewMode;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * What students and instructors see: the dashboard, a course, its content
 * and its live classes. Instructors also manage content and live classes here.
 */
class CourseController extends Controller
{
    public function dashboard(Request $request): View
    {
        $user = $request->user();

        if (! $user) {
            return view('hub.lms');
        }

        $this->ensureCollegeAccount($request);

        $courses = $this->myCourses($user)->reject(fn (Course $course) => $course->hasEnded())->values();
        $upcoming = $this->sessions($courses)->reject->hasEnded()->take(5);
        $role = LmsViewMode::role($user);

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

        // Noticeboard: newest first; the courses this person may post to.
        $announcements = Announcement::query()->for($user)->with(['course', 'author'])->latest()->limit(20)->get();
        $postCourses = $role === 'student' ? collect() : $courses->filter(fn (Course $course) => Gate::allows('teach', $course))->values();

        return view('lms.dashboard', compact('courses', 'upcoming', 'role', 'stats', 'announcements', 'postCourses'));
    }

    public function courses(Request $request): View|RedirectResponse
    {
        $this->ensureCollegeAccount($request);

        if (LmsViewMode::role($request->user()) === 'admin') {
            return redirect()->route('lms.admin.index');
        }

        [$past, $courses] = $this->myCourses($request->user())->partition(fn (Course $course) => $course->hasEnded());

        return view('lms.courses', ['courses' => $courses->values(), 'past' => $past->values()]);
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

    private function coursePage(Course $course, string $tab): View
    {
        Gate::authorize('view', $course);

        return view('lms.course', [
            'course' => $course->load(['lessons.topics', 'liveSessions', 'instructors', 'programs']),
            'canTeach' => Gate::allows('teach', $course),
            'tab' => $tab,
            'announcements' => Announcement::query()->for(request()->user())->where('course_id', $course->id)->with('author')->latest()->limit(5)->get(),
        ]);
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

    /**
     * Switch student view or instructor view on or off. Only ever a lower role:
     * an instructor can take student view, an admin either.
     */
    public function viewMode(Request $request): RedirectResponse
    {
        $user = $request->user();
        $mode = (string) $request->input('mode');

        if ($mode === 'exit') {
            $request->session()->forget(LmsViewMode::SESSION);

            return back();
        }

        abort_unless(in_array($mode, LmsViewMode::available($user), true), 403);
        $request->session()->put(LmsViewMode::SESSION, $mode);

        return back();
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
        return Course::query()->visibleTo($user)->with(['programs', 'instructors', 'semester'])->orderBy('code')->get();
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
}
