<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

/**
 * Sessions are capped at 24 hours, so a long-lived "remember me" cookie is never issued.
 */
final class LoginRequest extends FortifyLoginRequest
{
    protected function prepareForValidation(): void
    {
        $this->offsetUnset('remember');
    }
}
