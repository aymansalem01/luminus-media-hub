<?php

namespace App\Policies;

use App\Models\Lms\Course;
use App\Models\User;
use App\Support\LmsViewMode;

/**
 * Every LMS permission is decided here, on the server.
 * Hiding a button is never the protection.
 *
 * Staff in "student view" or "view as instructor" are judged as that role
 * (see LmsViewMode), so a view only ever takes permissions away.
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
     * Open the course: its staff (also while previewing it in a view), and
     * enrolled students once it is published.
     */
    public function view(User $user, Course $course): bool
    {
        $isStaff = $user->isAdmin() || ($user->isInstructor() && $course->isTaughtBy($user));

        return $isStaff || ($course->isPublished() && $course->hasStudent($user));
    }

    /**
     * Submit work, take quizzes and post: anyone who can open the course,
     * but students only until its semester ends. After that it is read-only
     * for them; its teachers keep full access.
     */
    public function participate(User $user, Course $course): bool
    {
        return $this->view($user, $course) && ($this->teach($user, $course) || ! $course->hasEnded());
    }

    /**
     * Manage the course's content and live classes: admins and its own instructors.
     * Students never pass this, so they can only join a live class, not create one.
     */
    public function teach(User $user, Course $course): bool
    {
        return match (LmsViewMode::role($user)) {
            'admin' => true,
            'instructor' => $course->isTaughtBy($user),
            default => false,
        };
    }

    /**
     * Create courses, assign instructors, enrol students: admins only.
     */
    public function administer(User $user): bool
    {
        return LmsViewMode::role($user) === 'admin';
    }
}
