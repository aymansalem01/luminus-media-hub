<?php

namespace App\Models\Lms;

use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * A notice on the LMS noticeboard: for one course, or for the whole college
 * when it has no course.
 */
class Announcement extends Model
{
    public const PRIORITIES = ['info', 'important', 'urgent'];

    protected $table = 'lms_announcements';

    protected $fillable = ['course_id', 'author_id', 'title', 'content', 'priority'];

    /**
     * Announcements this person should see: college-wide ones and those of
     * their courses, minus any they dismissed.
     *
     * @param  Builder<Announcement>  $query
     */
    public function scopeFor(Builder $query, User $user): void
    {
        $query->where(fn (Builder $q) => $q
            ->whereNull('course_id')
            ->orWhereIn('course_id', Course::query()->visibleTo($user)->select('id')))
            ->whereNotIn('id', fn ($q) => $q->select('announcement_id')->from('lms_announcement_dismissals')->where('user_id', $user->id));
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
}
