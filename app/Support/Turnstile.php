<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Cloudflare Turnstile. It is on only when both keys are configured.
 */
final class Turnstile
{
    public static function siteKey(): ?string
    {
        $site = config('honk.turnstile.site_key');
        $secret = config('honk.turnstile.secret');

        return is_string($site) && $site !== '' && is_string($secret) && $secret !== '' ? $site : null;
    }

    /** True when it is off, or when the visitor passed. Fails closed when Cloudflare cannot be reached. */
    public static function passes(Request $request): bool
    {
        if (self::siteKey() === null) {
            return true;
        }

        try {
            return Http::asForm()->timeout(5)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                'secret' => config('honk.turnstile.secret'),
                'response' => $request->string('cf-turnstile-response')->toString(),
                'remoteip' => $request->ip(),
            ])->json('success') === true;
        } catch (Throwable) {
            return false;
        }
    }
}
