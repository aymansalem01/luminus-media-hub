<?php

namespace App\Models\Atheer;

use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * An ATHEER film project. Saved on the server only; it leaves only as
 * PDF, Excel or print exports.
 *
 * @property string $id
 * @property int $owner_id
 * @property string $title
 * @property int|null $updated_by
 * @property Carbon|null $access_ended_at
 * @property Carbon|null $access_warned_at
 * @property Carbon|null $access_final_warned_at
 */
class Project extends Model
{
    use HasUuids;

    public const ROLE_EDITOR = 'editor';

    public const ROLE_VIEWER = 'viewer';

    protected $table = 'atheer_projects';

    protected $fillable = ['title', 'logline', 'genre', 'status', 'shoot_days', 'shoot_start', 'shoot_end', 'title_page'];

    protected function casts(): array
    {
        return [
            'title_page' => 'array',
            'shoot_days' => 'integer',
            'access_ended_at' => 'datetime',
            'access_warned_at' => 'datetime',
            'access_final_warned_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_id');
    }

    /** @return HasMany<ProjectMember, $this> */
    public function members(): HasMany
    {
        return $this->hasMany(ProjectMember::class);
    }

    /** @return BelongsToMany<User, $this> */
    public function sharedWith(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'atheer_project_members', 'project_id', 'user_id')->withPivot('role')->withTimestamps();
    }

    /** "editor" or "viewer" for someone it is shared with, otherwise null. */
    public function memberRole(User $user): ?string
    {
        return $this->members->firstWhere('user_id', $user->id)?->role;
    }
}
