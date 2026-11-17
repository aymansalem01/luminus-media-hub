<?php

namespace App\Policies;

use App\Models\Atheer\Project;
use App\Models\Tool;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Every ATHEER permission is decided here, on the server.
 *
 * - Owner: everything, while they have ATHEER access.
 * - Editor: open and change the project, while both they and the owner have access.
 * - Viewer: open and export only.
 * - Lecturers: open their own students' projects, read-only, without an invite.
 * - Admins: open every project, read-only.
 * When the owner's access ends, the project is read-only for everyone.
 */
class AtheerProjectPolicy
{
    public function before(User $user): ?bool
    {
        return $user->is_active ? null : false;
    }

    /** Start new projects: anyone with ATHEER access. */
    public function create(User $user): bool
    {
        return $user->canUseTool(Tool::ATHEER);
    }

    public function view(User $user, Project $project): bool
    {
        return $project->owner_id === $user->id
            || $project->memberRole($user) !== null
            || $user->isAdmin()
            || $this->teachesOwner($user, $project);
    }

    public function update(User $user, Project $project): bool
    {
        $canChange = $project->owner_id === $user->id || $project->memberRole($user) === Project::ROLE_EDITOR;

        return $canChange && $user->canUseTool(Tool::ATHEER) && $project->owner->canUseTool(Tool::ATHEER);
    }

    /** Invite, change roles, rename, delete: the owner only, while they have access. */
    public function manage(User $user, Project $project): bool
    {
        return $project->owner_id === $user->id && $user->canUseTool(Tool::ATHEER);
    }

    /**
     * A lecturer of a course the owner is enrolled in: an LMS course they
     * teach, or a short course they run.
     */
    private function teachesOwner(User $user, Project $project): bool
    {
        if (! $user->isInstructor()) {
            return false;
        }

        $lms = DB::table('lms_course_instructors as ci')
            ->join('lms_enrollments as e', 'e.course_id', '=', 'ci.course_id')
            ->where('ci.user_id', $user->id)->where('e.user_id', $project->owner_id)->exists();

        return $lms || DB::table('scm_courses as c')
            ->join('scm_enrollments as e', 'e.course_id', '=', 'c.id')
            ->where('c.instructor_id', $user->id)->where('e.user_id', $project->owner_id)
            ->where('e.status', 'approved')->exists();
    }
}
