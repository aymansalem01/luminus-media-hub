<?php

namespace App\Models\Lms;

use App\Models\Concerns\HasTranslations;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A college program, such as Film or Audio, at one qualification level
 * (BA, 2-year diploma, 1-year diploma). The same name can exist at
 * several levels, so the level is part of how a program is told apart.
 */
class Program extends Model
{
    use HasTranslations;

    protected $table = 'lms_programs';

    protected $fillable = ['qualification', 'name_en', 'name_ar', 'description_en', 'description_ar'];

    /** @return array<string, string> qualification key → label in the current language */
    public static function qualificationOptions(): array
    {
        $locale = app()->getLocale() === 'ar' ? 'ar' : 'en';

        return collect(config('lms.qualifications'))->map(fn ($level) => $level[$locale])->all();
    }

    public function qualificationLabel(): ?string
    {
        return self::qualificationOptions()[$this->qualification] ?? null;
    }

    /** "Film · Bachelor (BA)" — the name with its level, as lists show it. */
    public function label(): string
    {
        return collect([$this->translated('name'), $this->qualificationLabel()])->filter()->join(' · ');
    }

    /**
     * Find a program from what a CSV cell says: its English or Arabic name,
     * optionally followed by the level ("Film (BA)", "Film - Diploma 2",
     * "سينما (بكالوريوس)"). When a name exists at several levels and none is
     * given, there is no single answer, so nothing is returned.
     */
    public static function findForImport(string $text): ?self
    {
        $text = trim($text);
        $level = null;
        $name = $text;

        if (preg_match('/^(.+?)\s*(?:\((.+)\)|[-–·]\s*(.+))$/u', $text, $match)) {
            $wanted = Str::lower(trim($match[2] ?: ($match[3] ?? '')));
            foreach (config('lms.qualifications') as $key => $labels) {
                if (in_array($wanted, array_map(fn ($label) => Str::lower($label), [$key, $labels['en'], $labels['ar'], $labels['short']]), true)) {
                    $level = $key;
                    $name = trim($match[1]);
                    break;
                }
            }
        }

        $matches = self::query()
            ->where(fn ($q) => $q->where('name_en', $name)->orWhere('name_ar', $name))
            ->when($level, fn ($q) => $q->where('qualification', $level))
            ->limit(2)->get();

        return $matches->count() === 1 ? $matches->first() : null;
    }

    /** @return HasMany<User, $this> */
    public function students(): HasMany
    {
        return $this->hasMany(User::class, 'lms_program_id');
    }

    /** @return HasMany<Course, $this> */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
