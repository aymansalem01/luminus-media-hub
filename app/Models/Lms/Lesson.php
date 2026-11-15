<?php

namespace App\Models\Lms;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A lesson is a named folder inside a course. It holds topics.
 */
class Lesson extends Model
{
    use HasTranslations;

    protected $table = 'lms_lessons';

    protected $fillable = ['course_id', 'title_en', 'title_ar', 'position'];

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return HasMany<Topic, $this> */
    public function topics(): HasMany
    {
        return $this->hasMany(Topic::class)->orderBy('position')->orderBy('id');
    }
}
