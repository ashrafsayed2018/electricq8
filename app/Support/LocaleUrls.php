<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Route;

/**
 * Builds the URL of the current public page in each available locale, for
 * hreflang alternates. Arabic routes are unprefixed (`services.show`), English
 * routes live under `en.` (`en.services.show`), and route-bound models carry
 * per-locale slugs, so each bound model's slug is swapped for the target
 * locale's slug. A locale is omitted when the route or a slug doesn't exist.
 */
class LocaleUrls
{
    /** @return array<string, string> locale => absolute URL */
    public static function alternates(): array
    {
        $route = request()->route();
        $name  = $route?->getName();

        if (! $name) {
            return [];
        }

        $baseName = preg_replace('/^en\./', '', $name);
        $urls     = [];

        foreach (config('app.available_locales', ['ar', 'en']) as $locale) {
            $targetName = $locale === 'en' ? "en.{$baseName}" : $baseName;

            if (! Route::has($targetName)) {
                continue;
            }

            $params = [];
            foreach ($route->parameters() as $key => $value) {
                if ($value instanceof Model && method_exists($value, 'getTranslation')
                    && in_array('slug', $value->translatable ?? [], true)) {
                    $value = $value->getTranslation('slug', $locale, false);
                    if (! $value) {
                        continue 2; // no translation of this page in $locale
                    }
                } elseif ($value instanceof Model) {
                    $value = $value->getRouteKey();
                }
                $params[$key] = $value;
            }

            $urls[$locale] = route($targetName, $params);
        }

        return $urls;
    }
}
