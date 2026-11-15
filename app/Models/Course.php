<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * @property int $id
 * @property int|null $instructor_id
 * @property string $slug
 * @property string $title_ar
 * @property string $title_en
 * @property string|null $description_ar
 * @property string|null $description_en
 * @property string $category
 * @property string $format
 * @property int $price_cents
 * @property string $currency
 * @property string $status
 */
class Course extends Model
{
    use HasTranslations;

    public const CATEGORY_FILM = 'filmmaking';

    public const STATUS_DRAFT = 'draft';

    public const STATUS_PUBLISHED = 'published';

    protected $table = 'scm_courses';

    protected $fillable = [
        'instructor_id', 'slug', 'title_ar', 'title_en',
        'description_ar', 'description_en', 'category', 'format',
        'price_cents', 'currency', 'status', 'ends_at', 'allow_self_signup',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_cents' => 'integer',
            'instructor_id' => 'integer',
            'ends_at' => 'date',
            'allow_self_signup' => 'boolean',
        ];
    }

    /**
     * Course categories, keyed by stored value.
     *
     * @return array<string, string>
     */
    public static function categories(): array
    {
        return [
            'filmmaking' => 'Filmmaking',
            'ai' => 'AI',
            'design' => 'Design',
            'games' => 'Games',
            'audio' => 'Audio',
            'professional' => 'Professional',
        ];
    }

    /**
     * Delivery formats, keyed by stored value.
     *
     * @return array<string, string>
     */
    public static function formats(): array
    {
        return [
            'recorded' => 'Recorded',
            'live' => 'Live',
            'private' => 'Private',
        ];
    }

    /**
     * Build a unique, non-guessable slug from an English title.
     */
    public static function generateSlug(string $titleEn): string
    {
        return (Str::slug($titleEn) ?: 'course').'-'.Str::lower(Str::random(7));
    }

    /**
     * Film courses give their students ATHEER and the Film Simulation.
     */
    public function givesTools(): bool
    {
        return $this->category === self::CATEGORY_FILM;
    }

    /**
     * Whether people may register themselves for this course right now.
     */
    public function acceptsSelfSignup(): bool
    {
        return $this->allow_self_signup && $this->isPublished();
    }

    public function isPublished(): bool
    {
        return $this->status === self::STATUS_PUBLISHED;
    }

    /**
     * @param  Builder<$this>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where($this->qualifyColumn('status'), self::STATUS_PUBLISHED);
    }

    /** @return HasMany<Module, $this> */
    public function modules(): HasMany
    {
        return $this->hasMany(Module::class, 'course_id')->orderBy('position')->orderBy('id');
    }

    /** @return HasMany<Enrollment, $this> */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'course_id');
    }

    /** @return BelongsToMany<User, $this> */
    public function students(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'scm_enrollments', 'course_id', 'user_id')->withTimestamps();
    }

    /** @return BelongsTo<User, $this> */
    public function instructor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'instructor_id');
    }

    /**
     * Every lesson in the course, flattened across its modules.
     *
     * @return Collection<int, Lesson>
     */
    public function allLessons(): Collection
    {
        return $this->modules->flatMap(fn (Module $module) => $module->lessons);
    }
}
