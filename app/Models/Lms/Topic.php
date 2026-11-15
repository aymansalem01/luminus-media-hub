<?php

namespace App\Models\Lms;

use App\Models\Concerns\HasTranslations;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * One item inside a lesson folder: a written page, an uploaded file, a video,
 * an image, an audio track, a link, or a drawing.
 *
 * @property string $type
 * @property string|null $video_url
 * @property string|null $file_path
 * @property string|null $file_mime
 */
class Topic extends Model
{
    use HasTranslations;

    public const TYPES = ['page', 'file', 'video', 'image', 'audio', 'link', 'drawing'];

    /** File types the browser may show inside the page; anything else is download-only. */
    public const INLINE_MIMES = [
        'application/pdf', 'image/jpeg', 'image/png', 'image/webp', 'image/gif',
        'video/mp4', 'video/quicktime', 'video/webm', 'audio/mpeg', 'audio/wav', 'audio/x-wav', 'audio/mp4',
    ];

    protected $table = 'lms_topics';

    protected $fillable = ['lesson_id', 'type', 'title_en', 'title_ar', 'body_en', 'body_ar', 'video_url', 'file_path', 'file_name', 'file_mime', 'position'];

    /** The topic type an uploaded file belongs to. */
    public static function typeForMime(string $mime): string
    {
        return match (true) {
            str_starts_with($mime, 'image/') => 'image',
            str_starts_with($mime, 'video/') => 'video',
            str_starts_with($mime, 'audio/') => 'audio',
            default => 'file',
        };
    }

    public function canShowInline(): bool
    {
        return $this->file_path !== null && in_array($this->file_mime, self::INLINE_MIMES, true);
    }

    public function isPdf(): bool
    {
        return $this->file_mime === 'application/pdf';
    }

    /**
     * A safe player address for a YouTube or Vimeo link, or null for any other link.
     */
    public function embedUrl(): ?string
    {
        $url = (string) $this->video_url;

        if (preg_match('~(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{11})~', $url, $match)) {
            return 'https://www.youtube-nocookie.com/embed/'.$match[1];
        }
        if (preg_match('~vimeo\.com/(?:video/)?(\d{6,12})~', $url, $match)) {
            return 'https://player.vimeo.com/video/'.$match[1];
        }

        return null;
    }

    /** The written text as safe HTML: Markdown in, with raw HTML and unsafe links removed. */
    public function bodyHtml(): string
    {
        return Str::markdown((string) $this->translated('body'), ['html_input' => 'strip', 'allow_unsafe_links' => false]);
    }

    /** @return BelongsTo<Lesson, $this> */
    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }
}
