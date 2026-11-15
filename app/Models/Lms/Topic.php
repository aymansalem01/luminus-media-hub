<?php

namespace App\Models\Lms;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One piece of lesson content: text, an optional video link and an optional file.
 */
class Topic extends Model
{
    use HasTranslations;

    protected $table = 'lms_topics';

    protected $fillable = ['lesson_id', 'title_en', 'title_ar', 'body_en', 'body_ar', 'video_url', 'file_path', 'file_name', 'position'];

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
