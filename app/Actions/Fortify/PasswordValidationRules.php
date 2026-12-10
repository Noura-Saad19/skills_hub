<?php

namespace App\Actions\Fortify;

use App\Support\PasswordRules;

trait PasswordValidationRules
{
    /**
     * Get the validation rules used to validate passwords.
     *
     * @return array
     */
    protected function passwordRules()
    {
        return PasswordRules::rules();
    }
}
