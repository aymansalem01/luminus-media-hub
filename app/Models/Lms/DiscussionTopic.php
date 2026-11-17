<?php

namespace App\Models\Lms;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DiscussionTopic extends Model
{
    protected $table = 'lms_discussion_topics';

    protected $fillable = ['course_id', 'author_id', 'title', 'body', 'is_pinned', 'is_locked', 'last_activity_at'];

    protected function casts(): array
    {
        return ['is_pinned' => 'boolean', 'is_locked' => 'boolean', 'last_activity_at' => 'datetime'];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** @return HasMany<DiscussionReply, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(DiscussionReply::class, 'topic_id')->orderBy('id');
    }
}
