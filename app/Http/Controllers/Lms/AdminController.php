<?php

namespace App\Http\Controllers\Lms;

use App\Enums\AccountType;
use App\Http\Controllers\Controller;
use App\Models\Lms\Course;
use App\Models\Lms\Intake;
use App\Models\Lms\Program;
use App\Models\Lms\Semester;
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
 * Admin-only LMS setup: programs, courses, instructors, enrolment, and CSV imports.
 * The CSV imports read the college study plan files as they are.
 */
class AdminController extends Controller
{
    private const CSV_RULES = ['required', 'file', 'max:2048', 'mimes:csv,txt'];

    private const CODE_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._-]{0,31}$/';

    private const TEMPLATES = [
        'programs' => "code,name_en,name_ar,qualification,credit_hours,description_en\n6101,Digital Filmmaking,صناعة الأفلام الرقمية,Diploma 2,72,\n",
        'courses' => "course_code,title_en,title_ar,course_type,credit_hours,prerequisites,programs,instructor_emails,status\n020000991,Arabic 99,العربية 99,university,3,,6101;M253,,draft\n610111401,Film Language,لغة الفيلم,program,3,,6101,instructor@example.com,draft\n610111402,Cinematography,التصوير السينمائي,program,3,610111401,6101,,draft\n",
        'students' => "student_number,name,email,program,subject_codes,intake\n20261001,Sara Ahmad,sara@example.com,6101,,F1026\n",
    ];

    public function index(Request $request): View
    {
        Gate::authorize('administer', Course::class);

        $type = array_key_exists((string) $request->query('type'), config('lms.requirements')) ? $request->query('type') : null;
        $programId = $request->integer('program') ?: null;
        // "subjects" = the study plan masters only; otherwise an intake id.
        $intake = $request->query('intake') === 'subjects' ? 'subjects' : ($request->integer('intake') ?: null);
        $semesterId = $request->integer('semester') ?: null;
        $search = Str::limit(trim((string) $request->query('q')), 100, '');

        $courses = Course::with(['programs', 'semester'])->withCount(['students', 'instructors'])
            ->when($type, fn ($q) => $q->where('requirement', $type))
            ->when($programId, fn ($q) => $q->whereHas('programs', fn ($q) => $q->whereKey($programId)))
            ->when($intake === 'subjects', fn ($q) => $q->whereNull('intake_id'))
            ->when(is_int($intake), fn ($q) => $q->where('intake_id', $intake))
            ->when($semesterId, fn ($q) => $q->where('semester_id', $semesterId))
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('code', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('title_en', 'like', '%'.addcslashes($search, '%_\\').'%')
                ->orWhere('title_ar', 'like', '%'.addcslashes($search, '%_\\').'%')))
            ->orderBy('code')->paginate(50)->withQueryString();

        return view('lms.admin.courses', [
            'courses' => $courses,
            'programs' => $this->orderedPrograms(),
            'intakes' => Intake::orderByDesc('starts_on')->orderBy('code')->get(),
            'semesters' => Semester::orderByDesc('starts_on')->get(),
            'filters' => ['type' => $type, 'program' => $programId, 'intake' => $intake, 'semester' => $semesterId, 'q' => $search],
        ]);
    }

    /**
     * Publish, or put back to draft, several courses at once from the list.
     */
    public function bulkStatus(Request $request): RedirectResponse
    {
        Gate::authorize('administer', Course::class);

        $data = $request->validate([
            'course_ids' => ['required', 'array', 'max:500'],
            'course_ids.*' => ['integer'],
            'status' => ['required', Rule::in([Course::STATUS_DRAFT, Course::STATUS_PUBLISHED])],
        ], ['course_ids.required' => __('Tick at least one course first.')]);

        $count = Course::whereIn('id', $data['course_ids'])->update(['status' => $data['status'], 'updated_at' => now()]);

        return back()->with('success', $data['status'] === Course::STATUS_PUBLISHED
            ? trans_choice('{1} 1 course published. Its students can see it now.|[2,*] :count courses published. Their students can see them now.', $count, ['count' => $count])
            : trans_choice('{1} 1 course is a draft again.|[2,*] :count courses are drafts again.', $count, ['count' => $count]));
    }

    public function imports(): View
    {
        Gate::authorize('administer', Course::class);

        return view('lms.admin.imports', [
            'programs' => $this->orderedPrograms(),
            'intakes' => Intake::with('program')->orderByDesc('starts_on')->orderBy('code')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('administer', Course::class);

        [$data, $programIds, $prerequisiteIds] = $this->courseData($request);
        $course = DB::transaction(function () use ($data, $programIds, $prerequisiteIds) {
            $course = Course::create($data);
            $course->programs()->sync($programIds);
            $course->prerequisites()->sync($prerequisiteIds);

            return $course;
        });

        return redirect()->route('lms.admin.course', $course)->with('success', __('Course created.'));
    }

    public function edit(Course $course): View
    {
        Gate::authorize('administer', Course::class);

        return view('lms.admin.course', [
            'course' => $course->load(['instructors', 'students', 'programs', 'prerequisites']),
            'programs' => $this->orderedPrograms(),
            'intakes' => Intake::orderByDesc('starts_on')->orderBy('code')->get(),
            'semesters' => Semester::orderByDesc('starts_on')->get(),
        ]);
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('administer', Course::class);

        [$data, $programIds, $prerequisiteIds] = $this->courseData($request, $course);
        DB::transaction(function () use ($course, $data, $programIds, $prerequisiteIds) {
            $course->update($data);
            $course->programs()->sync($programIds);
            $course->prerequisites()->sync($prerequisiteIds);
        });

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
        $rank = fn (?string $level) => ($i = array_search($level, $order, true)) === false ? 99 : $i;

        return Program::query()->when($withCounts, fn ($q) => $q->withCount(['courses', 'students']))->orderBy('name_en')->get()
            ->sortBy(fn (Program $program) => [$rank($program->qualification), $program->translated('name')])
            ->values();
    }

    /** @return array<string, mixed> */
    private function programData(Request $request, ?Program $program = null): array
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'regex:'.self::CODE_PATTERN, Rule::unique('lms_programs', 'code')->ignore($program?->id)],
            'intake_prefix' => ['nullable', 'string', 'regex:/^[A-Za-z]{1,8}$/'],
            'qualification' => ['required', Rule::in(array_keys(config('lms.qualifications')))],
            'credit_hours' => ['nullable', 'integer', 'min:1', 'max:400'],
            'name_en' => ['nullable', 'required_without:name_ar', 'string', 'max:255', Rule::unique('lms_programs', 'name_en')->where('qualification', $request->input('qualification'))->ignore($program?->id)],
            'name_ar' => ['nullable', 'required_without:name_en', 'string', 'max:255'],
            'description_en' => ['nullable', 'string', 'max:2000'],
            'description_ar' => ['nullable', 'string', 'max:2000'],
        ]);
        $data['name_en'] ??= '';
        $data['name_ar'] ??= '';
        $data['intake_prefix'] = isset($data['intake_prefix']) ? Str::upper($data['intake_prefix']) : null;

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

        $kind === 'students' ? $course->enrol([$user->id]) : $course->instructors()->syncWithoutDetaching([$user->id]);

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
     * Programs CSV, as the study plan export writes it: code, name, description
     * (credit hours are read from "72 credit hours" in it). Also accepted:
     * name_en, name_ar, qualification, credit_hours. A known code is updated.
     */
    public function importPrograms(Request $request): RedirectResponse
    {
        Gate::authorize('administer', Course::class);
        $request->validate(['file' => self::CSV_RULES]);

        $csv = CsvReader::read($request->file('file')->getRealPath(), []);
        if ($error = $csv['error'] ?? $this->missingColumns($csv['rows'], [['name', 'name_en', 'name_ar']])) {
            return back()->withErrors(['file' => $error]);
        }

        $report = ['created' => 0, 'updated' => 0, 'problems' => []];

        DB::transaction(function () use ($csv, &$report) {
            foreach ($csv['rows'] as $line => $row) {
                $code = trim($row['code'] ?? '');
                [$nameEn, $nameAr] = $this->splitByLanguage($row['name'] ?? '', $row['name_en'] ?? '', $row['name_ar'] ?? '');
                if (($nameEn === '' && $nameAr === '') || ($code !== '' && ! preg_match(self::CODE_PATTERN, $code))) {
                    $report['problems'][] = __('Line :line: a name is required, and the code may use only letters, numbers, dots and dashes.', ['line' => $line]);

                    continue;
                }

                $program = $code !== '' ? Program::firstOrNew(['code' => $code]) : (Program::findForImport($nameEn ?: $nameAr) ?? new Program);
                if ($nameEn !== '') {
                    $program->name_en = mb_substr($nameEn, 0, 255);
                }
                if ($nameAr !== '') {
                    $program->name_ar = mb_substr($nameAr, 0, 255);
                }
                $program->name_en ??= '';
                $program->name_ar ??= '';

                $description = $row['description_en'] ?? $row['description'] ?? '';
                if ($description !== '') {
                    $program->description_en = mb_substr($description, 0, 2000);
                }
                if (($row['description_ar'] ?? '') !== '') {
                    $program->description_ar = mb_substr($row['description_ar'], 0, 2000);
                }

                $hours = $row['credit_hours'] ?? (preg_match('/(\d{1,3})\s*credit\s*hours?/i', $description, $m) ? $m[1] : '');
                if (ctype_digit((string) $hours) && (int) $hours > 0 && (int) $hours <= 400) {
                    $program->credit_hours = (int) $hours;
                }

                if (($row['qualification'] ?? '') !== '') {
                    $level = $this->qualificationFromText($row['qualification']);
                    if ($level) {
                        $program->qualification = $level;
                    } else {
                        $report['problems'][] = __('Line :line: unknown qualification :value.', ['line' => $line, 'value' => $row['qualification']]);
                    }
                }

                $isNew = ! $program->exists;
                $program->save();
                $report[$isNew ? 'created' : 'updated']++;
            }

            $unset = Program::whereNull('qualification')->count();
            if ($unset > 0) {
                $report['problems'][] = trans_choice('{1} One program has no qualification level yet. Set it below.|[2,*] :count programs have no qualification level yet. Set them below.', $unset, ['count' => $unset]);
            }
        });

        return back()->with('import', $report + ['title' => __('Programs import')]);
    }

    /**
     * Courses CSV. Reads the study plan export as it is (course_code, title,
     * course_type, credit_hours, prerequisites, programs) and the older layout
     * (subject_code, title_en, title_ar, program, instructor_emails, status).
     * Existing codes are updated; new ones are created as drafts.
     */
    public function importCourses(Request $request): RedirectResponse
    {
        Gate::authorize('administer', Course::class);
        $request->validate(['file' => self::CSV_RULES]);

        $csv = CsvReader::read($request->file('file')->getRealPath(), []);
        if ($error = $csv['error'] ?? $this->missingColumns($csv['rows'], [['course_code', 'subject_code', 'code'], ['title', 'title_en', 'title_ar', 'course_name']])) {
            return back()->withErrors(['file' => $error]);
        }

        $report = ['created' => 0, 'updated' => 0, 'problems' => []];

        DB::transaction(function () use ($csv, &$report) {
            $prerequisites = [];

            foreach ($csv['rows'] as $line => $row) {
                $code = Str::upper($row['course_code'] ?? $row['subject_code'] ?? $row['code'] ?? '');
                $title = preg_replace('/^'.preg_quote($code, '/').'\s*[-–:]\s*/iu', '', $row['title'] ?? $row['course_name'] ?? '');
                [$titleEn, $titleAr] = $this->splitByLanguage($title, $row['title_en'] ?? '', $row['title_ar'] ?? '');

                if (! preg_match(self::CODE_PATTERN, $code) || ($titleEn === '' && $titleAr === '')) {
                    $report['problems'][] = __('Line :line: the subject code and a title are required.', ['line' => $line]);

                    continue;
                }

                // What kind of requirement: course_type, or "University" in the old program column.
                $typeText = $row['course_type'] ?? $row['requirement'] ?? '';
                $legacyProgram = trim($row['program'] ?? '');
                $requirement = $typeText !== '' ? Course::requirementFromText($typeText) : Course::requirementFromText($legacyProgram);
                if ($typeText !== '' && ! $requirement) {
                    $report['problems'][] = __('Line :line: unknown course type :value; it was saved as a program requirement.', ['line' => $line, 'value' => $typeText]);
                }
                $requirement ??= Course::REQUIREMENT_PROGRAM;

                $course = Course::firstOrNew(['code' => $code]);
                $isNew = ! $course->exists;
                if ($titleEn !== '' || $isNew) {
                    $course->title_en = mb_substr($titleEn, 0, 255);
                }
                if ($titleAr !== '' || $isNew) {
                    $course->title_ar = mb_substr($titleAr, 0, 255);
                }
                foreach (['description_en', 'description_ar'] as $field) {
                    if (($row[$field] ?? '') !== '') {
                        $course->{$field} = mb_substr($row[$field], 0, 5000);
                    }
                }
                if ($typeText !== '' || $legacyProgram !== '' || $isNew) {
                    $course->requirement = $requirement;
                }
                $hours = $row['credit_hours'] ?? '';
                if (ctype_digit($hours) && (int) $hours <= 60) {
                    $course->credit_hours = (int) $hours;
                }
                if (array_key_exists('status', $row) || $isNew) {
                    $course->status = ($row['status'] ?? '') === Course::STATUS_PUBLISHED ? Course::STATUS_PUBLISHED : Course::STATUS_DRAFT;
                }
                $course->save();
                $report[$isNew ? 'created' : 'updated']++;

                // Programs: "M253;6101" (codes or names), or one name in the old program column.
                $programTexts = array_key_exists('programs', $row)
                    ? array_values(array_filter(array_map('trim', preg_split('/[;|]+/', $row['programs']) ?: [])))
                    : ($legacyProgram !== '' && ! Course::requirementFromText($legacyProgram) ? [$legacyProgram] : null);
                if ($programTexts !== null) {
                    $ids = [];
                    foreach ($programTexts as $text) {
                        if ($program = Program::findForImport($text)) {
                            $ids[] = $program->id;
                        } else {
                            $report['problems'][] = __('Line :line: no single program matches :program. Use its code, or add the level, for example "Film (BA)".', ['line' => $line, 'program' => $text]);
                        }
                    }
                    $course->programs()->sync($ids);
                }

                if (array_key_exists('prerequisites', $row)) {
                    $prerequisites[$line] = [$course, array_map(fn ($c) => Str::upper($c), CsvReader::list($row['prerequisites']))];
                }

                foreach (CsvReader::list($row['instructor_emails'] ?? '') as $email) {
                    $instructor = User::where('email', Str::lower($email))->where('account_type', AccountType::Staff->value)->first();
                    if ($instructor && ($instructor->isInstructor() || $instructor->isAdmin())) {
                        $course->instructors()->syncWithoutDetaching([$instructor->id]);
                    } else {
                        $report['problems'][] = __('Line :line: :email is not an instructor account.', ['line' => $line, 'email' => $email]);
                    }
                }
            }

            // Prerequisites last, so a course may need one listed further down the file.
            $known = Course::pluck('id', 'code');
            foreach ($prerequisites as $line => [$course, $codes]) {
                $ids = [];
                foreach ($codes as $code) {
                    $id = $known[$code] ?? null;
                    if ($id && $id !== $course->id) {
                        $ids[] = $id;
                    } else {
                        $report['problems'][] = __('Line :line: prerequisite :code is not a course in the LMS.', ['line' => $line, 'code' => $code]);
                    }
                }
                $course->prerequisites()->sync($ids);
            }
        });

        return back()->with('import', $report + ['title' => __('Courses import')]);
    }

    /**
     * Student list CSV: email and name (or full_name), plus optional
     * student_number, program and subject_codes. Creates college student
     * accounts that don't exist yet (each gets a set-password email) and
     * enrols everyone in the listed courses. A program chosen on the form
     * applies to rows that don't name one.
     */
    public function importStudents(Request $request): RedirectResponse
    {
        Gate::authorize('administer', Course::class);
        $request->validate([
            'file' => self::CSV_RULES,
            'program_id' => ['nullable', 'integer', Rule::exists('lms_programs', 'id')],
            'intake_id' => ['nullable', 'integer', Rule::exists('lms_intakes', 'id')],
        ]);

        $csv = CsvReader::read($request->file('file')->getRealPath(), ['email']);
        if ($error = $csv['error'] ?? $this->missingColumns($csv['rows'], [['name', 'full_name']])) {
            return back()->withErrors(['file' => $error]);
        }

        $formIntake = $request->filled('intake_id') ? Intake::find($request->integer('intake_id')) : null;
        $formProgram = $request->filled('program_id') ? Program::find($request->integer('program_id')) : null;
        $courses = Course::pluck('id', 'code');
        $intakes = Intake::all()->keyBy('code');
        $report = ['created' => 0, 'updated' => 0, 'problems' => []];
        $newUsers = [];

        DB::transaction(function () use ($csv, $courses, $intakes, $formIntake, $formProgram, &$report, &$newUsers) {
            foreach ($csv['rows'] as $line => $row) {
                $email = Str::lower($row['email']);
                $name = $row['name'] ?? $row['full_name'] ?? '';
                if ($name === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255) {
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
                        'name' => mb_substr($name, 0, 255),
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

                $intake = $formIntake;
                if (($row['intake'] ?? '') !== '') {
                    $intake = $intakes[Str::upper($row['intake'])] ?? null;
                    if (! $intake) {
                        $report['problems'][] = __('Line :line: no intake with code :code.', ['line' => $line, 'code' => $row['intake']]);
                    }
                }
                if ($intake) {
                    $user->forceFill(['lms_intake_id' => $intake->id])->save();
                    // Join the intake's courses that are still running or about to start.
                    $openCourses = Course::where('intake_id', $intake->id)
                        ->where(fn ($q) => $q->whereNull('semester_id')->orWhereHas('semester', fn ($q) => $q->where('ends_on', '>=', now()->toDateString())))
                        ->pluck('id');
                    foreach ($openCourses as $courseId) {
                        DB::table('lms_enrollments')->insertOrIgnore(['course_id' => $courseId, 'user_id' => $user->id, 'created_at' => now(), 'updated_at' => now()]);
                    }
                }

                $program = $intake?->program ?? $formProgram;
                if (($row['program'] ?? '') !== '') {
                    $program = Program::findForImport($row['program']);
                    if (! $program) {
                        $report['problems'][] = __('Line :line: no single program matches :program. Use its code, or add the level, for example "Film (BA)".', ['line' => $line, 'program' => $row['program']]);
                    }
                }
                if ($program) {
                    $user->forceFill(['lms_program_id' => $program->id])->save();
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

    /**
     * @param  array<int, array<string, string>>  $rows
     * @param  array<int, array<int, string>>  $groups  each group needs at least one of its columns
     */
    private function missingColumns(array $rows, array $groups): ?string
    {
        $first = reset($rows);
        if ($first === false) {
            return null;
        }
        foreach ($groups as $group) {
            if (! array_intersect($group, array_keys($first))) {
                return __('Missing columns: :columns', ['columns' => implode(' / ', $group)]);
            }
        }

        return null;
    }

    /**
     * A single "title" column holds English or Arabic; put it on the right side.
     *
     * @return array{0: string, 1: string} [english, arabic]
     */
    private function splitByLanguage(string $single, string $english, string $arabic): array
    {
        $single = trim($single);
        if ($single !== '') {
            preg_match('/\p{Arabic}/u', $single) ? $arabic = $arabic ?: $single : $english = $english ?: $single;
        }

        return [trim($english), trim($arabic)];
    }

    private function qualificationFromText(string $text): ?string
    {
        $text = Str::lower(trim($text));
        foreach (config('lms.qualifications') as $key => $labels) {
            if (in_array($text, array_map(fn ($label) => Str::lower($label), [$key, $labels['en'], $labels['ar'], $labels['short']]), true)) {
                return $key;
            }
        }

        return null;
    }

    /** @return array{0: array<string, mixed>, 1: array<int, int>, 2: array<int, int>} course fields, program ids, prerequisite ids */
    private function courseData(Request $request, ?Course $course = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32', 'regex:'.self::CODE_PATTERN, Rule::unique('lms_courses', 'code')->ignore($course?->id)],
            'intake_id' => ['nullable', 'integer', Rule::exists('lms_intakes', 'id')],
            'semester_id' => ['nullable', 'integer', Rule::exists('lms_semesters', 'id')],
            'title_en' => ['nullable', 'required_without:title_ar', 'string', 'max:255'],
            'title_ar' => ['nullable', 'required_without:title_en', 'string', 'max:255'],
            'description_en' => ['nullable', 'string', 'max:5000'],
            'description_ar' => ['nullable', 'string', 'max:5000'],
            'requirement' => ['required', Rule::in(array_keys(config('lms.requirements')))],
            'credit_hours' => ['nullable', 'integer', 'min:0', 'max:60'],
            'program_ids' => ['nullable', 'array'],
            'program_ids.*' => ['integer', Rule::exists('lms_programs', 'id')],
            'prerequisite_codes' => ['nullable', 'string', 'max:500'],
            'status' => ['required', Rule::in([Course::STATUS_DRAFT, Course::STATUS_PUBLISHED])],
        ]);
        $data['code'] = Str::upper($data['code']);
        $data['title_en'] ??= '';
        $data['title_ar'] ??= '';
        $data['intake_id'] ??= null;
        $data['semester_id'] ??= null;
        // The intake code shows on cards and headers.
        $data['intake'] = $data['intake_id'] ? Intake::find($data['intake_id'])?->code : null;

        $codes = array_map(fn ($c) => Str::upper($c), CsvReader::list($data['prerequisite_codes'] ?? ''));
        $found = Course::whereIn('code', $codes)->when($course, fn ($q) => $q->whereKeyNot($course->id))->pluck('id', 'code');
        if ($missing = array_diff($codes, $found->keys()->all())) {
            throw \Illuminate\Validation\ValidationException::withMessages(['prerequisite_codes' => __('These codes are not courses in the LMS: :codes', ['codes' => implode(', ', $missing)])]);
        }

        $programIds = array_map('intval', $data['program_ids'] ?? []);
        unset($data['program_ids'], $data['prerequisite_codes']);

        return [$data, $programIds, $found->values()->all()];
    }
}
