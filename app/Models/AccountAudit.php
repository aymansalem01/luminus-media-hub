<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * A record of an administrative action taken on a user account.
 *
 * @property int $id
 * @property int $user_id
 * @property int|null $actor_id
 * @property string $action
 * @property array<string, mixed>|null $metadata
 * @property string|null $ip_address
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class AccountAudit extends Model
{
    public const ACTION_CREATED = 'created';

    public const ACTION_UPDATED = 'updated';

    public const ACTION_PASSWORD_SET = 'password_set';

    public const ACTION_PASSWORD_RESET_EMAIL_SENT = 'password_reset_email_sent';

    public const ACTION_ACTIVATED = 'activated';

    public const ACTION_DEACTIVATED = 'deactivated';

    public const ACTION_TOOL_GRANTED = 'tool_granted';

    public const ACTION_TOOL_REVOKED = 'tool_revoked';

    /** @var list<string> */
    protected $fillable = ['user_id', 'actor_id', 'action', 'metadata', 'ip_address'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
