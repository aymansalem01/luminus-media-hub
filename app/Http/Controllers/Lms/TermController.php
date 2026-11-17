<?php

namespace App\Http\Controllers\Lms;

use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Models\Lms\Course;
use App\Models\Lms\Intake;
use App\Models\Lms\Program;
use App\Models\Lms\Semester;
use App\Models\User;
use App\Support\CourseDuplicator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Admin only: semesters, intakes, and opening a semester for an intake —
 * which makes that intake's courses from the study plan subjects in one step.
 */
class TermController extends Controller
{
    private const CODE_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._-]{0,31}$/';

    public function index(): View
    {
        Gate::authorize('administer', Course::class);

        return view('lms.admin.terms', [
            'semesters' => Semester::withCount('courses')->orderByDesc('starts_on')->get(),
            'intakes' => Intake::with('program')->withCount(['students', 'courses'])->orderByDesc('starts_on')->orderBy('code')->get(),
            'programs' => Program::orderBy('name_en')->get(),
        ]);
    }

    // ── Semesters ────────────────────────────────────────────────────────

    public function storeSemester(Request $request): RedirectResponse
    {
        Gate::authorize('administer', Course::class);

        Semester::create($this->semesterData($request));

        return back()->with('success', __('Semester added.'));
    }

    public function updateSemester(Request $request, Semester $semester): RedirectResponse
    {
        Gate::authorize('administer', Course::class);

        $semester->update($this->semesterData($request, $semester));

        return back()->with('success', __('Semester saved.'));
    }

    public function destroySemester(Semester $semester): RedirectResponse
    {
        Gate::authorize('administer', Course::class);

        if ($semester->courses()->exists()) {
            return back()->withErrors(['semester' => __('This semester has courses. Move or delete them first.')]);
        }
        $semester->delete();

        return back()->with('success', __('Semester deleted.'));
    }

    /** @return array<string, mixed> */
    private function semesterData(Request $request, ?Semester $semester = null): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(Semester::TYPES))],
            'starts_on' => ['required', 'date'],
            'ends_on' => ['nullable', 'date', 'after:starts_on'],
            'code' => ['nullable', 'string', 'regex:'.self::CODE_PATTERN],
        ]);

        $start = Carbon::parse($data['starts_on']);
        $data['academic_year'] = Semester::academicYearFor($start);
        $data['ends_on'] ??= $start->copy()->addWeeks(Semester::WEEKS[$data['type']])->subDay()->toDateString();
        $data['code'] = Str::upper($data['code'] ?? '') ?: Semester::codeFor($data['type'], $data['academic_year']);

        if (Semester::where('code', $data['code'])->when($semester, fn ($q) => $q->whereKeyNot($semester->id))->exists()) {
            throw ValidationException::withMessages(['code' => __('A semester with code :code already exists.', ['code' => $data['code']])]);
        }

        return $data;
    }

    // ── Intakes ──────────────────────────────────────────────────────────

    public function storeIntake(Request $request): RedirectResponse
    {
        Gate::authorize('administer', Course::class);

        Intake::create($this->intakeData($request));

        return back()->with('success', __('Intake added.'));
    }

    public function updateIntake(Request $request, Intake $intake): RedirectResponse
    {
        Gate::authorize('administer', Course::class);

        $data = $this->intakeData($request, $intake);
        DB::transaction(function () use ($intake, $data) {
            $intake->update($data);
            // Its courses show the intake code; keep them in step.
            $intake->courses()->update(['intake' => $intake->code]);
        });

        return back()->with('success', __('Intake saved.'));
    }

    public function destroyIntake(Intake $intake): RedirectResponse
    {
        Gate::authorize('administer', Course::class);

        if ($intake->courses()->exists() || $intake->students()->exists()) {
            return back()->withErrors(['intake' => __('This intake has students or courses, so it cannot be deleted.')]);
        }
        $intake->delete();

        return back()->with('success', __('Intake deleted.'));
    }

    /** @return array<string, mixed> */
    private function intakeData(Request $request, ?Intake $intake = null): array
    {
        $data = $request->validate([
            'program_id' => ['required', 'integer', Rule::exists('lms_programs', 'id')],
            'starts_on' => ['required', 'date_format:Y-m'],
            'code' => ['nullable', 'string', 'regex:'.self::CODE_PATTERN],
        ]);

        $start = Carbon::createFromFormat('Y-m', $data['starts_on'])->startOfMonth();
        $data['starts_on'] = $start->toDateString();
        $data['code'] = Str::upper($data['code'] ?? '') ?: Intake::codeFor(Program::findOrFail($data['program_id']), $start);

        if (! $data['code']) {
            throw ValidationException::withMessages(['code' => __('Type a code, or give the program an intake prefix so the code is made for you.')]);
        }
        if (Intake::where('code', $data['code'])->when($intake, fn ($q) => $q->whereKeyNot($intake->id))->exists()) {
            throw ValidationException::withMessages(['code' => __('Intake :code already exists.', ['code' => $data['code']])]);
        }

        return $data;
    }

    // ── Open a semester for an intake ────────────────────────────────────

    /**
     * Choose an intake and a semester, then tick the subjects taught to that
     * intake this semester.
     */
    public function open(Request $request): View
    {
        Gate::authorize('administer', Course::class);

        $intake = $request->filled('intake') ? Intake::with('program')->find($request->integer('intake')) : null;
        $semester = $request->filled('semester') ? Semester::find($request->integer('semester')) : null;

        $subjects = collect();
        $opened = collect();
        if ($intake && $semester) {
            $subjects = Course::query()->whereNull('intake_id')
                ->whereHas('programs', fn ($q) => $q->whereKey($intake->program_id))
                ->orderByRaw("case requirement when 'university' then 1 when 'faculty' then 2 else 3 end")->orderBy('code')
                ->get();
            // Subjects this intake already has, and in which semester.
            $opened = Course::with('semester')->where('intake_id', $intake->id)->whereNotNull('subject_id')->get()->keyBy('subject_id');
        }

        return view('lms.admin.open-semester', [
            'intakes' => Intake::with('program')->orderByDesc('starts_on')->orderBy('code')->get(),
            'semesters' => Semester::orderByDesc('starts_on')->get(),
            'intake' => $intake,
            'semester' => $semester,
            'subjects' => $subjects,
            'opened' => $opened,
        ]);
    }

    public function openStore(Request $request, CourseDuplicator $duplicator): RedirectResponse
    {
        Gate::authorize('administer', Course::class);

        $data = $request->validate([
            'intake_id' => ['required', 'integer', Rule::exists('lms_intakes', 'id')],
            'semester_id' => ['required', 'integer', Rule::exists('lms_semesters', 'id')],
            'subject_ids' => ['required', 'array', 'max:60'],
            'subject_ids.*' => ['integer', Rule::exists('lms_courses', 'id')->whereNull('intake_id')],
            'publish' => ['nullable', 'boolean'],
        ]);
        $publish = (bool) ($data['publish'] ?? false);
        $intake = Intake::findOrFail($data['intake_id']);
        $semester = Semester::findOrFail($data['semester_id']);
        $studentIds = User::where('lms_intake_id', $intake->id)->where('account_type', AccountType::SchoolStudent->value)->pluck('id');

        $made = 0;
        $skipped = [];
        foreach (Course::whereIn('id', $data['subject_ids'])->orderBy('code')->get() as $subject) {
            $code = Str::limit($intake->code.'-'.$subject->code, 32, '');
            if (Course::where('code', $code)->orWhere(fn ($q) => $q->where('intake_id', $intake->id)->where('subject_id', $subject->id))->exists()) {
                $skipped[] = $subject->code;

                continue;
            }

            // Teach from the most recent run of this subject, so last year's improvements carry over.
            $source = $subject->offerings()->latest('id')->first() ?? $subject;

            DB::transaction(function () use ($duplicator, $source, $subject, $intake, $semester, $code, $studentIds, $publish) {
                $course = $duplicator->duplicate($source, [
                    'code' => $code,
                    'intake' => $intake->code,
                    'intake_id' => $intake->id,
                    'semester_id' => $semester->id,
                    'title_ar' => $subject->title_ar,
                    'title_en' => $subject->title_en,
                ], CourseDuplicator::PARTS);
                $course->students()->syncWithoutDetaching($studentIds);
                if ($publish) {
                    $course->update(['status' => Course::STATUS_PUBLISHED]);
                }
            });
            $made++;
        }

        $message = $publish
            ? __(':count courses opened and published for :intake in :semester. Its students can see them now.', ['count' => $made, 'intake' => $intake->code, 'semester' => $semester->code])
            : __(':count courses opened for :intake in :semester. They are drafts: tick them below and press Publish selected when they are ready.', ['count' => $made, 'intake' => $intake->code, 'semester' => $semester->code]);
        if ($skipped) {
            $message .= ' '.__('Already opened before: :codes.', ['codes' => implode(', ', $skipped)]);
        }

        return redirect()->route('lms.admin.index', ['intake' => $intake->id, 'semester' => $semester->id])->with('success', $message);
    }
}
