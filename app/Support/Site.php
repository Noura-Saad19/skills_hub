<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;

/**
 * The site's own identity: the name it writes everywhere, the two marks it shows
 * and the colour its buttons and links use.
 *
 * One row in the settings table holds it, and every page reads that row through
 * here rather than naming "SkillsHub" or the orange again. The row is cached
 * because it is read on every page, and written only when an admin saves it.
 *
 * A missing row, a blank column or a colour that is not a colour falls back to
 * what the site shipped with, so a half-saved or restored database still draws a
 * site rather than an empty title.
 */
class Site
{
    public const DEFAULT_NAME = 'SkillsHub';

    public const DEFAULT_COLOR = '#FF6700';

    private const CACHE_KEY = 'site.identity';

    public static function settings(): ?Setting
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => Setting::first());
    }

    /**
     * Forget the cached row. Called whenever the row is written, and by the demo
     * reset, which deletes it and seeds it again.
     */
    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    public static function name(): string
    {
        $name = trim((string) (self::settings()->name ?? ''));

        return $name !== '' ? $name : self::DEFAULT_NAME;
    }

    /**
     * The primary colour, as a hex value a browser can use.
     */
    public static function color(): string
    {
        $color = trim((string) (self::settings()->primary_color ?? ''));

        return preg_match('/^#[0-9a-f]{6}$/i', $color) === 1 ? $color : self::DEFAULT_COLOR;
    }

    /**
     * The header logo, or the one this repository ships when none was uploaded.
     */
    public static function logoUrl(): string
    {
        $logo = trim((string) (self::settings()->logo ?? ''));

        return $logo !== '' ? asset('uploads/settings/'.basename($logo)) : asset('web/img/logo.png');
    }

    /**
     * The tab icon. An empty settings row still answers with a real file, which
     * is what stops the browser drawing its own grey globe.
     */
    public static function faviconUrl(): string
    {
        $favicon = trim((string) (self::settings()->favicon ?? ''));

        return $favicon !== '' ? asset('uploads/settings/'.basename($favicon)) : asset('favicon.ico');
    }

    /**
     * The colour, written as the one declaration every page needs.
     */
    public static function brandStyle(): string
    {
        return ':root{--brand:'.self::color().'}';
    }
}
