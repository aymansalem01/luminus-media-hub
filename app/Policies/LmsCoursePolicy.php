<?php

namespace App\Policies;

use App\Models\Lms\Course;
use App\Models\User;

/**
 * Every LMS permission is decided here, on the server.
 * Hiding a button is never the protection.
 */
class LmsCoursePolicy
{
    /**
     * Only college accounts (students and staff) may enter the LMS at all.
     */
    public function before(User $user): ?bool
    {
        return $user->is_active && $user->account_type->group() === 'school' ? null : false;
    }

    /**
     * Open the course: admins, its instructors, and enrolled students once it is published.
     */
    public function view(User $user, Course $course): bool
    {
        return $this->teach($user, $course) || ($course->isPublished() && $course->hasStudent($user));
    }

    /**
     * Manage the course's content and live classes: admins and its own instructors.
     * Students never pass this, so they can only join a live class, not create one.
     */
    public function teach(User $user, Course $course): bool
    {
        return $user->isAdmin() || ($user->isInstructor() && $course->isTaughtBy($user));
    }

    /**
     * Create courses, assign instructors, enrol students: admins only.
     */
    public function administer(User $user): bool
    {
        return $user->isAdmin();
    }
}
