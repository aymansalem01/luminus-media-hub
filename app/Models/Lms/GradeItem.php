<?php

namespace App\Models\Lms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * One column of a course gradebook. An assignment owns one; others are manual.
 *
 * @property float $max_score
 * @property float $weight_percent
 */
class GradeItem extends Model
{
    public const TYPE_MANUAL = 'manual';

    public const TYPE_ASSIGNMENT = 'assignment';

    public const TYPE_QUIZ = 'quiz';

    protected $table = 'lms_grade_items';

    protected $fillable = ['course_id', 'name', 'max_score', 'weight_percent', 'linked_type', 'position'];

    protected function casts(): array
    {
        return ['max_score' => 'float', 'weight_percent' => 'float', 'position' => 'integer'];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return HasMany<GradeEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(GradeEntry::class);
    }

    /** @return HasOne<Assignment, $this> */
    public function assignment(): HasOne
    {
        return $this->hasOne(Assignment::class);
    }
}
