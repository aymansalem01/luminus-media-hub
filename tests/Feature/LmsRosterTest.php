<?php

use App\Models\Lms\Course;
use App\Models\User;

beforeEach(function () {
    $this->lecturer = User::factory()->instructor()->create();
    $this->student = User::factory()->schoolStudent()->create(['student_number' => '20261001', 'name' => 'Sara Ahmad']);
    $this->course = Course::create(['code' => 'F1', 'title_en' => 'Film Language', 'title_ar' => 'لغة الفيلم', 'status' => 'published']);
    $this->course->instructors()->attach($this->lecturer);
    $this->course->enrol([$this->student->id]);
});

it('withdraws a student, who then loses access but keeps their work, and reinstates them', function () {
    $assignment = $this->course->assignments()->create(['title' => 'Short film', 'instructions' => 'Make one.', 'max_score' => 10, 'status' => 'published']);
    $this->actingAs($this->student)->get(route('lms.course', $this->course))->assertOk();

    $this->actingAs($this->lecturer)->post(route('lms.course.roster.withdraw', [$this->course, $this->student]))->assertSessionHasNoErrors();
    expect($this->course->hasStudent($this->student))->toBeFalse()
        ->and($this->course->rosterStudents()->count())->toBe(1);

    // Gone everywhere: the course, its assignments, the student's course list.
    $this->actingAs($this->student)->get(route('lms.course', $this->course))->assertForbidden();
    $this->post(route('lms.assignments.submit', [$this->course, $assignment]), ['text' => 'late'])->assertForbidden();
    $this->get(route('lms.courses'))->assertOk()->assertDontSee('Film Language');

    // The roster lists them under Withdrawn, not Enrolled.
    $this->actingAs($this->lecturer)->get(route('lms.course.roster', $this->course))->assertOk()->assertDontSee('Sara Ahmad');
    $this->get(route('lms.course.roster', [$this->course, 'show' => 'withdrawn']))->assertOk()->assertSee('Sara Ahmad')->assertSee('20261001');

    $this->post(route('lms.course.roster.reinstate', [$this->course, $this->student]))->assertSessionHasNoErrors();
    expect($this->course->hasStudent($this->student))->toBeTrue();
    $this->actingAs($this->student)->get(route('lms.course', $this->course))->assertOk();

    // Reinstating someone already enrolled, or withdrawing twice, is refused.
    $this->actingAs($this->lecturer)->post(route('lms.course.roster.reinstate', [$this->course, $this->student]))->assertNotFound();
});

it('adds a college student by email or student number, and reinstates a withdrawn one', function () {
    $other = User::factory()->schoolStudent()->create(['student_number' => '20261099', 'email' => 'kareem@example.com']);
    $staff = User::factory()->instructor()->create(['email' => 'staff@example.com']);
    $this->actingAs($this->lecturer);

    $this->post(route('lms.course.roster.add', $this->course), ['student' => '20261099'])->assertSessionHasNoErrors();
    expect($this->course->hasStudent($other))->toBeTrue();

    $this->post(route('lms.course.roster.add', $this->course), ['student' => 'STAFF@example.com'])->assertSessionHasErrors('student');
    $this->post(route('lms.course.roster.add', $this->course), ['student' => 'nobody@example.com'])->assertSessionHasErrors('student');

    $this->post(route('lms.course.roster.withdraw', [$this->course, $other]));
    $this->post(route('lms.course.roster.add', $this->course), ['student' => 'kareem@example.com'])->assertSessionHasNoErrors();
    expect($this->course->hasStudent($other))->toBeTrue()->and($this->course->rosterStudents()->count())->toBe(2);
});

it('lets only the course\'s lecturers and admins manage its roster', function () {
    $otherLecturer = User::factory()->instructor()->create();

    $this->actingAs($this->student)->get(route('lms.course.roster', $this->course))->assertForbidden();
    $this->actingAs($this->student)->post(route('lms.course.roster.withdraw', [$this->course, $this->student]))->assertForbidden();
    $this->actingAs($otherLecturer)->get(route('lms.course.roster', $this->course))->assertForbidden();
    $this->actingAs($otherLecturer)->post(route('lms.course.roster.add', $this->course), ['student' => '20261001'])->assertForbidden();
    $this->actingAs(User::factory()->admin()->create())->get(route('lms.course.roster', $this->course))->assertOk()->assertSee('Sara Ahmad');
});

it('lists every student a lecturer teaches on the Class Roster page, and only theirs', function () {
    $mine2 = Course::create(['code' => 'F2', 'title_en' => 'Editing', 'title_ar' => '', 'status' => 'published']);
    $mine2->instructors()->attach($this->lecturer);
    $mine2->enrol([$this->student->id]);
    $stranger = User::factory()->schoolStudent()->create(['name' => 'Not In My Class']);
    $notMine = Course::create(['code' => 'X9', 'title_en' => 'Other', 'title_ar' => '', 'status' => 'published']);
    $notMine->enrol([$stranger->id]);

    $this->actingAs($this->lecturer)->get(route('lms.roster'))->assertOk()
        ->assertSee('Sara Ahmad')->assertSee('F1')->assertSee('F2')->assertDontSee('Not In My Class')->assertDontSee('X9');
    $this->get(route('lms.roster', ['q' => '20261001']))->assertOk()->assertSee('Sara Ahmad');
    $this->get(route('lms.roster', ['q' => 'zzz']))->assertOk()->assertDontSee('Sara Ahmad');

    $this->actingAs($this->student)->get(route('lms.roster'))->assertForbidden();
});

it('renders both roster pages in Arabic and English', function () {
    foreach (['ar', 'en'] as $locale) {
        $this->actingAs($this->lecturer)->withSession(['locale' => $locale]);
        $this->get(route('lms.roster'))->assertOk();
        $this->get(route('lms.course.roster', [$this->course, 'show' => 'all']))->assertOk()->assertSee('20261001');
    }
});

it('works out each student\'s progress status the way the old LMS did', function () {
    expect(App\Support\CourseProgress::status(null, 0, 0))->toBe('no_data')
        ->and(App\Support\CourseProgress::status(null, 0, 1))->toBe('at_risk')
        ->and(App\Support\CourseProgress::status(90, 3, 0))->toBe('excelling')
        ->and(App\Support\CourseProgress::status(90, 3, 2))->toBe('needs_attention')
        ->and(App\Support\CourseProgress::status(75, 2, 0))->toBe('on_track')
        ->and(App\Support\CourseProgress::status(60, 2, 0))->toBe('needs_attention')
        ->and(App\Support\CourseProgress::status(40, 2, 0))->toBe('at_risk');
});

it('shows each student\'s progress to the course\'s lecturers', function () {
    $behind = User::factory()->schoolStudent()->create(['student_number' => '20261002', 'name' => 'Omar Late']);
    $this->course->enrol([$behind->id]);
    $assignment = $this->course->assignments()->create(['title' => 'Short film', 'instructions' => 'x', 'max_score' => 10, 'status' => 'published', 'due_at' => now()->subDay()])->fresh();
    App\Models\Lms\Submission::create(['assignment_id' => $assignment->id, 'student_id' => $this->student->id, 'text' => 'mine', 'submitted_at' => now()]);
    App\Models\Lms\GradeEntry::create(['grade_item_id' => $assignment->grade_item_id, 'student_id' => $this->student->id, 'score' => 9]);
    $assignment->gradeItem->update(['weight_percent' => 100]);

    $rows = App\Support\CourseProgress::for($this->course)->keyBy(fn ($r) => $r['student']->id);
    expect($rows[$this->student->id]['grade'])->toEqual(90)
        ->and($rows[$this->student->id]['status'])->toBe('excelling')
        ->and($rows[$this->student->id]['submitted'])->toBe(1)
        ->and($rows[$behind->id]['overdue'])->toBe(1)
        ->and($rows[$behind->id]['status'])->toBe('at_risk');

    $this->actingAs($this->lecturer)->get(route('lms.course.progress', $this->course))->assertOk()
        ->assertSeeInOrder(['Omar Late', 'Sara Ahmad'])->assertSee('90%');
    $this->get(route('lms.course.progress', [$this->course, 'status' => 'excelling']))->assertOk()->assertSee('Sara Ahmad')->assertDontSee('Omar Late');
    $this->get(route('lms.course.progress', [$this->course, 'sort' => 'grade']))->assertOk();

    // Withdrawn students drop out of progress; students can't see it.
    $this->post(route('lms.course.roster.withdraw', [$this->course, $behind]));
    $this->get(route('lms.course.progress', $this->course))->assertDontSee('Omar Late');
    $this->actingAs($this->student)->get(route('lms.course.progress', $this->course))->assertForbidden();
    foreach (['ar', 'en'] as $locale) {
        $this->actingAs($this->lecturer)->withSession(['locale' => $locale])->get(route('lms.course.progress', $this->course))->assertOk();
    }
});
