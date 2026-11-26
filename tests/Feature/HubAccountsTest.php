<?php

use App\Enums\AccountType;
use App\Models\Tool;
use App\Models\ToolGrant;
use App\Models\User;
use App\Notifications\SetPasswordNotification;
use Illuminate\Support\Facades\Notification;

function grant(User $user, string $tool, ?string $endsAt = null, ?string $startsAt = null): ToolGrant
{
    return ToolGrant::create([
        'user_id' => $user->id,
        'tool_id' => Tool::findByCode($tool)->id,
        'source' => ToolGrant::SOURCE_MANUAL,
        'starts_at' => $startsAt ? now()->parse($startsAt) : now()->subMinute(),
        'ends_at' => $endsAt ? now()->parse($endsAt) : null,
    ]);
}

describe('tool access rules', function () {
    it('gives every tool to school students and staff', function () {
        foreach ([User::factory()->schoolStudent()->create(), User::factory()->instructor()->create()] as $user) {
            expect($user->canUseTool(Tool::ATHEER))->toBeTrue()
                ->and($user->canUseTool(Tool::FILMSIM))->toBeTrue()
                ->and($user->toolAccessEndsAt(Tool::ATHEER))->toBeNull();
        }
    });

    it('takes every tool away from deactivated accounts', function () {
        $user = User::factory()->schoolStudent()->inactive()->create();

        expect($user->canUseTool(Tool::ATHEER))->toBeFalse();
    });

    it('gives short-course students and buyers only what they were granted, until it ends', function () {
        $buyer = User::factory()->buyer()->create();
        expect($buyer->canUseTool(Tool::ATHEER))->toBeFalse();

        grant($buyer, Tool::ATHEER, '+30 days');
        expect($buyer->canUseTool(Tool::ATHEER))->toBeTrue()
            ->and($buyer->canUseTool(Tool::FILMSIM))->toBeFalse()
            ->and($buyer->toolAccessEndsAt(Tool::ATHEER)->isFuture())->toBeTrue();

        $student = User::factory()->create(['account_type' => AccountType::ShortCourseStudent->value]);
        grant($student, Tool::FILMSIM, '-1 day', '-30 days');
        expect($student->canUseTool(Tool::FILMSIM))->toBeFalse();
    });

    it('ignores revoked grants', function () {
        $buyer = User::factory()->buyer()->create();
        grant($buyer, Tool::ATHEER)->forceFill(['revoked_at' => now()])->save();

        expect($buyer->canUseTool(Tool::ATHEER))->toBeFalse();
    });

    it('puts each account type in its own sharing group', function () {
        expect(User::factory()->schoolStudent()->make()->group())->toBe('school')
            ->and(User::factory()->instructor()->make()->group())->toBe('school')
            ->and(User::factory()->make()->group())->toBe('short_courses')
            ->and(User::factory()->buyer()->make()->group())->toBe('buyers');
    });
});

describe('account administration', function () {
    it('lets only admins manage accounts', function () {
        $this->actingAs(User::factory()->instructor()->create())->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs(User::factory()->schoolStudent()->create())->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get(route('admin.users.index'))->assertOk();
    });

    it('creates an account and emails a set-password link instead of a password', function () {
        Notification::fake();
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.store'), [
            'name' => 'Lina Haddad',
            'email' => 'Lina@Example.com',
            'account_type' => 'school_student',
        ])->assertRedirect();

        $user = User::where('email', 'lina@example.com')->firstOrFail();
        expect($user->account_type)->toBe(AccountType::SchoolStudent)
            ->and($user->isStudent())->toBeTrue()
            ->and($user->email_verified_at)->toBeNull();

        Notification::assertSentTo($user, SetPasswordNotification::class);
    });

    it('requires a role for staff accounts', function () {
        $this->actingAs(User::factory()->admin()->create())
            ->post(route('admin.users.store'), ['name' => 'X', 'email' => 'x@example.com', 'account_type' => 'staff'])
            ->assertSessionHasErrors('staff_role');
    });

    it('confirms the email when the person sets their password from the link', function () {
        $user = User::factory()->unverified()->schoolStudent()->create();
        $token = Password::broker()->createToken($user);

        $this->post(route('password.update'), [
            'token' => $token, 'email' => $user->email,
            'password' => 'a-new-Password-123', 'password_confirmation' => 'a-new-Password-123',
        ])->assertSessionHasNoErrors();

        expect($user->fresh()->email_verified_at)->not->toBeNull();
    });

    it('deactivates accounts so they cannot sign in', function () {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->schoolStudent()->create();

        $this->actingAs($admin)->post(route('admin.users.toggle-active', $user))->assertRedirect();
        expect($user->fresh()->is_active)->toBeFalse();

        auth()->logout();
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password']);
        $this->assertGuest();
    });

    it('signs out an account that is deactivated mid-session', function () {
        $user = User::factory()->schoolStudent()->create();
        $this->actingAs($user);
        $user->forceFill(['is_active' => false])->save();

        $this->get(route('academy.learn.dashboard'))->assertRedirect(route('login'));
        $this->assertGuest();
    });

    it('stops admins deactivating themselves', function () {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('admin.users.toggle-active', $admin));
        expect($admin->fresh()->is_active)->toBeTrue();
    });

    it('grants and revokes tools for buyers but not school accounts', function () {
        $admin = User::factory()->admin()->create();
        $buyer = User::factory()->buyer()->create();
        $atheer = Tool::findByCode(Tool::ATHEER);

        $this->actingAs($admin)->post(route('admin.users.grants.store', $buyer), ['tool_id' => $atheer->id, 'ends_at' => now()->addMonth()->toDateString()]);
        expect($buyer->canUseTool($atheer))->toBeTrue();

        $grant = $buyer->toolGrants()->first();
        $this->actingAs($admin)->delete(route('admin.users.grants.destroy', [$buyer, $grant]));
        expect($buyer->canUseTool($atheer))->toBeFalse();

        $student = User::factory()->schoolStudent()->create();
        $this->actingAs($admin)->post(route('admin.users.grants.store', $student), ['tool_id' => $atheer->id])
            ->assertSessionHasErrors('tool_id');
    });

    it('lets an admin raise one person\'s ATHEER storage above the default', function () {
        $admin = User::factory()->admin()->create();
        $buyer = User::factory()->buyer()->create();

        expect($buyer->atheerQuotaBytes())->toBe(config('atheer.quota_bytes'));

        $this->actingAs($admin)->put(route('admin.users.update', $buyer), [
            'name' => $buyer->name,
            'email' => $buyer->email,
            'atheer_quota_mb' => '200',
        ])->assertRedirect()->assertSessionHasNoErrors();

        expect($buyer->fresh()->atheer_quota_bytes)->toBe(200 * 1048576)
            ->and($buyer->fresh()->atheerQuotaBytes())->toBe(200 * 1048576);

        // Clearing the field puts them back on the default.
        $this->actingAs($admin)->put(route('admin.users.update', $buyer), [
            'name' => $buyer->name,
            'email' => $buyer->email,
            'atheer_quota_mb' => '',
        ])->assertRedirect()->assertSessionHasNoErrors();

        expect($buyer->fresh()->atheer_quota_bytes)->toBeNull()
            ->and($buyer->fresh()->atheerQuotaBytes())->toBe(config('atheer.quota_bytes'));
    });

    it('renders the account screens in Arabic and English', function () {
        $admin = User::factory()->admin()->create();
        $buyer = User::factory()->buyer()->create();

        foreach (['ar', 'en'] as $locale) {
            $this->actingAs($admin)->withSession(['locale' => $locale]);
            $this->get(route('admin.users.index'))->assertOk()->assertSee($buyer->email);
            $this->get(route('admin.users.create'))->assertOk();
            $this->get(route('admin.users.edit', $buyer))->assertOk();
            $this->get(route('admin.users.edit', $admin))->assertOk();
        }
    });

    it('sends security headers', function () {
        $this->get('/')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
    });

    it('creates the first admin from the console without showing a password', function () {
        Notification::fake();

        $this->artisan('hub:create-admin', ['email' => 'Boss@Example.com', 'name' => 'Boss'])->assertSuccessful();

        $admin = User::where('email', 'boss@example.com')->firstOrFail();
        expect($admin->isAdmin())->toBeTrue()->and($admin->isStaff())->toBeTrue();
        Notification::assertSentTo($admin, SetPasswordNotification::class);
    });

    it('has no open sign-up page', function () {
        $this->get('/register')->assertNotFound();
    });
});

describe('hub structure', function () {
    it('shows the hub home with the two main sections', function () {
        $this->get('/')->assertOk()
            ->assertSee(route('lms.home'))
            ->assertSee(route('academy.home'))
            ->assertDontSee('SCM Academy');
        $this->get('/short-courses')->assertOk();
        $this->get('/short-courses/courses')->assertOk();
        $this->get('/lms')->assertOk();
    });

    it('sends each account type to its own area after sign-in', function () {
        $this->actingAs(User::factory()->schoolStudent()->create())->get('/dashboard')->assertRedirect(route('lms.home'));
        $this->actingAs(User::factory()->instructor()->create())->get('/dashboard')->assertRedirect(route('lms.home'));
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect(route('academy.learn.dashboard'));
        $this->actingAs(User::factory()->buyer()->create())->get('/dashboard')->assertRedirect(route('home'));
    });
});
