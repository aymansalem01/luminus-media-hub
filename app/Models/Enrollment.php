<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $course_id
 * @property int $user_id
 * @property string $source
 */
class Enrollment extends Model
{
    public const SOURCE_ADMIN = 'admin';

    public const SOURCE_SELF = 'self';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_PENDING = 'pending';

    protected $table = 'scm_enrollments';

    protected $fillable = ['course_id', 'user_id', 'source', 'status'];

    /** @var array<string, mixed> */
    protected $attributes = ['status' => self::STATUS_APPROVED];

    public function isPending(): bool
    {
        return $this->status === self::STATUS_PENDING;
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'course_id' => 'integer',
            'user_id' => 'integer',
        ];
    }

    /** @return BelongsTo<Course, $this> */
    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class, 'course_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
