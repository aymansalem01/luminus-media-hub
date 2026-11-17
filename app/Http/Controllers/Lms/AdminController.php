<?php

namespace App\Http\Controllers\Lms;

use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Models\Lms\Course;
use App\Models\Lms\Program;
use App\Models\Role;
use App\Models\User;
use App\Notifications\SetPasswordNotification;
use App\Support\CsvReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Admin-only LMS setup: courses, instructors, enrolment, and CSV imports.
 */
class AdminController extends Controller
{
    private const CSV_RULES = ['required', 'file', 'max:2048', 'mimes:csv,txt'];

    private const TEMPLATES = [
        'courses' => "subject_code,title_en,title_ar,program,instructor_emails,status\nFILM101,Introduction to Film,مقدمة في السينما,Film (BA),instructor@example.com,published\nUNI101,Arabic Language,اللغة العربية,University,,published\n",
        'students' => "student_number,name,email,program,subject_codes\n20261001,Sara Ahmad,sara@example.com,Film (BA),FILM101 UNI101\n",
    ];

    public function index(Request $request): View
    {
        Gate::authorize('administer', Course::class);

        $type = in_array($request->query('type'), ['program', 'university'], true) ? $request->query('type') : null;

        return view('lms.admin.courses', [
            'courses' => Course::with('program')->withCount(['students', 'instructors'])
                ->when($type, fn ($q) => $q->where('is_university_requirement', $type === 'university'))
                ->orderBy('code')->get(),
            'programs' => $this->orderedPrograms(),
            'type' => $type,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('administer', Course::class);

        $course = Course::create($this->courseData($request));

        return redirect()->route('lms.admin.course', $course)->with('success', __('Course created.'));
    }

    public function edit(Course $course): View
    {
        Gate::authorize('administer', Course::class);

        return view('lms.admin.course', [
            'course' => $course->load(['instructors', 'students']),
            'programs' => Program::orderBy('name_en')->get(),
        ]);
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('administer', Course::class);

        $course->update($this->courseData($request, $course));

        return back()->with('success', __('Course updated.'));
    }

    public function programs(): View
    {
        Gate::authorize('administer', Course::class);

        return view('lms.admin.programs', ['programs' => $this->orderedPrograms(withCounts: true)]);
    }

    public function storeProgram(Request $request): RedirectResponse
    {
        Gate::authorize('administer', Course::class);

        Program::create($this->programData($request));

        return back()->with('success', __('Program added.'));
    }

    public function updateProgram(Request $request, Program $program): RedirectResponse
    {
        Gate::authorize('administer', Course::class);

        $program->update($this->programData($request, $program));

        return back()->with('success', __('Program saved.'));
    }

    public function destroyProgram(Program $program): RedirectResponse
    {
        Gate::authorize('administer', Course::class);

        $program->delete();

        return back()->with('success', __('Program deleted.'));
    }

    /** @return \Illuminate\Database\Eloquent\Collection<int, Program> */
    private function orderedPrograms(bool $withCounts = false)
    {
        $order = array_keys(config('lms.qualifications'));

        return Program::query()->when($withCounts, fn ($q) => $q->withCount(['courses', 'students']))->orderBy('name_en')->get()
            ->sortBy(fn (Program $program) => [array_search($program->qualification, $order, true) === false ? 99 : array_search($program->qualification, $order, true), $program->name_en])
            ->values();
    }

    /** @return array<string, mixed> */
    private function programData(Request $request, ?Program $program = null): array
    {
        $data = $request->validate([
            'qualification' => ['required', Rule::in(array_keys(config('lms.qualifications')))],
            'name_en' => ['required', 'string', 'max:255', Rule::unique('lms_programs', 'name_en')->where('qualification', $request->input('qualification'))->ignore($program?->id)],
            'name_ar' => ['required', 'string', 'max:255'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
        ]);

        return $data;
    }

    /**
     * Add an instructor or a student to a course by email.
     */
    public function addMember(Request $request, Course $course, string $kind): RedirectResponse
    {
        Gate::authorize('administer', Course::class);
        abort_unless(in_array($kind, ['instructors', 'students'], true), 404);

        $data = $request->validate(['email' => ['required', 'email', 'max:255']]);
        $user = User::where('email', Str::lower($data['email']))->first();

        $wanted = $kind === 'students' ? AccountType::SchoolStudent : AccountType::Staff;
        if (! $user || $user->account_type !== $wanted || ($kind === 'instructors' && ! $user->isInstructor() && ! $user->isAdmin())) {
            return back()->withErrors(['email' => $kind === 'students'
                ? __('No college student account has this email.')
                : __('No instructor account has this email.')])->withInput();
        }

        $course->{$kind}()->syncWithoutDetaching([$user->id]);

        return back()->with('success', __(':name was added.', ['name' => $user->name]));
    }

    public function removeMember(Course $course, string $kind, User $user): RedirectResponse
    {
        Gate::authorize('administer', Course::class);
        abort_unless(in_array($kind, ['instructors', 'students'], true), 404);

        $course->{$kind}()->detach($user->id);

        return back()->with('success', __(':name was removed.', ['name' => $user->name]));
    }

    public function template(string $type): StreamedResponse
    {
        Gate::authorize('administer', Course::class);
        abort_unless(isset(self::TEMPLATES[$type]), 404);

        // The BOM makes Excel open the Arabic text correctly.
        return response()->streamDownload(fn () => print ("\xEF\xBB\xBF".self::TEMPLATES[$type]), "lms-{$type}-template.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Courses CSV: code, title_en, title_ar, program, instructor_emails, status.
     * Existing codes are updated; new ones are created.
     */
    public function importCourses(Request $request): RedirectResponse
    {
        Gate::authorize('administer', Course::class);
        $request->validate(['file' => self::CSV_RULES]);

        $csv = CsvReader::read($request->file('file')->getRealPath(), ['title_en', 'title_ar']);
        if ($csv['error']) {
            return back()->withErrors(['file' => $csv['error']]);
        }

        $report = ['created' => 0, 'updated' => 0, 'problems' => []];

        DB::transaction(function () use ($csv, &$report) {
            foreach ($csv['rows'] as $line => $row) {
                $code = Str::upper($row['subject_code'] ?? $row['code'] ?? '');
                if (! preg_match('/^[A-Z0-9][A-Z0-9._-]{1,31}$/', $code) || $row['title_en'] === '' || $row['title_ar'] === '') {
                    $report['problems'][] = __('Line :line: the subject code and both titles are required.', ['line' => $line]);

                    continue;
                }

                $programText = trim($row['program'] ?? '');
                $isUniversity = in_array(Str::lower($programText), ['university', 'university requirement', 'متطلب جامعة', 'الجامعة'], true);
                $program = null;
                if ($programText !== '' && ! $isUniversity) {
                    $program = Program::findForImport($programText);
                    if (! $program) {
                        $report['problems'][] = __('Line :line: no single program matches :program. Add the level, for example "Film (BA)".', ['line' => $line, 'program' => $programText]);
                    }
                }

                $course = Course::updateOrCreate(['code' => $code], [
                    'title_en' => mb_substr($row['title_en'], 0, 255),
                    'title_ar' => mb_substr($row['title_ar'], 0, 255),
                    'program_id' => $program?->id,
                    'is_university_requirement' => $isUniversity,
                    'status' => ($row['status'] ?? '') === Course::STATUS_PUBLISHED ? Course::STATUS_PUBLISHED : Course::STATUS_DRAFT,
                ]);
                $report[$course->wasRecentlyCreated ? 'created' : 'updated']++;

                foreach (CsvReader::list($row['instructor_emails'] ?? '') as $email) {
                    $instructor = User::where('email', Str::lower($email))->where('account_type', AccountType::Staff->value)->first();
                    if ($instructor && ($instructor->isInstructor() || $instructor->isAdmin())) {
                        $course->instructors()->syncWithoutDetaching([$instructor->id]);
                    } else {
                        $report['problems'][] = __('Line :line: :email is not an instructor account.', ['line' => $line, 'email' => $email]);
                    }
                }
            }
        });

        return back()->with('import', $report + ['title' => __('Courses import')]);
    }

    /**
     * Student list CSV: student_number, name, email, program, subject_codes. Creates college student
     * accounts that don't exist yet (each gets a set-password email) and
     * enrols everyone in the listed courses.
     */
    public function importStudents(Request $request): RedirectResponse
    {
        Gate::authorize('administer', Course::class);
        $request->validate(['file' => self::CSV_RULES]);

        $csv = CsvReader::read($request->file('file')->getRealPath(), ['name', 'email']);
        if ($csv['error']) {
            return back()->withErrors(['file' => $csv['error']]);
        }

        $courses = Course::pluck('id', 'code');
        $report = ['created' => 0, 'updated' => 0, 'problems' => []];
        $newUsers = [];

        DB::transaction(function () use ($csv, $courses, &$report, &$newUsers) {
            foreach ($csv['rows'] as $line => $row) {
                $email = Str::lower($row['email']);
                if ($row['name'] === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
                    $report['problems'][] = __('Line :line: a name and a valid email are required.', ['line' => $line]);

                    continue;
                }

                $number = trim((string) ($row['student_number'] ?? ''));
                if ($number !== '' && ! preg_match('/^[A-Za-z0-9._-]{1,32}$/', $number)) {
                    $report['problems'][] = __('Line :line: the student number :number is not valid.', ['line' => $line, 'number' => $number]);

                    continue;
                }

                $user = User::where('email', $email)->first();
                // A student number already given to someone else is never moved.
                $holder = $number !== '' ? User::where('student_number', $number)->first() : null;
                if ($holder && ! $holder->is($user)) {
                    $report['problems'][] = __('Line :line: student number :number already belongs to :email.', ['line' => $line, 'number' => $number, 'email' => $holder->email]);

                    continue;
                }

                if ($user && $user->account_type !== AccountType::SchoolStudent) {
                    // Never turn a staff, short-course or buyer account into an LMS student.
                    $report['problems'][] = __('Line :line: :email belongs to another kind of account.', ['line' => $line, 'email' => $email]);

                    continue;
                }

                if (! $user) {
                    $user = new User;
                    $user->forceFill([
                        'name' => mb_substr($row['name'], 0, 255),
                        'student_number' => $number !== '' ? $number : null,
                        'email' => $email,
                        'account_type' => AccountType::SchoolStudent,
                        'role_id' => Role::idFor(Role::STUDENT),
                        'password' => Hash::make(Str::random(64)),
                    ])->save();
                    $newUsers[] = $user;
                    $report['created']++;
                } else {
                    if ($number !== '' && $user->student_number !== $number) {
                        $user->forceFill(['student_number' => $number])->save();
                    }
                    $report['updated']++;
                }

                if (($row['program'] ?? '') !== '') {
                    $program = Program::findForImport($row['program']);
                    if ($program) {
                        $user->forceFill(['lms_program_id' => $program->id])->save();
                    } else {
                        $report['problems'][] = __('Line :line: no single program matches :program. Add the level, for example "Film (BA)".', ['line' => $line, 'program' => $row['program']]);
                    }
                }

                foreach (CsvReader::list($row['subject_codes'] ?? $row['course_codes'] ?? '') as $code) {
                    if ($courseId = $courses[Str::upper($code)] ?? null) {
                        DB::table('lms_enrollments')->insertOrIgnore(['course_id' => $courseId, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
                    } else {
                        $report['problems'][] = __('Line :line: no subject with code :code.', ['line' => $line, 'code' => $code]);
                    }
                }
            }
        });

        // Emails go out only after everything saved correctly.
        foreach ($newUsers as $user) {
            $user->notify(new SetPasswordNotification(Password::broker()->createToken($user)));
        }

        return back()->with('import', $report + ['title' => __('Student list import')]);
    }

    /** @return array<string, mixed> */
    private function courseData(Request $request, ?Course $course = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', 'regex:/^[A-Za-z0-9][A-Za-z0-9._-]+$/', Rule::unique('lms_courses', 'code')->ignore($course?->id)],
            'intake' => ['nullable', 'string', 'max:100'],
            'title_en' => ['required', 'string', 'max:255'],
            'title_ar' => ['required', 'string', 'max:255'],
            'description_en' => ['nullable', 'string', 'max:5000'],
            'description_ar' => ['nullable', 'string', 'max:5000'],
            'program_id' => ['nullable', 'integer', Rule::exists('lms_programs', 'id')],
            'is_university_requirement' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in([Course::STATUS_DRAFT, Course::STATUS_PUBLISHED])],
        ]);
        $data['code'] = Str::upper($data['code']);
        $data['is_university_requirement'] = (bool) ($data['is_university_requirement'] ?? false);
        if ($data['is_university_requirement']) {
            // A university requirement belongs to no single program.
            $data['program_id'] = null;
        }

        return $data;
    }
}
