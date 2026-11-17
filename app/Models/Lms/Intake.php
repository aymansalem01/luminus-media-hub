<?php

namespace App\Models\Lms;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * A program's group of students who start together, e.g. F1026 (film
 * diploma, October 2026) or BA1026-F (film BA, October 2026).
 *
 * @property Carbon $starts_on
 */
class Intake extends Model
{
    protected $table = 'lms_intakes';

    protected $fillable = ['program_id', 'code', 'starts_on'];

    protected function casts(): array
    {
        return ['starts_on' => 'date'];
    }

    /**
     * The code the college has always used: prefix + month + year (F1026),
     * or BA + month + year + prefix for a bachelor (BA1026-F).
     */
    public static function codeFor(Program $program, Carbon $start): ?string
    {
        if (! $program->intake_prefix) {
            return null;
        }

        $date = $start->format('my');
        $prefix = strtoupper($program->intake_prefix);

        return $program->qualification === 'ba' ? 'BA'.$date.'-'.$prefix : $prefix.$date;
    }

    /** "F1026 · Digital Filmmaking · October 2026" */
    public function label(): string
    {
        return collect([$this->code, $this->program?->translated('name'), $this->starts_on->translatedFormat('F Y')])->filter()->join(' · ');
    }

    /** @return BelongsTo<Program, $this> */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /** @return HasMany<User, $this> */
    public function students(): HasMany
    {
        return $this->hasMany(User::class, 'lms_intake_id');
    }

    /** @return HasMany<Course, $this> */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
