<?php

namespace App\Actions\Fortify;

use App\Models\User;
use Illuminate\Support\Facades\Validator;

/**
 * Confirm the current user's password. Attempts are throttled by Fortify's
 * "confirm-password" limiter (see FortifyServiceProvider).
 */
class ConfirmPassword
{
    use PasswordValidationRules;

    public function __invoke(User $user, ?string $password): bool
    {
        Validator::make(['password' => $password], [
            'password' => $this->currentPasswordRules(),
        ])->validate();

        return true;
    }
}
