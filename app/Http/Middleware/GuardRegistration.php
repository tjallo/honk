<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Keeps the registration form closed unless the operator opened it, and keeps bots out of it.
 * A bot gets an ordinary-looking redirect and nothing is created.
 */
final class GuardRegistration
{
    private const int MIN_SECONDS = 3;

    private const int MAX_SECONDS = 2 * 60 * 60;

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('register') || ! config()->boolean('honk.registration')) {
            abort_if($request->is('register'), 404);

            return $next($request);
        }

        if (! $request->isMethod('POST')) {
            return $next($request);
        }

        $this->throttle($request);

        if ($this->looksLikeABot($request)) {
            return redirect()->route('login');
        }

        $this->verifyTurnstile($request);

        return $next($request);
    }

    public static function startedAt(): string
    {
        return Crypt::encryptString((string) now()->getTimestamp());
    }

    private function throttle(Request $request): void
    {
        $ip = (string) $request->ip();

        foreach ([['register-hour:', 5, 3600], ['register-day:', 20, 86400]] as [$prefix, $max, $seconds]) {
            if (RateLimiter::tooManyAttempts($prefix.$ip, $max)) {
                abort(429);
            }

            RateLimiter::hit($prefix.$ip, $seconds);
        }
    }

    private function looksLikeABot(Request $request): bool
    {
        if ($request->filled('website')) {
            return true;
        }

        try {
            $age = now()->getTimestamp() - (int) Crypt::decryptString($request->string('started_at')->toString());
        } catch (Throwable) {
            return true;
        }

        return $age < self::MIN_SECONDS || $age > self::MAX_SECONDS;
    }

    private function verifyTurnstile(Request $request): void
    {
        $secret = config('honk.turnstile.secret');

        if (blank($secret) || blank(config('honk.turnstile.site_key'))) {
            return;
        }

        try {
            $passed = Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => $secret,
                'response' => $request->string('cf-turnstile-response')->toString(),
                'remoteip' => $request->ip(),
            ])->json('success') === true;
        } catch (Throwable) {
            $passed = false;
        }

        if (! $passed) {
            throw ValidationException::withMessages(['email' => __('We could not verify that you are human. Try again.')]);
        }
    }
}
