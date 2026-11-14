<?php

namespace App\Models;

use App\Models\Concerns\HasTranslations;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $module_id
 * @property string $title_ar
 * @property string|null $title_en
 * @property string|null $content_ar
 * @property string|null $content_en
 * @property string $type
 * @property string|null $file_path
 * @property string|null $file_original_name
 * @property int $position
 * @property CarbonInterface|null $session_starts_at
 * @property int|null $session_duration_minutes
 * @property string|null $meeting_url
 */
class Lesson extends Model
{
    use HasTranslations;

    public const TYPE_TEXT = 'text';

    public const TYPE_FILE = 'file';

    protected $table = 'scm_lessons';

    protected $fillable = [
        'module_id', 'title_ar', 'title_en', 'content_ar', 'content_en',
        'type', 'file_path', 'file_original_name', 'position',
        'session_starts_at', 'session_duration_minutes', 'meeting_url',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'module_id' => 'integer',
            'position' => 'integer',
            'session_starts_at' => 'datetime',
            'session_duration_minutes' => 'integer',
        ];
    }

    /**
     * Whether this lesson is a scheduled live session (has a time or a meeting link).
     */
    public function isLiveSession(): bool
    {
        return $this->session_starts_at !== null || filled($this->meeting_url);
    }

    public function sessionEndsAt(): ?CarbonInterface
    {
        return $this->session_starts_at?->copy()->addMinutes($this->session_duration_minutes ?: 60);
    }

    /**
     * Where a scheduled session stands right now: upcoming, soon, live, ended — or null if unscheduled.
     */
    public function sessionState(?CarbonInterface $now = null): ?string
    {
        if ($this->session_starts_at === null) {
            return null;
        }

        $now ??= now();

        return match (true) {
            $now->greaterThanOrEqualTo($this->sessionEndsAt()) => 'ended',
            $now->greaterThanOrEqualTo($this->session_starts_at) => 'live',
            $now->greaterThanOrEqualTo($this->session_starts_at->copy()->subMinutes(config('academy.join_window_minutes'))) => 'soon',
            default => 'upcoming',
        };
    }

    /**
     * Session start in the school's timezone, for display and form inputs.
     */
    public function localSessionStart(): ?CarbonInterface
    {
        return $this->session_starts_at?->copy()->setTimezone(config('academy.timezone'));
    }

    /** @return HasMany<LessonLink, $this> */
    public function links(): HasMany
    {
        return $this->hasMany(LessonLink::class, 'lesson_id')->orderBy('position')->orderBy('id');
    }

    public function hasAttachment(): bool
    {
        return $this->type === self::TYPE_FILE && $this->file_path !== null;
    }

    /**
     * A filesystem-safe name for the attachment download.
     */
    public function downloadName(): string
    {
        return basename($this->file_original_name ?: 'lesson-file');
    }

    /**
     * Attachment types that can be shown inside the lesson, keyed by stored extension.
     *
     * @return array<string, array{kind: string, mime: string}>
     */
    public static function inlineMediaTypes(): array
    {
        return [
            'mp4' => ['kind' => 'video', 'mime' => 'video/mp4'],
            'mp3' => ['kind' => 'audio', 'mime' => 'audio/mpeg'],
            'jpg' => ['kind' => 'image', 'mime' => 'image/jpeg'],
            'jpeg' => ['kind' => 'image', 'mime' => 'image/jpeg'],
            'png' => ['kind' => 'image', 'mime' => 'image/png'],
            'pdf' => ['kind' => 'pdf', 'mime' => 'application/pdf'],
        ];
    }

    /**
     * How the attachment can be shown inline: video, audio, image, pdf — or null for download only.
     *
     * Based on the stored file's extension, which Laravel derives from the
     * detected content type at upload, not on the name the uploader chose.
     *
     * @return array{kind: string, mime: string}|null
     */
    public function inlineMedia(): ?array
    {
        if (! $this->hasAttachment()) {
            return null;
        }

        $extension = strtolower(pathinfo((string) $this->file_path, PATHINFO_EXTENSION));

        return self::inlineMediaTypes()[$extension] ?? null;
    }

    /** @return BelongsTo<Module, $this> */
    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'module_id');
    }

    /** @return HasMany<LessonProgress, $this> */
    public function progress(): HasMany
    {
        return $this->hasMany(LessonProgress::class, 'lesson_id');
    }
}
