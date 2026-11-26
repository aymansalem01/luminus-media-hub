<?php

namespace App\Http\Controllers\Atheer;

use App\Http\Controllers\Controller;
use App\Models\Atheer\Project;
use App\Models\Atheer\ProjectMember;
use App\Models\Tool;
use App\Models\User;
use App\Notifications\AtheerProjectShared;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * ATHEER home (my projects, shared with me, my students'), creating
 * projects, and sharing them with Editors and Viewers.
 */
class ProjectController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $with = ['owner', 'members'];

        // Lecturers see their own students' projects, read-only.
        $students = collect();
        if ($user->isInstructor()) {
            $ownerIds = DB::table('lms_course_instructors as ci')->join('lms_enrollments as e', 'e.course_id', '=', 'ci.course_id')
                ->where('ci.user_id', $user->id)->pluck('e.user_id')
                ->merge(DB::table('scm_courses as c')->join('scm_enrollments as e', 'e.course_id', '=', 'c.id')
                    ->where('c.instructor_id', $user->id)->where('e.status', 'approved')->pluck('e.user_id'))
                ->unique()->reject(fn ($id) => $id === $user->id);
            $students = Project::with($with)->whereIn('owner_id', $ownerIds)->latest('updated_at')->limit(200)->get();
        }

        return view('atheer.index', [
            'hasAccess' => $user->canUseTool(Tool::ATHEER),
            'accessEnds' => $user->toolAccessEndsAt(Tool::ATHEER),
            'deletesOn' => $this->deletionDate($user),
            'mine' => Project::with($with)->where('owner_id', $user->id)->latest('updated_at')->get(),
            'shared' => Project::with($with)->whereHas('members', fn ($q) => $q->where('user_id', $user->id))->latest('updated_at')->get(),
            'students' => $students,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Project::class);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'genre' => ['nullable', 'string', 'max:100'],
        ]);

        $project = new Project($data);
        $project->owner_id = $request->user()->id;
        $project->save();

        return redirect()->route('atheer.project', $project);
    }

    /** The project workspace. The editors move in here section by section. */
    public function show(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        return view('atheer.workspace', [
            'project' => $project->load(['owner', 'members.user']),
            'canEdit' => Gate::allows('update', $project),
            'canManage' => Gate::allows('manage', $project),
            'role' => $this->roleLabel($request->user(), $project),
        ]);
    }

    /** The sections of a project that already run on the web. */
    public const SECTIONS = ['screenplay', 'schedule', 'budget', 'crew', 'characters', 'shots', 'storyboard', 'callsheets', 'scratchpad'];

    /** One editor section (React), full height, with the hub's bar on top. */
    public function section(Request $request, Project $project, string $section): View
    {
        Gate::authorize('view', $project);
        abort_unless(in_array($section, self::SECTIONS, true), 404);

        $canEdit = Gate::allows('update', $project);

        return view('atheer.editor', [
            'project' => $project->load(['owner', 'members']),
            'section' => $section,
            'canEdit' => $canEdit,
            'role' => $this->roleLabel($request->user(), $project),
            'boot' => [
                'projectId' => $project->id,
                'section' => $section,
                'canEdit' => $canEdit,
                'dataUrl' => route('atheer.data', $project),
                'csrf' => csrf_token(),
                'lang' => app()->getLocale() === 'en' ? 'en' : 'ar',
                'localeUrl' => route('locale.switch', '__LANG__'),
            ],
        ]);
    }

    public function update(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('manage', $project);

        $project->update($request->validate([
            'title' => ['required', 'string', 'max:255'],
            'genre' => ['nullable', 'string', 'max:100'],
            'logline' => ['nullable', 'string', 'max:2000'],
        ]));

        return back()->with('success', __('Project saved.'));
    }

    public function destroy(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('manage', $project);
        $request->validate(['confirm_title' => ['required', 'string', Rule::in([$project->title])]], [
            'confirm_title.in' => __('Type the project title exactly to delete it.'),
        ]);

        $project->delete();

        return redirect()->route('atheer.index')->with('success', __('Project deleted.'));
    }

    // ── Sharing ──────────────────────────────────────────────────────────

    public function sharing(Request $request, Project $project): View
    {
        Gate::authorize('view', $project);

        return view('atheer.sharing', [
            'project' => $project->load(['owner', 'members.user']),
            'canManage' => Gate::allows('manage', $project),
            'role' => $this->roleLabel($request->user(), $project),
        ]);
    }

    /**
     * Invite by email. Only people who have ATHEER access, in the same group
     * as the owner (college, short courses, buyers). If someone doesn't
     * qualify, the owner sees why and nothing is sent.
     */
    public function invite(Request $request, Project $project): RedirectResponse
    {
        Gate::authorize('manage', $project);

        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
            'role' => ['required', Rule::in([Project::ROLE_EDITOR, Project::ROLE_VIEWER])],
        ]);
        $owner = $project->owner;
        $person = User::where('email', Str::lower($data['email']))->first();

        $problem = match (true) {
            ! $person || ! $person->is_active => __('No active account has this email.'),
            $person->id === $owner->id => __('This is your own project.'),
            $person->account_type->group() !== $owner->account_type->group() => __('You can only share with people in your own group (college, short courses or buyers).'),
            ! $person->canUseTool(Tool::ATHEER) => __(':name does not have ATHEER access, so the project was not shared.', ['name' => $person->name]),
            default => null,
        };
        if ($problem) {
            return back()->withErrors(['email' => $problem])->withInput();
        }

        $member = ProjectMember::firstOrNew(['project_id' => $project->id, 'user_id' => $person->id]);
        $isNew = ! $member->exists;
        $member->fill(['role' => $data['role'], 'invited_by' => $request->user()->id])->save();

        if ($isNew) {
            $person->notify(new AtheerProjectShared($project, $request->user(), $data['role']));
        }

        return back()->with('success', $isNew
            ? __(':name can now open this project.', ['name' => $person->name])
            : __(':name\'s role was changed.', ['name' => $person->name]));
    }

    public function updateMember(Request $request, Project $project, ProjectMember $member): RedirectResponse
    {
        Gate::authorize('manage', $project);
        abort_unless($member->project_id === $project->id, 404);

        $member->update($request->validate(['role' => ['required', Rule::in([Project::ROLE_EDITOR, Project::ROLE_VIEWER])]]));

        return back()->with('success', __(':name\'s role was changed.', ['name' => $member->user->name]));
    }

    /** The owner removes someone; anyone may also leave a project shared with them. */
    public function removeMember(Request $request, Project $project, ProjectMember $member): RedirectResponse
    {
        abort_unless($member->project_id === $project->id, 404);
        $leaving = $member->user_id === $request->user()->id;
        abort_unless($leaving || Gate::allows('manage', $project), 403);

        $member->delete();

        return $leaving
            ? redirect()->route('atheer.index')->with('success', __('You left the project.'))
            : back()->with('success', __(':name can no longer open this project.', ['name' => $member->user->name]));
    }

    /**
     * When an owner's ATHEER access has ended, their projects are deleted a
     * week later. Show the earliest such date, if the countdown has started.
     */
    private function deletionDate(User $user): ?CarbonInterface
    {
        if ($user->canUseTool(Tool::ATHEER)) {
            return null;
        }

        $endedAt = Project::where('owner_id', $user->id)
            ->whereNotNull('access_ended_at')
            ->orderBy('access_ended_at')
            ->first()
            ?->access_ended_at;

        return $endedAt?->copy()->addDays((int) config('atheer.retention_delete_days'));
    }

    private function roleLabel(User $user, Project $project): string
    {
        return match (true) {
            $project->owner_id === $user->id => __('Owner'),
            $project->memberRole($user) === Project::ROLE_EDITOR => __('Editor'),
            $project->memberRole($user) === Project::ROLE_VIEWER => __('Viewer'),
            $user->isAdmin() => __('Admin · read-only'),
            default => __('Lecturer · read-only'),
        };
    }
}
