<?php

namespace App\Models\Lms;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int|null $time_limit_minutes
 * @property int|null $max_attempts
 * @property CarbonInterface|null $available_at
 * @property CarbonInterface|null $due_at
 */
class Quiz extends Model
{
    /** Extra seconds allowed after the time limit, for slow connections. */
    public const GRACE_SECONDS = 60;

    protected $table = 'lms_quizzes';

    protected $fillable = ['course_id', 'grade_item_id', 'title', 'description', 'available_at', 'time_limit_minutes', 'max_attempts', 'due_at', 'status'];

    protected function casts(): array
    {
        return ['available_at' => 'datetime', 'due_at' => 'datetime', 'time_limit_minutes' => 'integer', 'max_attempts' => 'integer'];
    }

    protected static function booted(): void
    {
        // Same link as assignments: a quiz always has its own grade item.
        static::created(function (Quiz $quiz) {
            $item = GradeItem::create([
                'course_id' => $quiz->course_id, 'name' => $quiz->title, 'max_score' => 1,
                'linked_type' => GradeItem::TYPE_QUIZ,
                'position' => (int) GradeItem::where('course_id', $quiz->course_id)->max('position') + 1,
            ]);
            $quiz->forceFill(['grade_item_id' => $item->id])->saveQuietly();
        });

        static::updated(fn (Quiz $quiz) => $quiz->gradeItem?->update(['name' => $quiz->title]));
        static::deleting(fn (Quiz $quiz) => $quiz->gradeItem?->delete());
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isAvailable(): bool
    {
        return $this->available_at === null || $this->available_at->isPast();
    }

    public function totalPoints(): float
    {
        return (float) $this->questions->sum('points');
    }

    /** Keep the grade item's maximum equal to the quiz's total points. */
    public function syncGradeItemMaximum(): void
    {
        $this->unsetRelation('questions');
        $this->gradeItem?->update(['max_score' => max($this->totalPoints(), 1)]);
    }

    public function attemptsLeft(User $student): ?int
    {
        if ($this->max_attempts === null) {
            return null;
        }

        return max(0, $this->max_attempts - $this->attempts()->where('student_id', $student->id)->count());
    }

    /**
     * Put the student's best finished attempt into the gradebook.
     * The entry stays hidden until an instructor releases it.
     */
    public function syncGrade(int $studentId): void
    {
        if (! $this->grade_item_id) {
            return;
        }

        $best = $this->attempts()->where('student_id', $studentId)->whereNotNull('submitted_at')->max('score');
        if ($best === null) {
            return;
        }

        $entry = GradeEntry::firstOrNew(['grade_item_id' => $this->grade_item_id, 'student_id' => $studentId]);
        $entry->fill(['score' => (float) $best, 'graded_at' => now()])->save();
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

    /** @return HasMany<QuizQuestion, $this> */
    public function questions(): HasMany
    {
        return $this->hasMany(QuizQuestion::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<QuizAttempt, $this> */
    public function attempts(): HasMany
    {
        return $this->hasMany(QuizAttempt::class);
    }
}