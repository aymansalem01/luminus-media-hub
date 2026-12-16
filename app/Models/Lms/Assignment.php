<?php

namespace App\Models\Lms;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property float $max_score
 * @property CarbonInterface|null $due_at
 */
class Assignment extends Model
{
    protected $table = 'lms_assignments';

    protected $fillable = ['course_id', 'grade_item_id', 'rubric_id', 'title', 'instructions', 'attachment_path', 'attachment_name', 'due_at', 'max_score', 'status'];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'max_score' => 'float'];
    }

    protected static function booted(): void
    {
        // The Brightspace link: an assignment always has its own grade item,
        // kept in step with its title and maximum score.
        static::created(function (Assignment $assignment) {
            $item = GradeItem::create([
                'course_id' => $assignment->course_id,
                'name' => $assignment->title,
                'max_score' => $assignment->max_score,
                'linked_type' => GradeItem::TYPE_ASSIGNMENT,
                'position' => (int) GradeItem::where('course_id', $assignment->course_id)->max('position') + 1,
            ]);
            $assignment->forceFill(['grade_item_id' => $item->id])->saveQuietly();
        });

        static::updated(function (Assignment $assignment) {
            $assignment->gradeItem?->update(['name' => $assignment->title, 'max_score' => $assignment->max_score]);
        });

        static::deleting(function (Assignment $assignment) {
            $assignment->gradeItem?->delete();
        });
    }

    public function isPastDue(): bool
    {
        return $this->due_at !== null && $this->due_at->isPast();
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return BelongsTo<GradeItem, $this> */
    public function gradeItem(): BelongsTo
    {
        return $this->belongsTo(GradeItem::class);
    }

    /** @return BelongsTo<Rubric, $this> */
    public function rubric(): BelongsTo
    {
        return $this->belongsTo(Rubric::class);
    }

    /** @return HasMany<Submission, $this> */
    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }
}