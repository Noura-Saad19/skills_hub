<?php

namespace App\Services;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * When the demo is next reset.
 *
 * The host resets the samples from cron, so the application cannot know the cron
 * phase, and a countdown guessed from the wall clock would be wrong twice an
 * hour. What it does know is when the last reset finished: the reset command
 * writes that down, and the next one is that time plus the interval the
 * configuration names. Until a reset has been recorded the answer is null, and
 * the banner says nothing rather than a number that is not true.
 */
class DemoClock
{
    public const LAST_RESET_KEY = 'demo.last-reset-at';

    /**
     * Seconds until the next reset, or null when there is nothing to count from.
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

        $interval = max(1, (int) config('demo.reset_minutes', 10)) * 60;
        $elapsed = Carbon::parse($last)->diffInSeconds(now(), false);
        $left = $interval - (int) $elapsed;

        return $left > 0 ? $left : 0;
    }
}
