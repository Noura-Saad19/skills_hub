<?php

namespace App\Support;

/**
 * One password policy for every place that sets a password.
 *
 * The rules used to be written out at each entry point, and they drifted: admin
 * creation and the console command asked for 12 characters while the profile
 * page and the Fortify screens accepted 8. Defining them once means a change to
 * the minimum reaches all of them; the minimum is now 8, which is the floor the
 * owner chose for the site.
 */
class PasswordRules
{
    public const MIN = 8;

    public const MAX = 72;

    /**
     * Validation rules for a password being set or changed.
     *
     * @return array<int, string>
     */
    public static function rules(): array
    {
        return ['required', 'string', 'min:'.self::MIN, 'max:'.self::MAX, 'confirmed'];
    }
}
