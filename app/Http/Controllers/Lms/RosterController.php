<?php

namespace App\Http\Controllers\Lms;

use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Models\Lms\Course;
use App\Models\User;
use App\Support\LmsViewMode;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Class rosters: every student a lecturer teaches, and each course's own
 * roster where its lecturers add, withdraw and reinstate students.
 */
class RosterController extends Controller
{
    /** All students across the courses this person teaches (admins: every college student). */
    public function index(Request $request): View
    {
        $user = $request->user();
        $role = LmsViewMode::role($user);
        abort_unless(in_array($role, ['instructor', 'admin'], true), 403);

        $search = Str::limit(trim((string) $request->query('q')), 100, '');
        $courseIds = $role === 'admin' ? null : DB::table('lms_course_instructors')->where('user_id', $user->id)->pluck('course_id');

        $students = User::query()
            ->where('account_type', AccountType::SchoolStudent->value)
            ->whereIn('id', DB::table('lms_enrollments')->where('status', 'enrolled')
                ->when($courseIds !== null, fn ($q) => $q->whereIn('course_id', $courseIds))->select('user_id'))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('name', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('student_number', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('email', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->orderByRaw('student_number is null')->orderBy('student_number')->orderBy('name')
            ->paginate(60)->withQueryString();

        // The courses each listed student takes with this lecturer.
        $courses = DB::table('lms_enrollments as e')->join('lms_courses as c', 'c.id', '=', 'e.course_id')
            ->whereIn('e.user_id', $students->pluck('id'))->where('e.status', 'enrolled')
            ->when($courseIds !== null, fn ($q) => $q->whereIn('e.course_id', $courseIds))
            ->orderBy('c.code')->get(['e.user_id', 'c.id', 'c.code'])->groupBy('user_id');

        $programs = \App\Models\Lms\Program::whereIn('id', $students->pluck('lms_program_id')->filter())->get()->keyBy('id');
        $intakes = \App\Models\Lms\Intake::whereIn('id', $students->pluck('lms_intake_id')->filter())->get()->keyBy('id');

        return view('lms.roster.index', compact('students', 'courses', 'programs', 'intakes', 'search'));
    }

    /** One course's roster: enrolled and withdrawn students, and its lecturers. */
    public function course(Request $request, Course $course): View
    {
        Gate::authorize('teach', $course);

        $filter = in_array($request->query('show'), ['enrolled', 'withdrawn', 'all'], true) ? $request->query('show') : 'enrolled';
        $all = $course->rosterStudents()
            ->orderByRaw('student_number is null')->orderBy('student_number')->orderBy('name')->get();

        return view('lms.roster.course', [
            'course' => $course->load('instructors'),
            'canTeach' => true,
            'filter' => $filter,
            'students' => $filter === 'all' ? $all : $all->where('pivot.status', $filter)->values(),
            'counts' => ['enrolled' => $all->where('pivot.status', 'enrolled')->count(), 'withdrawn' => $all->where('pivot.status', 'withdrawn')->count()],
            'programs' => \App\Models\Lms\Program::whereIn('id', $all->pluck('lms_program_id')->filter())->get()->keyBy('id'),
        ]);
    }

    /** How every enrolled student is doing, with a status to spot who needs help. */
    public function progress(Request $request, Course $course): View
    {
        Gate::authorize('teach', $course);

        $rows = \App\Support\CourseProgress::for($course);
        $status = in_array($request->query('status'), \App\Support\CourseProgress::STATUSES, true) ? $request->query('status') : null;
        $sort = in_array($request->query('sort'), ['status', 'number', 'grade', 'submitted'], true) ? $request->query('sort') : 'status';
        $order = array_flip(\App\Support\CourseProgress::STATUSES);

        $shown = $rows->when($status, fn ($r) => $r->where('status', $status))
            ->sortBy(match ($sort) {
                'number' => fn ($r) => [$r['student']->student_number === null, $r['student']->student_number, $r['student']->name],
                'grade' => fn ($r) => $r['grade'] ?? -1,
                'submitted' => fn ($r) => $r['submitted'],
                default => fn ($r) => [$order[$r['status']], $r['grade'] ?? -1],
            })->values();

        $graded = $rows->pluck('grade')->filter(fn ($g) => $g !== null);

        return view('lms.roster.progress', [
            'course' => $course,
            'canTeach' => true,
            'rows' => $shown,
            'status' => $status,
            'sort' => $sort,
            'counts' => $rows->countBy('status'),
            'total' => $rows->count(),
            'average' => $graded->isNotEmpty() ? round($graded->avg(), 1) : null,
            'labels' => \App\Support\CourseProgress::labels(),
        ]);
    }

    /** Add a college student by email or student number. */
    public function add(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('teach', $course);

        $data = $request->validate(['student' => ['required', 'string', 'max:255']]);
        $key = Str::lower(trim($data['student']));
        $student = User::where('account_type', AccountType::SchoolStudent->value)
            ->where(fn ($q) => $q->where('email', $key)->orWhere('student_number', trim($data['student'])))->first();

        if (! $student || ! $student->is_active) {
            return back()->withErrors(['student' => __('No active college student has this email or student number.')])->withInput();
        }

        $course->enrol([$student->id]);

        return back()->with('success', __(':name is enrolled.', ['name' => $student->name]));
    }

    /** Withdraw: the student loses access; their work stays, ready if they are reinstated. */
    public function withdraw(Course $course, User $student): RedirectResponse
    {
        Gate::authorize('teach', $course);

        $changed = DB::table('lms_enrollments')->where('course_id', $course->id)->where('user_id', $student->id)->where('status', 'enrolled')
            ->update(['status' => 'withdrawn', 'withdrawn_at' => now(), 'updated_at' => now()]);
        abort_unless($changed, 404);

        return back()->with('success', __(':name was withdrawn. Their work is kept.', ['name' => $student->name]));
    }

    public function reinstate(Course $course, User $student): RedirectResponse
    {
        Gate::authorize('teach', $course);

        $changed = DB::table('lms_enrollments')->where('course_id', $course->id)->where('user_id', $student->id)->where('status', 'withdrawn')
            ->update(['status' => 'enrolled', 'withdrawn_at' => null, 'updated_at' => now()]);
        abort_unless($changed, 404);

        return back()->with('success', __(':name is enrolled again.', ['name' => $student->name]));
    }
}
