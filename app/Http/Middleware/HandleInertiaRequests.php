<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Data\AuthData;
use App\Data\SharedData;
use App\Data\UserData;
use App\Models\User;
use App\Modules\Vehicles\Models\Attachment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Inertia;
use Inertia\Middleware;

final class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        $shared = new SharedData(
            name: config()->string('app.name'),
            auth: new AuthData($user instanceof User ? UserData::fromModel($user) : null),
            sidebarOpen: ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            uploadsEnabled: Attachment::enabled(),
            unreadNotifications: $user instanceof User ? $user->unreadNotifications()->count() : 0,
            locale: app()->getLocale(),
            version: config()->string('honk.version'),
            repositoryUrl: rtrim(config()->string('honk.repository_url'), '/'),
        );

        return [
            ...parent::share($request),
            ...$shared->transform(),
            // One prop per language: under a shared name the client would keep the previous language's lines.
            'translations_'.$shared->locale => Inertia::once(fn (): object => $this->translations($shared->locale)),
        ];
    }

    private function translations(string $locale): object
    {
        $path = lang_path("{$locale}.json");

        return (object) (File::exists($path) ? File::json($path) : []);
    }
}
