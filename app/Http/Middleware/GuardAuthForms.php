<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Turnstile;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limits per address and per email on the forms that guess passwords or send mail, and puts Turnstile
 * in front of login and password reset requests. Registration has its own guard.
 */
final class GuardAuthForms
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('POST')) {
            return $next($request);
        }

        $ip = (string) $request->ip();
        $email = mb_strtolower($request->string('email')->trim()->toString());
        $user = $request->user();

        match ($request->route()?->getName()) {
            'login.store' => $this->limit('login-ip', $ip, 20, 60),
            'password.email' => $this->limits([['reset-ip', $ip, 10, 3600], ['reset-email', $email, 3, 3600]]),
            'password.update' => $this->limit('reset-confirm-ip', $ip, 10, 3600),
            // The mail provider's quota is shared by everyone, so one account cannot use it up.
            'verification.send' => $this->limit('verify-user', $user instanceof User ? (string) $user->id : $ip, 5, 3600),
            default => null,
        };

        if (in_array($request->route()?->getName(), ['login.store', 'password.email'], true) && ! Turnstile::passes($request)) {
            throw ValidationException::withMessages(['email' => __('We could not verify that you are human. Try again.')]);
        }

        return $next($request);
    }

    /**
     * @param  list<array{string, string, int, int}>  $limits
     */
    private function limits(array $limits): void
    {
        foreach ($limits as [$name, $key, $max, $seconds]) {
            $this->limit($name, $key, $max, $seconds);
        }
    }

    private function limit(string $name, string $key, int $max, int $seconds): void
    {
        $key = "{$name}:{$key}";

        if (RateLimiter::tooManyAttempts($key, $max)) {
            abort(429);
        }

        RateLimiter::hit($key, $seconds);
    }
}
