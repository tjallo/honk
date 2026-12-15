<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Support\Turnstile;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;

final class SecurityHeaders
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce();
        $response = $next($request);

        $response->headers->add([
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'DENY',
            'Referrer-Policy' => 'strict-origin-when-cross-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=()',
            // Report-only until every page has been checked; CSP_MODE=enforce turns it on.
            config()->string('honk.csp_mode') === 'enforce' ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only' => $this->policy($request, $nonce),
        ]);

        return $response;
    }

    private function policy(Request $request, string $nonce): string
    {
        $endpoint = config('filesystems.disks.s3_public.endpoint');
        $files = $this->origin(is_string($endpoint) ? $endpoint : '');
        // On every page: in-app navigation keeps the policy of the page the visit started on.
        $turnstile = Turnstile::siteKey() !== null ? ' https://challenges.cloudflare.com' : '';

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'{$turnstile}",
            "style-src 'self' 'unsafe-inline'",
            "img-src 'self' data: blob:{$files}",
            "media-src 'self' blob:{$files}",
            "font-src 'self' data:",
            "connect-src 'self'{$files}",
            $turnstile === '' ? "frame-src 'none'" : "frame-src{$turnstile}",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'none'",
        ]);
    }

    private function origin(string $url): string
    {
        $parts = parse_url($url);

        return isset($parts['scheme'], $parts['host']) ? ' '.$parts['scheme'].'://'.$parts['host'].(isset($parts['port']) ? ':'.$parts['port'] : '') : '';
    }
}
