<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\App;

/**
 * Read bilingual columns (title_ar / title_en) in the active locale.
 */
trait HasTranslations
{
    /**
     * The value of "{$attribute}_{locale}", falling back to the other language when empty.
     */
    public function translated(string $attribute): ?string
    {
        $primary = App::getLocale() === 'en' ? 'en' : 'ar';
        $fallback = $primary === 'en' ? 'ar' : 'en';

        $value = $this->getAttribute("{$attribute}_{$primary}");

        if (filled($value)) {
            return $value;
        }

        return $this->getAttribute("{$attribute}_{$fallback}");
    }

    /**
     * Text direction for the language a translated value actually came from.
     */
    public function translatedDirection(string $attribute): string
    {
        $primary = App::getLocale() === 'en' ? 'en' : 'ar';

        if (filled($this->getAttribute("{$attribute}_{$primary}"))) {
            return $primary === 'en' ? 'ltr' : 'rtl';
        }

        return $primary === 'en' ? 'rtl' : 'ltr';
    }
}
