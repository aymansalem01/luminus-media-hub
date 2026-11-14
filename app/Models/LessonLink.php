<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $lesson_id
 * @property string $label
 * @property string $url
 * @property int $position
 */
class LessonLink extends Model
{
    protected $table = 'scm_lesson_links';

    protected $fillable = ['lesson_id', 'label', 'url', 'position'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'lesson_id' => 'integer',
            'position' => 'integer',
        ];
    }

    /**
     * The link's host, for showing where it goes ("zoom.us", "drive.google.com").
     */
    public function host(): string
    {
        return (string) preg_replace('/^www\./', '', (string) parse_url($this->url, PHP_URL_HOST));
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class, 'lesson_id');
    }
}
