<?php

use App\Models\Atheer\Project;
use App\Models\Atheer\ProjectMember;
use App\Models\Atheer\Record;
use App\Models\User;
use App\Notifications\HubNotice;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->owner = User::factory()->schoolStudent()->create();
    $this->project = Project::forceCreate(['id' => (string) Str::uuid(), 'owner_id' => $this->owner->id, 'title' => 'Short Film']);
    $this->other = Project::forceCreate(['id' => (string) Str::uuid(), 'owner_id' => User::factory()->schoolStudent()->create()->id, 'title' => 'Not yours']);
});

function q(Project $project, array $query)
{
    return test()->postJson(route('atheer.data', $project), $query + ['filters' => []]);
}

it('saves and loads the screenplay the way the editor does (upsert on project_id)', function () {
    $this->actingAs($this->owner);
    $blocks = [['id' => 'b1', 'type' => 'scene_heading', 'text' => 'INT. بيت — ليل'], ['id' => 'b2', 'type' => 'action', 'text' => 'Rain.']];

    q($this->project, ['table' => 'majarra_screenplay', 'mode' => 'upsert', 'payload' => ['project_id' => $this->project->id, 'blocks' => $blocks], 'on_conflict' => ['project_id']])->assertOk();
    q($this->project, ['table' => 'majarra_screenplay', 'mode' => 'upsert', 'payload' => ['project_id' => $this->project->id, 'blocks' => [...$blocks, ['id' => 'b3', 'type' => 'action', 'text' => 'Thunder.']]], 'on_conflict' => ['project_id']])->assertOk();

    expect(Record::where('table_name', 'majarra_screenplay')->count())->toBe(1);
    $loaded = q($this->project, ['table' => 'majarra_screenplay', 'mode' => 'select', 'select' => 'blocks', 'filters' => [['col' => 'project_id', 'op' => '=', 'val' => $this->project->id]], 'single' => true])->assertOk()->json('data');
    expect($loaded['blocks'])->toHaveCount(3)->and($loaded['blocks'][0]['text'])->toBe('INT. بيت — ليل')->and($loaded['updated_at'])->not->toBeNull();

    // The project title, as the editor asks for it.
    expect(q($this->project, ['table' => 'majarra_projects', 'mode' => 'select', 'select' => 'title', 'filters' => [['col' => 'id', 'op' => '=', 'val' => $this->project->id]], 'single' => true])->json('data.title'))->toBe('Short Film');
});

it('keeps screenplay text exactly as written: empty lines and spaces', function () {
    $this->actingAs($this->owner);
    $blocks = [['id' => 'b1', 'type' => 'action', 'text' => ''], ['id' => 'b2', 'type' => 'dialogue', 'text' => '  مرحباً   ']];
    q($this->project, ['table' => 'majarra_screenplay', 'mode' => 'upsert', 'payload' => ['project_id' => $this->project->id, 'blocks' => $blocks], 'on_conflict' => ['project_id']])->assertOk();

    $saved = Record::where('table_name', 'majarra_screenplay')->first()->data['blocks'];
    expect($saved[0]['text'])->toBe('')->and($saved[1]['text'])->toBe('  مرحباً   ');
});

it('handles insert, update with returning, ilike, order, embeds and delete', function () {
    $this->actingAs($this->owner);
    $el = q($this->project, ['table' => 'majarra_elements', 'mode' => 'insert', 'payload' => ['project_id' => 'whatever', 'category' => 'cast', 'name' => 'Sara', 'gallery' => ['a', 'b']], 'returning' => true, 'single' => true])->assertOk()->json('data');
    expect($el['id'])->toBeString()->and($el['project_id'])->toBe($this->project->id)->and($el['gallery'])->toBe(['a', 'b']);

    q($this->project, ['table' => 'majarra_element_tags', 'mode' => 'insert', 'payload' => [['element_id' => $el['id'], 'quote' => 'Sara', 'start_offset' => '3'], ['element_id' => $el['id'], 'quote' => 'Sara again', 'start_offset' => 1]]])->assertOk();
    $tags = q($this->project, ['table' => 'majarra_element_tags', 'mode' => 'select', 'select' => '*, majarra_elements(name, category)', 'order' => ['col' => 'start_offset', 'asc' => true]])->json('data');
    expect($tags)->toHaveCount(2)->and($tags[0]['start_offset'])->toBe(1)->and($tags[0]['majarra_elements']['name'])->toBe('Sara');

    $updated = q($this->project, ['table' => 'majarra_elements', 'mode' => 'update', 'payload' => ['name' => 'Sarah', 'id' => 'hijack'], 'filters' => [['col' => 'id', 'op' => '=', 'val' => $el['id']]], 'returning' => true, 'single' => true])->json('data');
    expect($updated['name'])->toBe('Sarah')->and($updated['id'])->toBe($el['id']);
    expect(q($this->project, ['table' => 'majarra_elements', 'mode' => 'select', 'filters' => [['col' => 'name', 'op' => 'ilike', 'val' => 'sar%']]])->json('data'))->toHaveCount(1);

    q($this->project, ['table' => 'majarra_element_tags', 'mode' => 'delete', 'filters' => [['col' => 'element_id', 'op' => '=', 'val' => $el['id']]]])->assertOk();
    expect(Record::where('table_name', 'majarra_element_tags')->count())->toBe(0);
});

it('never reaches another project, an unknown table or an unknown column', function () {
    $this->actingAs($this->owner);
    Record::create(['project_id' => $this->other->id, 'table_name' => 'majarra_crew', 'record_id' => 'x1', 'data' => ['id' => 'x1', 'project_id' => $this->other->id, 'name' => 'Secret'], 'bytes' => 10]);

    // Asking for the other project's rows from my project returns nothing.
    expect(q($this->project, ['table' => 'majarra_crew', 'mode' => 'select', 'filters' => [['col' => 'project_id', 'op' => '=', 'val' => $this->other->id]]])->json('data'))->toBe([]);
    expect(q($this->project, ['table' => 'majarra_crew', 'mode' => 'select'])->json('data'))->toBe([]);
    // Updating or deleting "everything" only touches my project.
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'delete'])->assertOk();
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'update', 'payload' => ['name' => 'Gone']])->assertOk();
    expect(Record::where('record_id', 'x1')->first()->data['name'])->toBe('Secret');

    // Calling the other project's URL directly is forbidden.
    q($this->other, ['table' => 'majarra_crew', 'mode' => 'select'])->assertForbidden();

    q($this->project, ['table' => 'users', 'mode' => 'select'])->assertStatus(422)->assertJsonPath('error.message', __('Unknown data table.'));
    q($this->project, ['table' => 'majarra_project_members', 'mode' => 'select'])->assertStatus(422);
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'select', 'filters' => [['col' => 'password', 'op' => '=', 'val' => 'x']]])->assertStatus(422);
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'select', 'filters' => [['col' => 'name', 'op' => 'like', 'val' => 'x']]])->assertStatus(422);
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'select', 'filters' => [['col' => 'name', 'op' => '=', 'val' => ['nested']]]])->assertStatus(422);
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'insert', 'payload' => ['id' => '../../etc', 'name' => 'x']])->assertStatus(422);

    // Unknown columns in a save are dropped, never stored.
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'insert', 'payload' => ['id' => 'c1', 'name' => 'Ali', 'is_admin' => true]])->assertOk();
    expect(Record::where('record_id', 'c1')->first()->data)->not->toHaveKey('is_admin');

    // The project row: only the allowed fields change.
    q($this->project, ['table' => 'majarra_projects', 'mode' => 'update', 'payload' => ['title' => 'New title', 'owner_id' => 999]])->assertOk();
    expect($this->project->fresh()->title)->toBe('New title')->and($this->project->fresh()->owner_id)->toBe($this->owner->id);
    q($this->project, ['table' => 'majarra_projects', 'mode' => 'delete'])->assertStatus(422);
});

it('lets Viewers and lecturers read but never write, and keeps strangers out', function () {
    Record::create(['project_id' => $this->project->id, 'table_name' => 'majarra_crew', 'record_id' => 'c1', 'data' => ['id' => 'c1', 'project_id' => $this->project->id, 'name' => 'Ali'], 'bytes' => 10]);
    $viewer = User::factory()->schoolStudent()->create();
    ProjectMember::create(['project_id' => $this->project->id, 'user_id' => $viewer->id, 'role' => 'viewer']);

    $this->actingAs($viewer);
    expect(q($this->project, ['table' => 'majarra_crew', 'mode' => 'select'])->assertOk()->json('data'))->toHaveCount(1);
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'update', 'payload' => ['name' => 'X']])->assertForbidden();
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'insert', 'payload' => ['name' => 'X']])->assertForbidden();

    $editor = User::factory()->schoolStudent()->create();
    ProjectMember::create(['project_id' => $this->project->id, 'user_id' => $editor->id, 'role' => 'editor']);
    $this->actingAs($editor);
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'update', 'payload' => ['name' => 'Ali B'], 'filters' => [['col' => 'id', 'op' => '=', 'val' => 'c1']]])->assertOk();

    $this->actingAs(User::factory()->schoolStudent()->create());
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'select'])->assertForbidden();

    auth()->logout();
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'select'])->assertUnauthorized();
});

it('stops saving at the owner\'s storage limit, across all their projects', function () {
    config(['atheer.quota_bytes' => 3000]);
    $this->actingAs($this->owner);
    $second = Project::forceCreate(['id' => (string) Str::uuid(), 'owner_id' => $this->owner->id, 'title' => 'Second']);

    q($this->project, ['table' => 'majarra_scratchpad', 'mode' => 'insert', 'payload' => ['content' => str_repeat('a', 1800)]])->assertOk();
    q($second, ['table' => 'majarra_scratchpad', 'mode' => 'insert', 'payload' => ['content' => str_repeat('b', 1800)]])
        ->assertStatus(422)->assertJsonPath('error.message', fn ($m) => str_contains($m, 'storage'));

    // Making a record smaller is always allowed.
    q($this->project, ['table' => 'majarra_scratchpad', 'mode' => 'update', 'payload' => ['content' => 'short']])->assertOk();
    q($second, ['table' => 'majarra_scratchpad', 'mode' => 'insert', 'payload' => ['content' => str_repeat('b', 1800)]])->assertOk();
});

it('uses the owner\'s own storage limit when an admin set one', function () {
    config(['atheer.quota_bytes' => 3000]);
    $this->owner->forceFill(['atheer_quota_bytes' => 6000])->save();

    $this->actingAs($this->owner);
    $second = Project::forceCreate(['id' => (string) Str::uuid(), 'owner_id' => $this->owner->id, 'title' => 'Second']);
    $third = Project::forceCreate(['id' => (string) Str::uuid(), 'owner_id' => $this->owner->id, 'title' => 'Third']);

    q($this->project, ['table' => 'majarra_scratchpad', 'mode' => 'insert', 'payload' => ['content' => str_repeat('a', 2500)]])->assertOk();
    q($second, ['table' => 'majarra_scratchpad', 'mode' => 'insert', 'payload' => ['content' => str_repeat('b', 2500)]])->assertOk();

    // Past their own 6000-byte limit now, not the 3000-byte default.
    q($third, ['table' => 'majarra_scratchpad', 'mode' => 'insert', 'payload' => ['content' => str_repeat('c', 2500)]])
        ->assertStatus(422)->assertJsonPath('error.message', fn ($m) => str_contains($m, '6.0 MB') || str_contains($m, 'storage'));
});

it('warns the other editor once when their recent save is replaced, and the last save still wins', function () {
    Notification::fake();

    $editor = User::factory()->schoolStudent()->create();
    ProjectMember::create(['project_id' => $this->project->id, 'user_id' => $editor->id, 'role' => 'editor']);

    $this->actingAs($editor);
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'insert', 'payload' => ['id' => 'c1', 'name' => 'Editor']])->assertOk();

    $this->actingAs($this->owner);
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'update', 'payload' => ['name' => 'Owner'], 'filters' => [['col' => 'id', 'op' => '=', 'val' => 'c1']]])->assertOk();

    expect(Record::where('record_id', 'c1')->first()->data['name'])->toBe('Owner');
    Notification::assertSentTo($editor, HubNotice::class, fn (HubNotice $notice) => $notice->text === ':name changed the ATHEER project ":title" while you were editing. Your last change may have been replaced.');

    // Another back-and-forth within the notice window: still one bell.
    $this->actingAs($editor);
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'update', 'payload' => ['name' => 'Editor again'], 'filters' => [['col' => 'id', 'op' => '=', 'val' => 'c1']]])->assertOk();
    $this->actingAs($this->owner);
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'update', 'payload' => ['name' => 'Owner again'], 'filters' => [['col' => 'id', 'op' => '=', 'val' => 'c1']]])->assertOk();

    expect(Record::where('record_id', 'c1')->first()->data['name'])->toBe('Owner again');
    Notification::assertSentToTimes($editor, HubNotice::class, 1);
});

it('does not warn about a change that is older than the conflict window', function () {
    Notification::fake();

    $editor = User::factory()->schoolStudent()->create();
    ProjectMember::create(['project_id' => $this->project->id, 'user_id' => $editor->id, 'role' => 'editor']);

    $this->actingAs($editor);
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'insert', 'payload' => ['id' => 'c1', 'name' => 'Editor']])->assertOk();

    $this->travel(16)->minutes();

    $this->actingAs($this->owner);
    q($this->project, ['table' => 'majarra_crew', 'mode' => 'update', 'payload' => ['name' => 'Owner'], 'filters' => [['col' => 'id', 'op' => '=', 'val' => 'c1']]])->assertOk();

    Notification::assertNotSentTo($editor, HubNotice::class);
});
