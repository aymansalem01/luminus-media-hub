<?php

namespace App\Policies;

use App\Models\Course;
use App\Models\User;

/**
 * Authorization for the academy.
 *
 * Admins can do anything. Instructors manage only the courses they are
 * assigned to. Students reach course content only through an enrollment.
 */
class CoursePolicy
{
    /**
     * See the management area at all.
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isInstructor();
    }

    /**
     * See a course's public page.
     */
    public function view(?User $user, Course $course): bool
    {
        if ($course->isPublished()) {
            return true;
        }

        return $user !== null && ($user->isAdmin() || $user->teaches($course));
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isInstructor();
    }

    public function update(User $user, Course $course): bool
    {
        return $user->isAdmin() || $user->teaches($course);
    }

    public function delete(User $user, Course $course): bool
    {
        return $user->isAdmin();
    }

    /**
     * Add, edit, reorder or remove the course's modules and lessons.
     */
    public function manageContent(User $user, Course $course): bool
    {
        return $user->isAdmin() || $user->teaches($course);
    }

    /**
     * Reach the course as a learner: the lesson player and its attachments.
     */
    public function learn(User $user, Course $course): bool
    {
        if ($user->isAdmin() || $user->teaches($course)) {
            return true;
        }

        return $course->isPublished() && $user->isEnrolledIn($course);
    }

    /**
     * Grant or revoke other people's access to courses.
     */
    public function manageEnrollments(User $user): bool
    {
        return $user->isAdmin();
    }

    /**
     * Change who teaches a course.
     */
    public function assignInstructor(User $user): bool
    {
        return $user->isAdmin();
    }
}
