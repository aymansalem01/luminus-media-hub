<?php

namespace App\Support;

use App\Models\Lms\Course;
use App\Models\User;
use App\Notifications\HubNotice;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

/** Sends in-app notices (the bell) for things people need to know about. */
class Notify
{
    /**
     * @param  User|iterable<User>  $users
     * @param  array<string, string>  $params
     */
    public static function users(User|iterable $users, string $kind, string $text, array $params, string $url, ?User $except = null): void
    {
        $users = collect($users instanceof User ? [$users] : $users)
            ->filter(fn (User $u) => $u->is_active && ! $u->is($except))->unique('id');

        if ($users->isNotEmpty()) {
            Notification::send($users, new HubNotice($kind, $text, $params, $url));
        }
    }

    /** Everyone enrolled in a course (withdrawn students are not enrolled). */
    public static function courseStudents(Course $course, string $kind, string $text, array $params, string $url): void
    {
        self::users($course->students()->get(), $kind, $text, ['course' => $course->code] + $params, $url);
    }

    /** @param  Collection<int, int>|array<int, int>  $ids */
    public static function userIds(iterable $ids, string $kind, string $text, array $params, string $url): void
    {
        self::users(User::whereIn('id', collect($ids)->unique())->get(), $kind, $text, $params, $url);
    }
}
