<?php

namespace App\Support;

/**
 * A length of time as a clock, so a short attempt does not read as nothing.
 *
 * The attempt row keeps whole minutes for the older pages, and a forty-second
 * attempt is a zero there. The result page and the profile read the seconds and
 * print them as m:ss instead.
 */
class Duration
{
    public static function clock(?int $seconds): string
    {
        $seconds = max(0, (int) $seconds);

        return intdiv($seconds, 60) . ':' . str_pad((string) ($seconds % 60), 2, '0', STR_PAD_LEFT);
    }

    /**
     * The length of an attempt in seconds.
     *
     * A row written before the seconds column existed only has minutes, so that
     * is what it is worth: the older rows are read rather than treated as empty.
     */
    public static function fromAttempt(?int $seconds, ?int $minutes): ?int
    {
        if ($seconds !== null) {
            return (int) $seconds;
        }

        return $minutes === null ? null : (int) $minutes * 60;
    }
}
