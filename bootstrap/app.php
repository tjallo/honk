<?php

declare(strict_types=1);

use App\Http\Middleware\EnsureNotSuspended;
use App\Http\Middleware\GuardAuthForms;
use App\Http\Middleware\GuardRegistration;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\SetLocale;
use App\Http\Middleware\TrackActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        // Only reachable through Caddy on the host: the container port is bound to loopback.
        $middleware->trustProxies(at: '*');
        // The health check must keep answering while a deploy has the app in maintenance mode.
        $middleware->preventRequestsDuringMaintenance(except: ['up', 'health']);

        // Early, so that an expired page or a missing record is reported in the right language too.
        $middleware->web(prepend: [SetLocale::class, GuardRegistration::class]);
        $middleware->appendToPriorityList(after: StartSession::class, append: SetLocale::class);

        $middleware->web(append: [
            GuardAuthForms::class,
            SecurityHeaders::class,
            'throttle:web',
            EnsureNotSuspended::class,
            TrackActivity::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
