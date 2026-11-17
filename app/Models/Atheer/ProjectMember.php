<?php

namespace App\Models\Atheer;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Someone a project is shared with, as Editor or Viewer. */
class ProjectMember extends Model
{
    protected $table = 'atheer_project_members';

    protected $fillable = ['project_id', 'user_id', 'role', 'invited_by'];

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
