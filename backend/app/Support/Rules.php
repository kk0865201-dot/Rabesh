<?php

namespace App\Support;

use Illuminate\Validation\Rules\Password;

/** Validation rules shared by the API and, later, the web panel. */
class Rules
{
    /** Libyan mobile numbers: 091 to 095 followed by seven digits. */
    public const PHONE = 'regex:/^09[1-5]\d{7}$/';

    public static function password(): Password
    {
        return Password::min(8)->letters()->numbers();
    }
}
