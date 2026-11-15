<?php

namespace App\Models\Lms;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A scheduled online class. It is only an external meeting link.
 */
class LiveSession extends Model
{
    protected $table = 'lms_live_sessions';

    protected $fillable = ['course_id', 'created_by', 'title', 'starts_at', 'duration_minutes', 'meeting_url', 'recording_url'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'duration_minutes' => 'integer'];
    }

    public function hasEnded(): bool
    {
        return $this->starts_at->addMinutes($this->duration_minutes)->isPast();
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
