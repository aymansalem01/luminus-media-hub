<?php

namespace App\Support;

use App\Models\User;

/**
 * "Student view" and "view as instructor", as in the old LMS.
 *
 * Staff can look at the LMS through a lower role. While a view is on, the
 * server treats them as that role everywhere (pages, buttons and actions),
 * so what they see is exactly what that role gets. It is stored in the
 * session and only ever lowers what a person can do.
 */
class LmsViewMode
{
    public const SESSION = 'lms_view_mode';

    public const STUDENT = 'student';

    public const INSTRUCTOR = 'instructor';

    /** The person's real LMS role, ignoring any view. */
    public static function realRole(User $user): string
    {
        return $user->isAdmin() ? 'admin' : ($user->isInstructor() ? 'instructor' : 'student');
    }

    /** The view that is switched on, if the person is allowed it. */
    public static function current(User $user): ?string
    {
        $mode = session(self::SESSION);
        $real = self::realRole($user);

        return match (true) {
            $mode === self::STUDENT && $real !== 'student' => self::STUDENT,
            $mode === self::INSTRUCTOR && $real === 'admin' => self::INSTRUCTOR,
            default => null,
        };
    }

    /** The role the LMS treats the person as right now. */
    public static function role(User $user): string
    {
        return self::current($user) ?? self::realRole($user);
    }

    /** Which views this person may switch on. @return array<int, string> */
    public static function available(User $user): array
    {
        return match (self::realRole($user)) {
            'admin' => [self::STUDENT, self::INSTRUCTOR],
            'instructor' => [self::STUDENT],
            default => [],
        };
    }
}
