<?php

namespace App\Support;

/**
 * Picks the site's language from a request's Accept-Language header.
 *
 * Only used by the 404 page for a URL that matched no route: that request runs no
 * route middleware, so nothing has chosen a locale for it yet. Anything the site
 * does not translate falls back to English.
 */
class AcceptLanguage
{
    private const SUPPORTED = ['ar', 'en'];

    public static function pick(?string $header): string
    {
        $best = null;
        $bestQuality = -1.0;

        foreach (explode(',', (string) $header) as $part) {
            $bits = explode(';', trim($part));
            $tag = strtolower(trim($bits[0]));

            if ($tag === '') {
                continue;
            }

            $quality = 1.0;
            foreach (array_slice($bits, 1) as $parameter) {
                $parameter = trim($parameter);
                if (stripos($parameter, 'q=') === 0) {
                    $quality = (float) substr($parameter, 2);
                }
            }

            $language = substr($tag, 0, 2);
            if (!in_array($language, self::SUPPORTED, true)) {
                continue;
            }

            if ($quality > $bestQuality) {
                $best = $language;
                $bestQuality = $quality;
            }
        }

        return $best ?? 'en';
    }
}
