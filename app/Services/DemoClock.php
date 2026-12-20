<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * When the demo is next cleaned.
 *
 * The host runs the cleanup from cron, so the application cannot know the cron
 * phase, and a countdown guessed from the wall clock would be wrong twice an
 * hour. What it does know is when the last cleanup finished: the command writes
 * that down, and the next one is that time plus the interval the configuration
 * names. Until a cleanup has been recorded the answer is null, and the banner
 * says nothing rather than a number that is not true.
 *
 * The hard reset writes the same key: it leaves the demo in the state the cleanup
 * keeps it in, so the countdown is honest after either one.
 */
class DemoClock
{
    public const LAST_RESET_KEY = 'demo.last-reset-at';

    /**
     * Seconds until the next cleanup, or null when there is nothing to count from.
     */
    public static function secondsToNextReset(): ?int
    {
        if (! config('demo.enabled')) {
            return null;
        }

        $last = Cache::get(self::LAST_RESET_KEY);

        if (! $last) {
            return null;
        }

        $interval = max(1, (int) config('demo.reset_minutes', 60)) * 60;
        $elapsed = Carbon::parse($last)->diffInSeconds(now(), false);
        $left = $interval - (int) $elapsed;

        return $left > 0 ? $left : 0;
    }
}
