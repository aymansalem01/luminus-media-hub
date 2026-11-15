<?php

use App\Enums\AccountType;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Notification;

function shortCourse(array $attributes = []): Course
{
    return Course::create(array_merge([
        'slug' => 'c-'.fake()->unique()->lexify('??????'),
        'title_ar' => 'دورة', 'title_en' => 'Course',
        'category' => 'filmmaking', 'format' => 'recorded',
        'price_cents' => 0, 'currency' => 'USD',
        'status' => Course::STATUS_PUBLISHED,
    ], $attributes));
}

function enrol(User $user, Course $course, string $status = Enrollment::STATUS_APPROVED): Enrollment
{
    return Enrollment::create(['course_id' => $course->id, 'user_id' => $user->id, 'source' => 'admin', 'status' => $status]);
}

describe('film course tool access', function () {
    it('gives both tools until the end of the course end date', function () {
        $student = User::factory()->create();
        enrol($student, shortCourse(['ends_at' => today()->addDays(10)]));

        expect($student->canUseTool(Tool::ATHEER))->toBeTrue()
            ->and($student->canUseTool(Tool::FILMSIM))->toBeTrue()
            ->and($student->toolAccessEndsAt(Tool::ATHEER)->toDateString())->toBe(today()->addDays(10)->toDateString());
    });

    it('still works on the last day and stops the day after', function () {
        $student = User::factory()->create();
        enrol($student, shortCourse(['ends_at' => today()]));
        expect($student->canUseTool(Tool::ATHEER))->toBeTrue();

        $late = User::factory()->create();
        enrol($late, shortCourse(['ends_at' => today()->subDay()]));
        expect($late->canUseTool(Tool::ATHEER))->toBeFalse();
    });

    it('gives nothing for non-film courses, courses without an end date, or pending requests', function () {
        $a = User::factory()->create();
        enrol($a, shortCourse(['category' => 'design', 'ends_at' => today()->addMonth()]));

        $b = User::factory()->create();
        enrol($b, shortCourse(['ends_at' => null]));

        $c = User::factory()->create();
        enrol($c, shortCourse(['ends_at' => today()->addMonth()]), Enrollment::STATUS_PENDING);

        foreach ([$a, $b, $c] as $user) {
            expect($user->canUseTool(Tool::ATHEER))->toBeFalse();
        }
    });
});

describe('self sign-up', function () {
    it('is closed unless staff switch it on for a published course', function () {
        $this->get(route('academy.join', shortCourse()))->assertNotFound();
        $this->get(route('academy.join', shortCourse(['allow_self_signup' => true, 'status' => Course::STATUS_DRAFT])))->assertNotFound();
        $this->get(route('academy.join', shortCourse(['allow_self_signup' => true])))->assertOk();

        $this->post(route('academy.join.store', shortCourse()), [
            'name' => 'X', 'email' => 'x@example.com', 'password' => 'a-good-Password-1', 'password_confirmation' => 'a-good-Password-1',
        ])->assertNotFound();
        expect(User::where('email', 'x@example.com')->exists())->toBeFalse();
    });

    it('creates a short-course account with a pending request that cannot enter the course', function () {
        Notification::fake();
        $course = shortCourse(['allow_self_signup' => true, 'ends_at' => today()->addMonth()]);

        $this->post(route('academy.join.store', $course), [
            'name' => 'Rami', 'email' => 'Rami@Example.com',
            'password' => 'a-good-Password-1', 'password_confirmation' => 'a-good-Password-1',
            'account_type' => 'staff', 'role_id' => 1,
        ])->assertRedirect(route('verification.notice'));

        $user = User::where('email', 'rami@example.com')->firstOrFail();
        expect($user->account_type)->toBe(AccountType::ShortCourseStudent)
            ->and($user->isAdmin())->toBeFalse()
            ->and($user->isEnrolledIn($course))->toBeFalse()
            ->and($user->canUseTool(Tool::ATHEER))->toBeFalse()
            ->and($user->enrollments()->first()->isPending())->toBeTrue();
        Notification::assertSentTo($user, VerifyEmail::class);

        $user->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($user)->get(route('academy.learn.course', $course))->assertForbidden();
    });

    it('opens the course and the tools once an admin approves', function () {
        $course = shortCourse(['allow_self_signup' => true, 'ends_at' => today()->addMonth()]);
        $student = User::factory()->create();
        $request = enrol($student, $course, Enrollment::STATUS_PENDING);

        $this->actingAs(User::factory()->instructor()->create())->post(route('academy.manage.enrollments.approve', $request))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->post(route('academy.manage.enrollments.approve', $request))->assertRedirect();

        expect($student->isEnrolledIn($course))->toBeTrue()
            ->and($student->canUseTool(Tool::FILMSIM))->toBeTrue();
    });

    it('lets an existing short-course student request a place, but nobody from another group', function () {
        $course = shortCourse(['allow_self_signup' => true]);

        $student = User::factory()->create();
        $this->actingAs($student)->post(route('academy.join.request', $course))->assertRedirect();
        expect($student->enrollments()->where('status', 'pending')->count())->toBe(1);

        $this->actingAs(User::factory()->schoolStudent()->create())->post(route('academy.join.request', $course))->assertForbidden();
        $this->actingAs(User::factory()->buyer()->create())->post(route('academy.join.request', $course))->assertForbidden();
    });
});

it('keeps LMS accounts out of short courses when an admin enrols by email', function () {
    $course = shortCourse();
    $schoolStudent = User::factory()->schoolStudent()->create();

    $this->actingAs(User::factory()->admin()->create())
        ->post(route('academy.manage.enrollments.store'), ['course_id' => $course->id, 'email' => $schoolStudent->email])
        ->assertSessionHasErrors('email');

    expect($schoolStudent->isEnrolledIn($course))->toBeFalse();
});

it('shows the approval list and the course form in Arabic and English', function () {
    $admin = User::factory()->admin()->create();
    $course = shortCourse(['allow_self_signup' => true]);
    enrol(User::factory()->create(), $course, Enrollment::STATUS_PENDING);

    foreach (['ar', 'en'] as $locale) {
        $this->actingAs($admin)->withSession(['locale' => $locale]);
        $this->get(route('academy.manage.enrollments'))->assertOk();
        $this->get(route('academy.manage.edit', $course))->assertOk();
    }
    auth()->logout();
    $this->get(route('academy.join', $course))->assertOk();
    $this->get(route('academy.course', $course))->assertOk()->assertSee(route('academy.join', $course));
});
