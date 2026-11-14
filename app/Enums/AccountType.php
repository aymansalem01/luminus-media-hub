<?php

namespace App\Enums;

/**
 * The fixed type every account gets when it is created. It decides which part
 * of the hub the person belongs to, and the two school groups never overlap.
 */
enum AccountType: string
{
    case SchoolStudent = 'school_student';
    case Staff = 'staff';
    case ShortCourseStudent = 'short_course_student';
    case Buyer = 'buyer';

    public function label(): string
    {
        return match ($this) {
            self::SchoolStudent => __('School student'),
            self::Staff => __('Staff'),
            self::ShortCourseStudent => __('Short-course student'),
            self::Buyer => __('Tool buyer'),
        };
    }

    /**
     * The sharing group: people can only share work inside their own group.
     */
    public function group(): string
    {
        return match ($this) {
            self::SchoolStudent, self::Staff => 'school',
            self::ShortCourseStudent => 'short_courses',
            self::Buyer => 'buyers',
        };
    }

    /**
     * School students and staff get every tool for as long as they are active.
     */
    public function getsAllTools(): bool
    {
        return $this === self::SchoolStudent || $this === self::Staff;
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $case) {
            $options[$case->value] = $case->label();
        }

        return $options;
    }
}
