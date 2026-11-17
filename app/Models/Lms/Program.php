<?php

namespace App\Models\Lms;

use App\Models\Concerns\HasTranslations;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

/**
 * A college program, such as Digital Filmmaking (6101), at one qualification
 * level (BA, 2-year diploma, 1-year diploma). The official code comes from
 * the study plan; the same name can exist at several levels.
 */
class Program extends Model
{
    use HasTranslations;

    protected $table = 'lms_programs';

    protected $fillable = ['code', 'intake_prefix', 'qualification', 'credit_hours', 'name_en', 'name_ar', 'description_en', 'description_ar'];

    protected function casts(): array
    {
        return ['credit_hours' => 'integer'];
    }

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

    /** "6101 · Digital Filmmaking · Diploma (2 years)" — as lists show it. */
    public function label(): string
    {
        return collect([$this->code, $this->translated('name'), $this->qualificationLabel()])->filter()->join(' · ');
    }

    /**
     * Find a program from what a CSV cell says: its code ("6101"), its English
     * or Arabic name, or the name followed by the level ("Film (BA)",
     * "Film - Diploma 2"). When a name exists at several levels and none is
     * given, there is no single answer, so nothing is returned.
     */
    public static function findForImport(string $text): ?self
    {
        $text = trim($text);
        if ($text === '') {
            return null;
        }

        if ($byCode = self::where('code', $text)->first()) {
            return $byCode;
        }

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

    /** @return HasMany<Intake, $this> */
    public function intakes(): HasMany
    {
        return $this->hasMany(Intake::class);
    }

    /** @return BelongsToMany<Course, $this> the courses in this program's study plan */
    public function courses(): BelongsToMany
    {
        return $this->belongsToMany(Course::class, 'lms_course_program', 'program_id', 'course_id');
    }
}
