<?php

namespace App\Models;

use App\Enums\AccountType;
use App\Models\Atheer\Project;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property int|null $role_id
 * @property AccountType $account_type
 * @property int|null $atheer_quota_bytes
 * @property bool $is_active
 * @property Carbon|null $deactivated_at
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, TwoFactorAuthenticatable;

    /** @var array<string, mixed> */
    protected $attributes = [
        'account_type' => 'short_course_student',
        'is_active' => true,
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role_id' => 'integer',
            'account_type' => AccountType::class,
            'atheer_quota_bytes' => 'integer',
            'is_active' => 'boolean',
            'deactivated_at' => 'datetime',
        ];
    }

    /** @return HasMany<ToolGrant, $this> */
    public function toolGrants(): HasMany
    {
        return $this->hasMany(ToolGrant::class);
    }

    /** @return HasMany<AccountAudit, $this> */
    public function accountAudits(): HasMany
    {
        return $this->hasMany(AccountAudit::class);
    }

    /** @return HasMany<Project, $this> */
    public function atheerProjects(): HasMany
    {
        return $this->hasMany(Project::class, 'owner_id');
    }

    /**
     * The sharing group ('school', 'short_courses' or 'buyers').
     */
    public function group(): string
    {
        return $this->account_type->group();
    }

    public function isStaff(): bool
    {
        return $this->account_type === AccountType::Staff;
    }

    /**
     * Whether the person may use a tool right now.
     */
    public function canUseTool(Tool|string $tool): bool
    {
        return $this->toolAccessEndsAt($tool) !== false;
    }

    /**
     * When the person's access to a tool ends: null for open-ended access,
     * a date for time-limited access, or false for no access at all.
     */
    public function toolAccessEndsAt(Tool|string $tool): CarbonInterface|false|null
    {
        $tool = is_string($tool) ? Tool::findByCode($tool) : $tool;

        if (! $tool || ! $tool->is_active || ! $this->is_active) {
            return false;
        }

        if ($this->account_type->getsAllTools()) {
            return null;
        }

        $grants = $this->toolGrants()->current()->where('tool_id', $tool->id)->get();

        // An open-ended grant wins.
        if ($grants->contains(fn (ToolGrant $grant) => $grant->ends_at === null)) {
            return null;
        }

        // Otherwise the latest end date counts, across grants and film courses.
        $ends = collect([$grants->max('ends_at'), $this->filmCourseToolsEndAt()])->filter();

        return $ends->isEmpty() ? false : $ends->max();
    }

    /**
     * Film short-course students get every tool until the end of the last
     * day of their course. A course with no end date gives no tool access.
     */
    private function filmCourseToolsEndAt(): ?CarbonInterface
    {
        if ($this->account_type !== AccountType::ShortCourseStudent) {
            return null;
        }

        $lastDay = $this->enrolledCourses()
            ->where('category', Course::CATEGORY_FILM)
            ->where('scm_courses.status', Course::STATUS_PUBLISHED)
            ->whereDate('ends_at', '>=', today())
            ->max('ends_at');

        return $lastDay ? now()->parse($lastDay)->endOfDay() : null;
    }

    /**
     * How much ATHEER storage this person has: their own limit if an admin
     * set one, otherwise the hub default.
     */
    public function atheerQuotaBytes(): int
    {
        return (int) ($this->atheer_quota_bytes ?? config('atheer.quota_bytes'));
    }

    /**
     * The active tools this person can use right now.
     *
     * @return Collection<int, Tool>
     */
    public function usableTools(): Collection
    {
        return Tool::query()->active()->get()->filter(fn (Tool $tool) => $this->canUseTool($tool))->values();
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }

    /** @return BelongsTo<Role, $this> */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'user_id');
    }

    /** @return BelongsToMany<Course, $this> */
    public function enrolledCourses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'scm_enrollments', 'user_id', 'course_id')
            ->wherePivot('status', Enrollment::STATUS_APPROVED)
            ->withTimestamps();
    }

    /** @return HasMany<Course, $this> */
    public function taughtCourses(): HasMany
    {
        return $this->hasMany(Course::class, 'instructor_id');
    }

    public function hasRole(string $code): bool
    {
        return $this->role_id !== null && $this->role_id === Role::idFor($code);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN);
    }

    public function isInstructor(): bool
    {
        return $this->hasRole(Role::INSTRUCTOR);
    }

    public function isStudent(): bool
    {
        return $this->hasRole(Role::STUDENT);
    }

    /**
     * Whether this user holds an enrollment for the given course.
     */
    public function isEnrolledIn(Course $course): bool
    {
        return $this->enrollments()->where('course_id', $course->id)->where('status', Enrollment::STATUS_APPROVED)->exists();
    }

    /**
     * Whether this user is the assigned instructor for the given course.
     */
    public function teaches(Course $course): bool
    {
        return $course->instructor_id !== null && $course->instructor_id === $this->id;
    }
}
