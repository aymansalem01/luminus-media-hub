<?php

namespace App\Models\Lms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A semester with real dates. Its dates decide whether its courses are
 * upcoming, current or past.
 *
 * @property Carbon $starts_on
 * @property Carbon $ends_on
 */
class Semester extends Model
{
    public const TYPES = ['first' => 1, 'second' => 2, 'summer' => 3];

    /** Usual length when no end date is given: 16 weeks, summer 2 months. */
    public const WEEKS = ['first' => 16, 'second' => 16, 'summer' => 8];

    protected $table = 'lms_semesters';

    protected $fillable = ['code', 'type', 'academic_year', 'starts_on', 'ends_on'];

    protected function casts(): array
    {
        return ['starts_on' => 'date', 'ends_on' => 'date'];
    }

    /** @return array<string, string> */
    public static function typeOptions(): array
    {
        return ['first' => __('First semester'), 'second' => __('Second semester'), 'summer' => __('Summer semester')];
    }

    /** The academic year a date falls in: from August on it is the next one ("2026/2027"). */
    public static function academicYearFor(Carbon $date): string
    {
        $start = $date->month >= 8 ? $date->year : $date->year - 1;

        return $start.'/'.($start + 1);
    }

    /** The study plan code: academic year start + semester number (20261, 20262, 20263). */
    public static function codeFor(string $type, string $academicYear): string
    {
        return substr($academicYear, 0, 4).self::TYPES[$type];
    }

    /** The semester running today, or null between semesters. */
    public static function current(): ?self
    {
        $today = now()->toDateString();

        return self::where('starts_on', '<=', $today)->where('ends_on', '>=', $today)->orderBy('starts_on')->first();
    }

    public function status(): string
    {
        $today = now()->startOfDay();

        return match (true) {
            $this->starts_on->gt($today) => 'upcoming',
            $this->ends_on->lt($today) => 'past',
            default => 'current',
        };
    }

    public function hasEnded(): bool
    {
        return $this->status() === 'past';
    }

    public function typeLabel(): string
    {
        return self::typeOptions()[$this->type] ?? $this->type;
    }

    /** "20261 · First semester 2026/2027" */
    public function label(): string
    {
        return $this->code.' · '.$this->typeLabel().' '.$this->academic_year;
    }

    /** @return HasMany<Course, $this> */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
