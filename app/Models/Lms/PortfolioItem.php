<?php

namespace App\Models\Lms;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One piece of work in a student's portfolio. */
class PortfolioItem extends Model
{
    public const VISIBILITY_PRIVATE = 'private';

    public const VISIBILITY_SHARED = 'shared';

    protected $table = 'lms_portfolio_items';

    protected $fillable = ['title', 'description', 'visibility'];

    protected function casts(): array
    {
        return ['file_size' => 'integer'];
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function isShared(): bool
    {
        return $this->visibility === self::VISIBILITY_SHARED;
    }

    /** Images, sound, video and PDFs open in the browser; nothing else does. */
    public function canShowInline(): bool
    {
        return in_array($this->kind, ['image', 'video', 'audio'], true) || $this->file_mime === 'application/pdf';
    }

    /** "youtube.com", "drive.google.com" … for a link's label. */
    public function linkHost(): ?string
    {
        return $this->link_url ? preg_replace('/^www\./', '', (string) parse_url($this->link_url, PHP_URL_HOST)) : null;
    }
}
