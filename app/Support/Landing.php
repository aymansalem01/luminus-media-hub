<?php

namespace App\Support;

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * The marketing home page content: sample defaults from
 * resources/landing/defaults.php, overridden by what marketing saved.
 */
class Landing
{
    public const KEY = 'landing';

    /** @return array{en: array<string, mixed>, ar: array<string, mixed>, images: array<int, string>} */
    public static function defaults(): array
    {
        return require resource_path('landing/defaults.php');
    }

    /**
     * Every editable text field as a dot key, e.g. "faq.items.0.q".
     *
     * @return array<int, string>
     */
    public static function fields(): array
    {
        return array_keys(Arr::dot(self::defaults()['en']));
    }

    /** @return array<int, string> */
    public static function imageSlots(): array
    {
        return self::defaults()['images'];
    }

    /** @return array{en?: array<string, string>, ar?: array<string, string>, images?: array<string, string>} */
    public static function saved(): array
    {
        $json = DB::table('site_content')->where('key', self::KEY)->value('data');

        return $json ? (json_decode($json, true) ?: []) : [];
    }

    public static function isSample(): bool
    {
        return self::saved() === [];
    }

    /**
     * The content for one language, with saved text applied over the defaults.
     *
     * @return array<string, mixed>
     */
    public static function content(string $locale): array
    {
        $locale = $locale === 'ar' ? 'ar' : 'en';
        $content = self::defaults()[$locale];

        foreach (self::saved()[$locale] ?? [] as $field => $value) {
            if (is_string($value) && $value !== '' && Arr::has($content, $field)) {
                Arr::set($content, $field, $value);
            }
        }

        return $content;
    }

    /**
     * Uploaded image URLs by slot.
     *
     * @return array<string, string>
     */
    public static function images(): array
    {
        $images = [];
        foreach (self::saved()['images'] ?? [] as $slot => $file) {
            if (in_array($slot, self::imageSlots(), true)) {
                $images[$slot] = route('landing.media', ['file' => $file]);
            }
        }

        return $images;
    }
}
