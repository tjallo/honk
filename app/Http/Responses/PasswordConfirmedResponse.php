<?php

declare(strict_types=1);

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\PasswordConfirmedResponse as PasswordConfirmedResponseContract;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\Response;

/**
 * The confirm form is an in-app request. When the page that asked for the password is the data
 * download, the redirect would hand the file to that request, so the browser is sent there instead.
 */
final class PasswordConfirmedResponse implements PasswordConfirmedResponseContract
{
    /**
     * @param  Request  $request
     */
    public function toResponse($request): Response
    {
        if ($request->wantsJson()) {
            return new JsonResponse('', 201);
        }

        $redirect = redirect()->intended(Fortify::redirects('password-confirmation'));

        return $request->header('X-Inertia') !== null && parse_url($redirect->getTargetUrl(), PHP_URL_PATH) === route('export.download', absolute: false)
            ? Inertia::location($redirect->getTargetUrl())
            : $redirect;
    }
}
