<?php

namespace App\Http\Controllers\Lms;

use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Models\Lms\Course;
use App\Models\Lms\GradeEntry;
use App\Models\Lms\Intake;
use App\Models\Lms\Program;
use App\Models\Lms\Semester;
use App\Models\Lms\Submission;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** Admin overview of the college LMS: people, courses, work and where students are. */
class AnalyticsController extends Controller
{
    public function index(): View
    {
        Gate::authorize('administer', Course::class);

        $students = User::where('account_type', AccountType::SchoolStudent->value)->where('is_active', true);
        $current = Semester::current();

        $byProgram = (clone $students)->select('lms_program_id', DB::raw('count(*) as total'))->groupBy('lms_program_id')->pluck('total', 'lms_program_id');
        $programs = Program::whereIn('id', $byProgram->keys()->filter())->get()->keyBy('id');
        $byIntake = (clone $students)->whereNotNull('lms_intake_id')->select('lms_intake_id', DB::raw('count(*) as total'))->groupBy('lms_intake_id')->pluck('total', 'lms_intake_id');
        $intakes = Intake::whereIn('id', $byIntake->keys())->get()->keyBy('id');

        return view('lms.analytics', [
            'current' => $current,
            'stats' => [
                [__('College students'), (clone $students)->count()],
                [__('Staff'), User::where('account_type', AccountType::Staff->value)->where('is_active', true)->count()],
                [$current ? __('Courses in :code', ['code' => $current->code]) : __('Courses running'), $current ? Course::where('semester_id', $current->id)->count() : Course::whereNotNull('intake_id')->count()],
                [__('Study plan subjects'), Course::whereNull('intake_id')->count()],
                [__('Work handed in'), Submission::whereNotNull('submitted_at')->count()],
                [__('Grades released'), GradeEntry::whereNotNull('released_at')->count()],
            ],
            'byProgram' => $byProgram->map(fn ($n, $id) => ['label' => $programs->get($id)?->label() ?? __('No program'), 'value' => $n])->sortByDesc('value')->values(),
            'byIntake' => $byIntake->map(fn ($n, $id) => ['label' => $intakes->get($id)?->code ?? '—', 'value' => $n])->sortByDesc('value')->values(),
            'topCourses' => Course::withCount('students')->whereNotNull('intake_id')
                ->when($current, fn ($q) => $q->where('semester_id', $current->id))
                ->orderByDesc('students_count')->limit(10)->get()
                ->map(fn (Course $c) => ['label' => $c->code.' · '.$c->translated('title'), 'value' => $c->students_count, 'url' => route('lms.course.roster', $c)]),
        ]);
    }
}
