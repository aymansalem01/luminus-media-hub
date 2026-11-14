<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Time-limited access to one tool, for people who don't get tools automatically.
 *
 * @property int $id
 * @property int $user_id
 * @property int $tool_id
 * @property string $source
 * @property string|null $source_ref
 * @property Carbon $starts_at
 * @property Carbon|null $ends_at
 * @property Carbon|null $revoked_at
 * @property int|null $granted_by
 */
class ToolGrant extends Model
{
    public const SOURCE_MANUAL = 'manual';

    public const SOURCE_SHORT_COURSE = 'short_course';

    public const SOURCE_PURCHASE = 'purchase';

    protected $fillable = ['user_id', 'tool_id', 'source', 'source_ref', 'starts_at', 'ends_at', 'revoked_at', 'granted_by'];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    /** @param  Builder<ToolGrant>  $query */
    public function scopeCurrent(Builder $query): void
    {
        $query->whereNull('revoked_at')
            ->where('starts_at', '<=', now())
            ->where(fn (Builder $q) => $q->whereNull('ends_at')->orWhere('ends_at', '>', now()));
    }

    public function isCurrent(): bool
    {
        return $this->revoked_at === null
            && $this->starts_at->lte(now())
            && ($this->ends_at === null || $this->ends_at->gt(now()));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Tool, $this> */
    public function tool(): BelongsTo
    {
        return $this->belongsTo(Tool::class);
    }

    /** @return BelongsTo<User, $this> */
    public function grantedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'granted_by');
    }
}
