<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Locale;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class SetLocale
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $supported = array_column(Locale::cases(), 'value');
        $chosen = $request->cookie('locale');

        app()->setLocale($user instanceof User
            ? $user->locale
            : (is_string($chosen) && in_array($chosen, $supported, true) ? $chosen : (string) $request->getPreferredLanguage($supported)));

        return $next($request);
    }
}
