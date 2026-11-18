<?php

namespace App\Models\Lms;

use App\Models\Concerns\HasTranslations;
use App\Models\User;
use App\Support\LmsViewMode;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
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

    public const REQUIREMENT_UNIVERSITY = 'university';

    public const REQUIREMENT_FACULTY = 'faculty';

    public const REQUIREMENT_PROGRAM = 'program';

    protected $fillable = ['subject_id', 'intake_id', 'semester_id', 'requirement', 'credit_hours', 'code', 'intake', 'title_en', 'title_ar', 'description_en', 'description_ar', 'status'];

    protected $attributes = ['requirement' => self::REQUIREMENT_PROGRAM];

    protected function casts(): array
    {
        return ['credit_hours' => 'integer'];
    }

    /** @return array<string, string> requirement key → label in the current language */
    public static function requirementOptions(): array
    {
        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';

        return collect(config('lms.requirements'))->map(fn ($kind) => $kind[$locale])->all();
    }

    /** The requirement key a CSV word stands for ("sae_core" → faculty), or null. */
    public static function requirementFromText(string $text): ?string
    {
        $text = mb_strtolower(trim($text));
        foreach (config('lms.requirements') as $key => $kind) {
            if ($text === $key || in_array($text, $kind['aliases'], true)) {
                return $key;
            }
        }

        return null;
    }

    public function requirementLabel(): string
    {
        return self::requirementOptions()[$this->requirement] ?? '';
    }

    public function isUniversityRequirement(): bool
    {
        return $this->requirement === self::REQUIREMENT_UNIVERSITY;
    }

    /** "University requirement" or "Program requirement · 6101, M253" for lists. */
    public function placementLabel(): string
    {
        $codes = $this->programs->map(fn (Program $program) => $program->code ?: $program->translated('name'))->join('، ');

        return $this->requirementLabel().($codes !== '' && ! $this->isUniversityRequirement() ? ' · '.$codes : '');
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

    /** A subject (master course) has no intake; an offering is a subject taught to one intake. */
    public function isSubject(): bool
    {
        return $this->intake_id === null;
    }

    /**
     * Its semester is over. Students can still read it but no longer submit,
     * take quizzes or post.
     */
    public function hasEnded(): bool
    {
        return (bool) $this->semester?->hasEnded();
    }

    /** @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Semester, $this> */
    public function semester(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Semester::class);
    }

    /** @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Intake, $this> */
    public function intakeGroup(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Intake::class, 'intake_id');
    }

    /** @return \Illuminate\Database\Eloquent\Relations\BelongsTo<Course, $this> the master course */
    public function subject(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo(Course::class, 'subject_id');
    }

    /** @return HasMany<Course, $this> every intake's copy of this subject */
    public function offerings(): HasMany
    {
        return $this->hasMany(Course::class, 'subject_id');
    }

    /**
     * The programs whose study plan includes this course. University
     * requirements are usually in every plan, faculty ones in several.
     *
     * @return BelongsToMany<Program, $this>
     */
    public function programs(): BelongsToMany
    {
        return $this->belongsToMany(Program::class, 'lms_course_program', 'course_id', 'program_id');
    }

    /** @return BelongsToMany<Course, $this> courses a student must pass first */
    public function prerequisites(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'lms_course_prerequisites', 'course_id', 'prerequisite_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function instructors(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'lms_course_instructors', 'course_id', 'user_id')->withTimestamps();
    }

    /** @return BelongsToMany<User, $this> */
    public function students(): BelongsToMany
    {
        // Only enrolled students: a withdrawn student loses access everywhere at once.
        return $this->belongsToMany(User::class, 'lms_enrollments', 'course_id', 'user_id')
            ->withTimestamps()->wherePivot('status', 'enrolled');
    }

    /**
     * Everyone ever enrolled, withdrawn included, for the roster.
     *
     * @return BelongsToMany<User, $this>
     */
    public function rosterStudents(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'lms_enrollments', 'course_id', 'user_id')
            ->withTimestamps()->withPivot(['status', 'withdrawn_at']);
    }

    /**
     * Enrol students, reinstating any who had been withdrawn.
     *
     * @param  iterable<int>  $userIds
     */
    public function enrol(iterable $userIds): void
    {
        $now = now();
        $rows = collect($userIds)->unique()->map(fn ($id) => [
            'course_id' => $this->id, 'user_id' => (int) $id, 'status' => 'enrolled', 'withdrawn_at' => null, 'created_at' => $now, 'updated_at' => $now,
        ])->values()->all();

        if ($rows) {
            \Illuminate\Support\Facades\DB::table('lms_enrollments')->upsert($rows, ['course_id', 'user_id'], ['status', 'withdrawn_at', 'updated_at']);
        }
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
