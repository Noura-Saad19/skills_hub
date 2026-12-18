<?php

namespace App\Support;

/**
 * What the bell shows, and what it asks for while it waits.
 *
 * One reader's newest notices, the number they have not opened, and the same list
 * the page was drawn with — rendered here rather than in the browser, so the
 * words, the language and the times are the ones the server already knows how to
 * write. The endpoint that serves this is the only thing that decides what a
 * reader may see: it reads the reader's own relation and nothing else.
 */
class NotificationFeed
{
    /**
     * How many notices the panel holds. The page lists the rest.
     */
    public const PANEL_SIZE = 6;

    /**
     * The words of one notice in the language the page is being drawn in.
     *
     * @param  mixed  $value
     */
    public static function text($value): string
    {
        if (is_array($value)) {
            $locale = app()->getLocale();

            return (string) ($value[$locale] ?? $value['en'] ?? reset($value));
        }

        return (string) $value;
    }

    /**
     * Where a notice is opened from, in the area the reader is in.
     *
     * One partial draws the panel for both areas, so it reads the area from the
     * request it is answering: the dashboard's notices open under the dashboard,
     * the public site's under the public site, and neither can link into the
     * other's pages.
     */
    public static function openUrl($notification): string
    {
        $area = str_starts_with(request()->path(), 'dashboard') ? 'dashboard/notifications' : 'notifications';

        return url($area.'/open/'.$notification->id);
    }

    /**
     * @return array{unread: int, html: string, empty: bool}
     */
    public static function for($reader): array
    {
        if ($reader === null) {
            return ['unread' => 0, 'html' => '', 'empty' => true];
        }

        $recent = $reader->notifications()->latest()->limit(self::PANEL_SIZE)->get();

        return [
            'unread' => $reader->unreadNotifications()->count(),
            'html' => view('partials.notification-panel-items', ['recent' => $recent])->render(),
            'empty' => $recent->isEmpty(),
        ];
    }
}
