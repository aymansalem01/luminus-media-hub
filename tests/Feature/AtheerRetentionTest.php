<?php

use App\Models\Atheer\Project;
use App\Models\Atheer\Record;
use App\Models\Tool;
use App\Models\User;
use App\Notifications\AtheerAccessEnding;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(function () {
    Notification::fake();

    $this->owner = User::factory()->buyer()->create();
    $this->owner->toolGrants()->create([
        'source' => 'manual',
        'tool_id' => Tool::findByCode(Tool::ATHEER)->id,
        'starts_at' => now()->subMonth(),
        'ends_at' => now()->subDay(),
    ]);

    $this->project = Project::forceCreate([
        'id' => (string) Str::uuid(),
        'owner_id' => $this->owner->id,
        'title' => 'Short Film',
    ]);
});

it('warns on day 0 when access has ended and keeps the project for now', function () {
    $this->artisan('atheer:retention')->assertSuccessful();

    $project = $this->project->fresh();
    expect($project)->not->toBeNull()
        ->and($project->access_ended_at)->not->toBeNull()
        ->and($project->access_warned_at)->not->toBeNull()
        ->and($project->access_final_warned_at)->toBeNull();

    Notification::assertSentTo($this->owner, AtheerAccessEnding::class, fn (AtheerAccessEnding $notice) => $notice->final === false);
});

it('sends the final warning on day 5 and deletes everything on day 7', function () {
    Record::create([
        'project_id' => $this->project->id,
        'table_name' => 'majarra_crew',
        'record_id' => 'c1',
        'data' => ['id' => 'c1', 'project_id' => $this->project->id, 'name' => 'Ali'],
        'bytes' => 50,
    ]);

    $this->artisan('atheer:retention')->assertSuccessful();

    $this->travel(5)->days();
    $this->artisan('atheer:retention')->assertSuccessful();

    expect($this->project->fresh()->access_final_warned_at)->not->toBeNull()
        ->and(Project::find($this->project->id))->not->toBeNull();
    Notification::assertSentTo($this->owner, AtheerAccessEnding::class, fn (AtheerAccessEnding $notice) => $notice->final === true);

    $this->travel(2)->days();
    $this->artisan('atheer:retention')->assertSuccessful();

    expect(Project::find($this->project->id))->toBeNull()
        ->and(Record::where('project_id', $this->project->id)->count())->toBe(0);
});

it('never deletes on the same run as the final warning, even if the scheduler missed days', function () {
    $this->artisan('atheer:retention')->assertSuccessful();

    $this->travel(10)->days();
    $this->artisan('atheer:retention')->assertSuccessful();

    Notification::assertSentTo($this->owner, AtheerAccessEnding::class, fn (AtheerAccessEnding $notice) => $notice->final === true);
    expect(Project::find($this->project->id))->not->toBeNull();

    $this->artisan('atheer:retention')->assertSuccessful();
    expect(Project::find($this->project->id))->toBeNull();
});

it('stops the countdown when access is renewed', function () {
    $this->artisan('atheer:retention')->assertSuccessful();
    $this->travel(3)->days();

    $this->owner->toolGrants()->create([
        'source' => 'manual',
        'tool_id' => Tool::findByCode(Tool::ATHEER)->id,
        'starts_at' => now(),
        'ends_at' => now()->addMonth(),
    ]);

    $this->artisan('atheer:retention')->assertSuccessful();

    $project = $this->project->fresh();
    expect($project->access_ended_at)->toBeNull()
        ->and($project->access_warned_at)->toBeNull()
        ->and($project->access_final_warned_at)->toBeNull();

    $this->travel(10)->days();
    $this->artisan('atheer:retention')->assertSuccessful();

    expect(Project::find($this->project->id))->not->toBeNull();
    Notification::assertSentToTimes($this->owner, AtheerAccessEnding::class, 1);
});

it('leaves people with access and deactivated accounts alone', function () {
    $student = User::factory()->schoolStudent()->create();
    $studentProject = Project::forceCreate([
        'id' => (string) Str::uuid(),
        'owner_id' => $student->id,
        'title' => 'Student Film',
    ]);

    $inactive = User::factory()->buyer()->inactive()->create();
    $inactiveProject = Project::forceCreate([
        'id' => (string) Str::uuid(),
        'owner_id' => $inactive->id,
        'title' => 'Inactive Film',
    ]);

    $this->artisan('atheer:retention')->assertSuccessful();

    expect($studentProject->fresh()->access_ended_at)->toBeNull()
        ->and($inactiveProject->fresh()->access_ended_at)->toBeNull()
        ->and(Project::find($this->project->id))->not->toBeNull();

    Notification::assertSentToTimes($this->owner, AtheerAccessEnding::class, 1);
    Notification::assertNotSentTo($student, AtheerAccessEnding::class);
    Notification::assertNotSentTo($inactive, AtheerAccessEnding::class);
});

it('opens the ATHEER home for an expired owner and shows when their projects will be deleted', function () {
    $this->artisan('atheer:retention')->assertSuccessful();

    $endedAt = $this->project->fresh()->access_ended_at;
    $deletesOn = $endedAt->copy()->addDays((int) config('atheer.retention_delete_days'));

    $this->actingAs($this->owner)->get(route('atheer.index'))
        ->assertOk()
        ->assertViewHas('deletesOn', fn (?CarbonInterface $date) => $date?->equalTo($deletesOn) === true);
});

it('does not show a deletion date while ATHEER access is active', function () {
    $student = User::factory()->schoolStudent()->create();
    Project::forceCreate([
        'id' => (string) Str::uuid(),
        'owner_id' => $student->id,
        'title' => 'Student Film',
    ]);

    $this->actingAs($student)->get(route('atheer.index'))
        ->assertOk()
        ->assertViewHas('deletesOn', fn (?CarbonInterface $date) => $date === null);
});
