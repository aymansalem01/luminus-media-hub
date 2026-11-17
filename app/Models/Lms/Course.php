<?php

namespace App\Models\Lms;

use App\Models\Concerns\HasTranslations;
use App\Models\User;
use App\Support\LmsViewMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A college LMS course.
 *
 * @property int $id
 * @property string $code
 * @property string $status
 */
class Course extends Model
{
    use HasTranslations;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $table = 'lms_courses';

    protected $fillable = ['program_id', 'is_university_requirement', 'code', 'intake', 'title_en', 'title_ar', 'description_en', 'description_ar', 'status'];

    protected function casts(): array
    {
        return ['is_university_requirement' => 'boolean'];
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    /**
     * Courses listed for a person: all for admins, taught ones for instructors,
     * published enrolled ones for students. Staff previewing in student view
     * or instructor view see the courses they teach.
     *
     * @param  Builder<Course>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        if (LmsViewMode::role($user) === 'admin') {
            return;
        }

        $query->where(fn (Builder $q) => $q
            ->whereHas('instructors', fn (Builder $q) => $q->whereKey($user->id))
            ->orWhere(fn (Builder $q) => $q
                ->where('status', self::STATUS_PUBLISHED)
                ->whereHas('students', fn (Builder $q) => $q->whereKey($user->id))));
    }

    /** @return BelongsTo<Program, $this> */
    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'lms_course_instructors', 'course_id', 'user_id')->withTimestamps();
    }

    /** @return BelongsToMany<User, $this> */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'lms_enrollments', 'course_id', 'user_id')->withTimestamps();
    }

    /** @return HasMany<Lesson, $this> */
    public function lessons(): HasMany
    {
        return $this->hasMany(Lesson::class)->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<LiveSession, $this> */
    public function liveSessions(): HasMany
    {
        return $this->hasMany(LiveSession::class)->orderBy('starts_at');
    }

    /** @return HasMany<Assignment, $this> */
    public function assignments(): HasMany
    {
        return $this->hasMany(Assignment::class)->orderByRaw('due_at is null')->orderBy('due_at')->orderBy('id');
    }

    /** @return HasMany<Quiz, $this> */
    public function quizzes(): HasMany
    {
        return $this->hasMany(Quiz::class)->orderBy('id');
    }

    /** @return HasMany<Rubric, $this> */
    public function rubrics(): HasMany
    {
        return $this->hasMany(Rubric::class)->orderBy('title');
    }

    /** @return HasMany<GradeItem, $this> */
    public function gradeItems(): HasMany
    {
        return $this->hasMany(GradeItem::class)->orderBy('position')->orderBy('id');
    }

    public function isTaughtBy(User $user): bool
    {
        return $this->instructors()->whereKey($user->id)->exists();
    }

    public function hasStudent(User $user): bool
    {
        return $this->students()->whereKey($user->id)->exists();
    }
}
