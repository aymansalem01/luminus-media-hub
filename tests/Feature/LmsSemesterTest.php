<?php

use App\Models\Lms\Course;
use App\Models\Lms\Intake;
use App\Models\Lms\Program;
use App\Models\Lms\Semester;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->admin = User::factory()->admin()->create();
    $this->film = Program::create(['code' => '6101', 'intake_prefix' => 'F', 'qualification' => 'diploma_2', 'name_en' => 'Digital Filmmaking', 'name_ar' => '']);

    // Two study plan subjects (masters) of the film program, one with a lesson to copy.
    $this->filmLanguage = Course::create(['code' => '610111401', 'title_en' => '', 'title_ar' => 'لغة الفيلم', 'requirement' => 'program', 'credit_hours' => 3]);
    $this->filmLanguage->programs()->attach($this->film);
    $this->filmLanguage->lessons()->create(['title_en' => 'The Shot', 'title_ar' => 'The Shot', 'position' => 1]);
    $this->arabic = Course::create(['code' => '020000991', 'title_en' => 'Arabic 99', 'title_ar' => '', 'requirement' => 'university', 'credit_hours' => 3]);
    $this->arabic->programs()->attach($this->film);
});

it('fills in the semester code, academic year and end date from the type and start date', function () {
    $this->actingAs($this->admin);

    $this->post(route('lms.admin.terms.semesters.store'), ['type' => 'first', 'starts_on' => '2026-10-04'])->assertSessionHasNoErrors();
    $this->post(route('lms.admin.terms.semesters.store'), ['type' => 'second', 'starts_on' => '2027-02-14'])->assertSessionHasNoErrors();
    $this->post(route('lms.admin.terms.semesters.store'), ['type' => 'summer', 'starts_on' => '2027-07-04'])->assertSessionHasNoErrors();
    $this->post(route('lms.admin.terms.semesters.store'), ['type' => 'first', 'starts_on' => '2026-10-11'])->assertSessionHasErrors('code');
    $this->post(route('lms.admin.terms.semesters.store'), ['type' => 'first', 'starts_on' => '2026-10-11', 'ends_on' => '2026-09-01'])->assertSessionHasErrors('ends_on');

    $first = Semester::where('code', '20261')->firstOrFail();
    $summer = Semester::where('code', '20263')->firstOrFail();
    expect($first->academic_year)->toBe('2026/2027')
        ->and($first->ends_on->toDateString())->toBe('2027-01-23')   // 16 weeks
        ->and(Semester::where('code', '20262')->exists())->toBeTrue()
        ->and($summer->ends_on->toDateString())->toBe('2027-08-28'); // 8 weeks

    $this->get(route('lms.admin.terms'))->assertOk()->assertSee('20261')->assertSee('2026/2027');
});

it('makes intake codes the way the college writes them', function () {
    $ba = Program::create(['code' => 'BA1', 'intake_prefix' => 'f', 'qualification' => 'ba', 'name_en' => 'Film BA', 'name_ar' => '']);
    $noPrefix = Program::create(['qualification' => 'diploma_1', 'name_en' => 'Audio', 'name_ar' => '']);
    $this->actingAs($this->admin);

    $this->post(route('lms.admin.terms.intakes.store'), ['program_id' => $this->film->id, 'starts_on' => '2026-10'])->assertSessionHasNoErrors();
    $this->post(route('lms.admin.terms.intakes.store'), ['program_id' => $ba->id, 'starts_on' => '2026-10'])->assertSessionHasNoErrors();
    $this->post(route('lms.admin.terms.intakes.store'), ['program_id' => $noPrefix->id, 'starts_on' => '2026-10'])->assertSessionHasErrors('code');
    $this->post(route('lms.admin.terms.intakes.store'), ['program_id' => $noPrefix->id, 'starts_on' => '2026-10', 'code' => 'a1026'])->assertSessionHasNoErrors();
    $this->post(route('lms.admin.terms.intakes.store'), ['program_id' => $this->film->id, 'starts_on' => '2026-10'])->assertSessionHasErrors('code');

    expect(Intake::pluck('code')->sort()->values()->all())->toBe(['A1026', 'BA1026-F', 'F1026']);
});

it('opens a semester for an intake: one course per ticked subject, copied and with the students enrolled', function () {
    $semester = Semester::create(['code' => '20261', 'type' => 'first', 'academic_year' => '2026/2027', 'starts_on' => now()->subWeek(), 'ends_on' => now()->addWeeks(15)]);
    $intake = Intake::create(['program_id' => $this->film->id, 'code' => 'F1026', 'starts_on' => '2026-10-01']);
    $students = User::factory()->schoolStudent()->count(3)->create(['lms_intake_id' => $intake->id]);
    $other = User::factory()->schoolStudent()->create();
    $this->actingAs($this->admin);

    $this->get(route('lms.admin.open', ['intake' => $intake->id, 'semester' => $semester->id]))->assertOk()->assertSee('610111401')->assertSee('020000991');

    $this->post(route('lms.admin.open.store'), ['intake_id' => $intake->id, 'semester_id' => $semester->id, 'subject_ids' => [$this->filmLanguage->id, $this->arabic->id]])
        ->assertRedirect();

    $offering = Course::where('code', 'F1026-610111401')->firstOrFail();
    expect($offering->subject_id)->toBe($this->filmLanguage->id)
        ->and($offering->intake_id)->toBe($intake->id)
        ->and($offering->semester_id)->toBe($semester->id)
        ->and($offering->intake)->toBe('F1026')
        ->and($offering->title_ar)->toBe('لغة الفيلم')
        ->and($offering->requirement)->toBe('program')
        ->and($offering->lessons()->count())->toBe(1)
        ->and($offering->students()->count())->toBe(3)
        ->and($offering->hasStudent($other))->toBeFalse()
        ->and(Course::where('code', 'F1026-020000991')->exists())->toBeTrue();

    // Opening the same subject again for this intake does nothing.
    $this->post(route('lms.admin.open.store'), ['intake_id' => $intake->id, 'semester_id' => $semester->id, 'subject_ids' => [$this->filmLanguage->id]]);
    expect(Course::count())->toBe(4);

    // Only masters can be opened, never an intake's course.
    $this->post(route('lms.admin.open.store'), ['intake_id' => $intake->id, 'semester_id' => $semester->id, 'subject_ids' => [$offering->id]])->assertSessionHasErrors('subject_ids.0');

    // The admin list filters by intake, semester and subjects only.
    $this->get(route('lms.admin.index', ['intake' => $intake->id]))->assertOk()->assertSee('F1026-610111401')->assertDontSee('>610111401<', false);
    $this->get(route('lms.admin.index', ['intake' => 'subjects']))->assertOk()->assertDontSee('F1026-610111401');
    $this->get(route('lms.admin.index', ['semester' => $semester->id, 'q' => 'Arabic']))->assertOk()->assertSee('F1026-020000991')->assertDontSee('F1026-610111401');

    // Only admins open semesters.
    $this->actingAs($students[0])->post(route('lms.admin.open.store'), ['intake_id' => $intake->id, 'semester_id' => $semester->id, 'subject_ids' => [$this->arabic->id]])->assertForbidden();
});

it('can publish while opening, and publish or unpublish several courses at once', function () {
    $semester = Semester::create(['code' => '20261', 'type' => 'first', 'academic_year' => '2026/2027', 'starts_on' => now()->subWeek(), 'ends_on' => now()->addWeeks(15)]);
    $intake = Intake::create(['program_id' => $this->film->id, 'code' => 'F1026', 'starts_on' => '2026-10-01']);
    $student = User::factory()->schoolStudent()->create(['lms_intake_id' => $intake->id]);
    $this->actingAs($this->admin);

    $this->post(route('lms.admin.open.store'), ['intake_id' => $intake->id, 'semester_id' => $semester->id, 'subject_ids' => [$this->filmLanguage->id], 'publish' => '1'])->assertRedirect();
    $this->post(route('lms.admin.open.store'), ['intake_id' => $intake->id, 'semester_id' => $semester->id, 'subject_ids' => [$this->arabic->id]])->assertRedirect();
    $published = Course::where('code', 'F1026-610111401')->firstOrFail();
    $draft = Course::where('code', 'F1026-020000991')->firstOrFail();
    expect($published->isPublished())->toBeTrue()->and($draft->isPublished())->toBeFalse();

    $this->get(route('lms.admin.index', ['intake' => $intake->id]))->assertOk()->assertSee(route('lms.admin.status'))->assertSee('name="course_ids[]"', false);
    $this->post(route('lms.admin.status'), ['status' => 'published'])->assertSessionHasErrors('course_ids');
    $this->post(route('lms.admin.status'), ['course_ids' => [$draft->id], 'status' => 'published'])->assertSessionHasNoErrors();
    expect($draft->fresh()->isPublished())->toBeTrue();
    $this->actingAs($student)->get(route('lms.home'))->assertSee('F1026-020000991');

    $this->actingAs($this->admin)->post(route('lms.admin.status'), ['course_ids' => [$draft->id, $published->id], 'status' => 'draft']);
    expect(Course::where('intake_id', $intake->id)->where('status', 'draft')->count())->toBe(2);

    // Only admins.
    $this->actingAs($student)->post(route('lms.admin.status'), ['course_ids' => [$draft->id], 'status' => 'published'])->assertForbidden();
});

it('makes a course read-only for students once its semester ends, and moves it to past', function () {
    $past = Semester::create(['code' => '20251', 'type' => 'first', 'academic_year' => '2025/2026', 'starts_on' => now()->subMonths(6), 'ends_on' => now()->subMonths(2)]);
    $now = Semester::create(['code' => '20262', 'type' => 'second', 'academic_year' => '2026/2027', 'starts_on' => now()->subWeek(), 'ends_on' => now()->addWeeks(15)]);
    $student = User::factory()->schoolStudent()->create();
    $instructor = User::factory()->instructor()->create();

    $old = Course::create(['code' => 'OLD1', 'title_en' => 'Old course', 'title_ar' => '', 'status' => 'published', 'semester_id' => $past->id]);
    $current = Course::create(['code' => 'NOW1', 'title_en' => 'Current course', 'title_ar' => '', 'status' => 'published', 'semester_id' => $now->id]);
    foreach ([$old, $current] as $course) {
        $course->students()->attach($student);
        $course->instructors()->attach($instructor);
    }
    $topic = \App\Models\Lms\DiscussionTopic::create(['course_id' => $old->id, 'title' => 'Q', 'body' => 'B', 'author_id' => $student->id, 'last_activity_at' => now()]);

    $this->actingAs($student);
    $this->get(route('lms.courses'))->assertOk()->assertSeeInOrder(['Current course', __('Past semesters'), 'Old course']);
    $this->get(route('lms.course', $old))->assertOk()->assertSee(__('Semester :code has ended. This course is read-only now.', ['code' => '20251']));
    $this->post(route('lms.discussions.store', $old), ['title' => 'Late', 'body' => 'post'])->assertForbidden();
    $this->post(route('lms.discussions.reply', [$old, $topic]), ['body' => 'late'])->assertForbidden();
    $this->post(route('lms.discussions.store', $current), ['title' => 'On time', 'body' => 'post'])->assertRedirect();

    // The dashboard only lists what is running now.
    $this->get(route('lms.home'))->assertOk()->assertSee('NOW1')->assertDontSee('OLD1');

    // Teachers keep full access to an ended course.
    $this->actingAs($instructor)->post(route('lms.discussions.store', $old), ['title' => 'Wrap-up', 'body' => 'notes'])->assertRedirect();
});

it('keeps one Courses list and one Imports page for admins', function () {
    $this->actingAs($this->admin);

    $this->get(route('lms.courses'))->assertRedirect(route('lms.admin.index'));
    $this->get(route('lms.admin.imports'))->assertOk()
        ->assertSee(route('lms.admin.import.programs'))->assertSee(route('lms.admin.import.courses'))->assertSee(route('lms.admin.import.students'));
    $this->get(route('lms.admin.index'))->assertOk()->assertSee(route('lms.admin.open'))->assertDontSee(route('lms.admin.import.courses'));
    $this->get(route('lms.admin.programs'))->assertOk()->assertDontSee(route('lms.admin.import.programs'));
});

it('puts imported students in an intake and enrols them in its running courses', function () {
    $running = Semester::create(['code' => '20261', 'type' => 'first', 'academic_year' => '2026/2027', 'starts_on' => now()->subWeek(), 'ends_on' => now()->addWeeks(15)]);
    $ended = Semester::create(['code' => '20253', 'type' => 'summer', 'academic_year' => '2025/2026', 'starts_on' => now()->subMonths(4), 'ends_on' => now()->subMonths(2)]);
    $intake = Intake::create(['program_id' => $this->film->id, 'code' => 'F1026', 'starts_on' => '2026-10-01']);
    $open = Course::create(['code' => 'F1026-1', 'title_en' => 'Open', 'title_ar' => '', 'intake_id' => $intake->id, 'semester_id' => $running->id]);
    $closed = Course::create(['code' => 'F1026-2', 'title_en' => 'Closed', 'title_ar' => '', 'intake_id' => $intake->id, 'semester_id' => $ended->id]);

    $csv = "email,full_name,intake\nnew.one@example.com,New One,f1026\nnew.two@example.com,New Two,X9999\n";
    $this->actingAs($this->admin)->post(route('lms.admin.import.students'), ['file' => UploadedFile::fake()->createWithContent('s.csv', $csv)])->assertSessionHas('import');

    $one = User::where('email', 'new.one@example.com')->firstOrFail();
    expect($one->lms_intake_id)->toBe($intake->id)
        ->and($one->lms_program_id)->toBe($this->film->id)
        ->and($open->hasStudent($one))->toBeTrue()
        ->and($closed->hasStudent($one))->toBeFalse()
        ->and(collect(session('import')['problems'])->join(' '))->toContain('X9999');
});
