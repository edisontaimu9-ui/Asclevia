<?php

declare(strict_types=1);

namespace App\Modules\Authentication\Support;

use Illuminate\Validation\Rules\Password;

/** One password rule for registration and reset, so the policy cannot drift. */
final class PasswordPolicy
{
    public static function rule(): Password
    {
        return Password::min(10)->mixedCase()->numbers();
    }
}
