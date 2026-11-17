<?php

use App\Models\Lms\Course;
use App\Models\User;
use App\Support\LmsViewMode;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
    $this->instructor = User::factory()->instructor()->create();
    $this->student = User::factory()->schoolStudent()->create();
    $this->course = Course::create(['code' => 'SV100', 'title_en' => 'Film', 'title_ar' => 'سينما', 'status' => 'published']);
    $this->course->instructors()->attach($this->instructor);
    $this->course->students()->attach($this->student);
    $this->assignment = $this->course->assignments()->create(['title' => 'Short film', 'max_score' => 10, 'status' => 'published']);
    $this->quiz = $this->course->quizzes()->create(['title' => 'Shots quiz', 'status' => 'published']);
    $this->other = Course::create(['code' => 'OTH1', 'title_en' => 'Other', 'title_ar' => 'آخر', 'status' => 'published']);
});

function switchView($test, string $mode)
{
    return $test->post(route('lms.view-mode'), ['mode' => $mode]);
}

it('lets an instructor see a course exactly as a student, with no teacher tools', function () {
    $this->actingAs($this->instructor);
    $this->get(route('lms.course', $this->course))->assertSee(route('lms.course.admin', $this->course))->assertSee(__('View as student'));

    switchView($this, 'student')->assertRedirect();

    $this->get(route('lms.course', $this->course))->assertOk()
        ->assertSee(__('You are viewing the LMS as a student.'))
        ->assertDontSee(route('lms.course.admin', $this->course))
        ->assertDontSee(route('lms.grading', $this->course))
        ->assertSee(route('lms.grades', $this->course));
    $this->get(route('lms.home'))->assertOk()->assertSee(route('lms.assignments.mine'))->assertDontSee(route('lms.grading.queue'));
    $this->get(route('lms.assignment', [$this->course, $this->assignment]))->assertOk()->assertDontSee('name="score"', false);
    $this->get(route('lms.quiz', [$this->course, $this->quiz]))->assertOk();
});

it('blocks teacher actions on the server while in student view, and restores them on exit', function () {
    $this->actingAs($this->instructor);
    switchView($this, 'student');

    $this->get(route('lms.course.admin', $this->course))->assertForbidden();
    $this->get(route('lms.grading', $this->course))->assertForbidden();
    $this->get(route('lms.grading.queue'))->assertForbidden();
    $this->post(route('lms.lessons.store', $this->course), ['title' => 'X'])->assertForbidden();
    $this->post(route('lms.live.store', $this->course), ['title' => 'X', 'starts_at' => now()->addDay(), 'duration_minutes' => 60, 'meeting_url' => 'https://x.example'])->assertForbidden();
    // Previewing staff are not enrolled, so they cannot hand in work or start a quiz either.
    $this->post(route('lms.assignments.submit', [$this->course, $this->assignment]), ['text' => 'x'])->assertForbidden();
    $this->post(route('lms.quizzes.start', [$this->course, $this->quiz]))->assertForbidden();

    switchView($this, 'exit');
    $this->get(route('lms.course.admin', $this->course))->assertOk();
    $this->get(route('lms.grading', $this->course))->assertOk();
});

it('lets an admin view as an instructor, losing admin pages but keeping the courses they teach', function () {
    $this->course->instructors()->attach($this->admin);
    $this->actingAs($this->admin);
    $this->get(route('lms.home'))->assertSee('OTH1');

    switchView($this, 'instructor');

    $this->get(route('lms.home'))->assertOk()->assertSee(__('You are viewing the LMS as an instructor.'))->assertSee('SV100')->assertDontSee('OTH1');
    $this->get(route('lms.admin.index'))->assertForbidden();
    $this->get(route('lms.admin.programs'))->assertForbidden();
    $this->get(route('lms.course.admin', $this->course))->assertOk();
    $this->get(route('lms.course.admin', $this->other))->assertForbidden();
});

it('never lets a view raise anyone\'s role', function () {
    $this->actingAs($this->student);
    switchView($this, 'student')->assertForbidden();
    switchView($this, 'instructor')->assertForbidden();
    // Even a session set by hand does nothing for a real student.
    $this->withSession([LmsViewMode::SESSION => 'instructor'])->get(route('lms.course.admin', $this->course))->assertForbidden();

    $this->actingAs($this->instructor);
    switchView($this, 'instructor')->assertForbidden();
    switchView($this, 'admin')->assertForbidden();
    expect(LmsViewMode::role($this->instructor))->toBe('instructor');
});

it('shows the switch and the banner in both languages', function () {
    foreach (['ar', 'en'] as $locale) {
        $this->actingAs($this->admin)->withSession(['locale' => $locale, LmsViewMode::SESSION => 'student']);
        $this->get(route('lms.home'))->assertOk()->assertSee(__('Exit view'));
        $this->withSession(['locale' => $locale, LmsViewMode::SESSION => null])->get(route('lms.home'))->assertOk()->assertSee(__('View as instructor'));
    }
});
