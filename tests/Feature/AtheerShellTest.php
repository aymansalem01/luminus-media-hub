<?php

use App\Models\Atheer\Project;
use App\Models\Atheer\ProjectMember;
use App\Models\Tool;
use App\Models\User;
use App\Notifications\AtheerProjectShared;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    // College students and staff get every tool automatically.
    $this->owner = User::factory()->schoolStudent()->create();
    $this->classmate = User::factory()->schoolStudent()->create();
    $this->project = Project::forceCreate(['id' => (string) Illuminate\Support\Str::uuid(), 'owner_id' => $this->owner->id, 'title' => 'Short Film']);
});

function share(Project $project, User $user, string $role): ProjectMember
{
    return ProjectMember::create(['project_id' => $project->id, 'user_id' => $user->id, 'role' => $role]);
}

it('lets anyone with ATHEER access create a project and lists it as theirs', function () {
    $this->actingAs($this->classmate);
    expect($this->classmate->canUseTool(Tool::ATHEER))->toBeTrue();

    $this->post(route('atheer.store'), ['title' => 'فيلمي الأول'])->assertRedirect();
    $mine = Project::where('owner_id', $this->classmate->id)->firstOrFail();

    $this->get(route('atheer.index'))->assertOk()->assertSee('فيلمي الأول')->assertDontSee('Short Film');
    $this->get(route('atheer.project', $mine))->assertOk()->assertSee(__('Owner'));
    // College students have ATHEER with no end date; the Tools page must say so and link to it.
    $this->get(route('tools.index'))->assertOk()->assertSee(route('atheer.index'))->assertSee(__('You have access.'))
        ->assertDontSee(__('Your account does not include this tool. Contact us to buy access.'));
});

it('keeps projects private until they are shared', function () {
    $this->actingAs($this->classmate)->get(route('atheer.project', $this->project))->assertForbidden();
    $this->actingAs($this->classmate)->get(route('atheer.sharing', $this->project))->assertForbidden();
    $this->get('/atheer')->assertOk()->assertDontSee('Short Film');
});

it('shares by email as Editor or Viewer, with an email to the person', function () {
    $this->actingAs($this->owner);

    $this->post(route('atheer.invite', $this->project), ['email' => strtoupper($this->classmate->email), 'role' => 'viewer'])->assertSessionHasNoErrors();
    Notification::assertSentTo($this->classmate, AtheerProjectShared::class);
    expect($this->project->fresh()->memberRole($this->classmate))->toBe('viewer');

    $this->actingAs($this->classmate)->get(route('atheer.index'))->assertSee('Short Film');
    $this->get(route('atheer.project', $this->project))->assertOk()->assertSee(__('Viewer'))->assertSee(__('Read-only'));

    // A viewer can't change anything or share.
    $this->put(route('atheer.update', $this->project), ['title' => 'Hacked'])->assertForbidden();
    $this->post(route('atheer.invite', $this->project), ['email' => $this->owner->email, 'role' => 'editor'])->assertForbidden();
    expect(Gate::forUser($this->classmate)->allows('update', $this->project))->toBeFalse();

    // Made an editor, they can change it, but still not share or delete.
    $member = $this->project->members()->first();
    $this->actingAs($this->owner)->put(route('atheer.member.update', [$this->project, $member]), ['role' => 'editor'])->assertSessionHasNoErrors();
    $this->project->refresh();
    expect(Gate::forUser($this->classmate)->allows('update', $this->project))->toBeTrue()
        ->and(Gate::forUser($this->classmate)->allows('manage', $this->project))->toBeFalse();
    $this->actingAs($this->classmate)->delete(route('atheer.destroy', $this->project), ['confirm_title' => 'Short Film'])->assertForbidden();
});

it('refuses to share outside the owner\'s group or with someone without ATHEER', function () {
    $buyerWithAtheer = User::factory()->buyer()->create();
    $buyerWithAtheer->toolGrants()->create(['source' => 'manual', 'tool_id' => Tool::findByCode(Tool::ATHEER)->id, 'starts_at' => now()->subDay(), 'ends_at' => now()->addMonth()]);
    $buyerWithout = User::factory()->buyer()->create();
    $this->actingAs($this->owner);

    $this->post(route('atheer.invite', $this->project), ['email' => $buyerWithAtheer->email, 'role' => 'viewer'])->assertSessionHasErrors('email');
    $this->post(route('atheer.invite', $this->project), ['email' => 'nobody@example.com', 'role' => 'viewer'])->assertSessionHasErrors('email');
    $this->post(route('atheer.invite', $this->project), ['email' => $this->owner->email, 'role' => 'viewer'])->assertSessionHasErrors('email');
    $this->post(route('atheer.invite', $this->project), ['email' => $this->classmate->email, 'role' => 'owner'])->assertSessionHasErrors('role');
    expect($this->project->members()->count())->toBe(0);
    Notification::assertNothingSent();

    // Buyers share among buyers, and only with people who have ATHEER.
    $buyerProject = Project::forceCreate(['id' => (string) Illuminate\Support\Str::uuid(), 'owner_id' => $buyerWithAtheer->id, 'title' => 'Ad']);
    $this->actingAs($buyerWithAtheer)->post(route('atheer.invite', $buyerProject), ['email' => $buyerWithout->email, 'role' => 'viewer'])
        ->assertSessionHasErrors(['email' => __(':name does not have ATHEER access, so the project was not shared.', ['name' => $buyerWithout->name])]);
});

it('lets lecturers read their own students\' projects, and admins read all, without editing', function () {
    $lecturer = User::factory()->instructor()->create();
    $otherLecturer = User::factory()->instructor()->create();
    $course = App\Models\Lms\Course::create(['code' => 'F1', 'title_en' => 'Film', 'title_ar' => '', 'status' => 'published']);
    $course->instructors()->attach($lecturer);
    $course->students()->attach($this->owner);

    $this->actingAs($lecturer)->get(route('atheer.index'))->assertOk()->assertSee(__('My students\' projects'))->assertSee('Short Film');
    $this->get(route('atheer.project', $this->project))->assertOk()->assertSee(__('Lecturer · read-only'));
    expect(Gate::forUser($lecturer)->allows('update', $this->project))->toBeFalse();

    $this->actingAs($otherLecturer)->get(route('atheer.project', $this->project))->assertForbidden();

    $admin = User::factory()->admin()->create();
    $this->actingAs($admin)->get(route('atheer.project', $this->project))->assertOk();
    expect(Gate::forUser($admin)->allows('update', $this->project))->toBeFalse();
});

it('makes the project read-only for everyone when the owner loses access', function () {
    share($this->project, $this->classmate, 'editor');
    $this->project->refresh();
    expect(Gate::forUser($this->classmate)->allows('update', $this->project))->toBeTrue();

    $this->owner->forceFill(['is_active' => false])->save();
    $this->project->refresh();
    expect(Gate::forUser($this->classmate)->allows('update', $this->project))->toBeFalse()
        ->and(Gate::forUser($this->classmate)->allows('view', $this->project))->toBeTrue();
});

it('lets the owner rename and delete, and a member leave', function () {
    $member = share($this->project, $this->classmate, 'viewer');
    $this->actingAs($this->classmate)->delete(route('atheer.member.remove', [$this->project, $member]))->assertRedirect(route('atheer.index'));
    expect($this->project->members()->count())->toBe(0);

    $this->actingAs($this->owner)->put(route('atheer.update', $this->project), ['title' => 'Short Film 2', 'genre' => 'Drama'])->assertSessionHasNoErrors();
    $this->delete(route('atheer.destroy', $this->project), ['confirm_title' => 'wrong'])->assertSessionHasErrors('confirm_title');
    $this->delete(route('atheer.destroy', $this->project), ['confirm_title' => 'Short Film 2'])->assertRedirect(route('atheer.index'));
    expect(Project::count())->toBe(0);
});

it('opens every web section for people who can see the project, read-only for Viewers', function () {
    $viewer = User::factory()->schoolStudent()->create();
    share($this->project, $viewer, 'viewer');
    $sections = App\Http\Controllers\Atheer\ProjectController::SECTIONS;
    expect($sections)->toContain('screenplay', 'crew', 'scratchpad')->not->toContain('storyboard');

    foreach ($sections as $section) {
        $this->actingAs($this->owner)->get(route('atheer.section', [$this->project, $section]))->assertOk()
            ->assertSee('data-section="'.$section.'"', false)->assertSee('&quot;canEdit&quot;:true', false);
        $this->actingAs($viewer)->get(route('atheer.section', [$this->project, $section]))->assertOk()
            ->assertSee('&quot;canEdit&quot;:false', false);
    }

    $this->actingAs($this->owner)->get(route('atheer.section', [$this->project, 'storyboard']))->assertNotFound();
    $this->actingAs($this->classmate)->get(route('atheer.section', [$this->project, 'screenplay']))->assertForbidden();
});

it('renders the ATHEER pages in Arabic and English', function () {
    share($this->project, $this->classmate, 'editor');
    foreach (['ar', 'en'] as $locale) {
        $this->actingAs($this->owner)->withSession(['locale' => $locale]);
        $this->get(route('atheer.index'))->assertOk();
        $this->get(route('atheer.project', $this->project))->assertOk();
        $this->get(route('atheer.sharing', $this->project))->assertOk()->assertSee($this->classmate->email);
    }
});
