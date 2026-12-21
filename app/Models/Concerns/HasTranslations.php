<?php

namespace App\Models\Concerns;

/**
 * Reads JSON columns that hold one value per locale, e.g. {"sl": "Vzglavnik", "en": "Pillow"}.
 */
trait HasTranslations
{
    /**
     * Get an attribute in the given locale, falling back to the app's fallback locale, then to any value.
     */
    public function translate(string $attribute, ?string $locale = null): ?string
    {
        /** @var array<string, string>|null $translations */
        $translations = $this->getAttribute($attribute);

        if (empty($translations)) {
            return null;
        }

        return $translations[$locale ?? app()->getLocale()]
            ?? $translations[config('app.fallback_locale')]
            ?? reset($translations);
    }
}
