<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Http;

beforeEach(fn () => config(['app.url' => 'https://honk.example']));

test('public pages describe themselves in the served html', function (string $route, string $canonical) {
    $this->get(route($route))->assertOk()
        ->assertSee('<meta name="description"', false)
        ->assertSee('<link rel="canonical" href="'.$canonical.'">', false)
        ->assertSee('og-image.png', false)
        ->assertDontSee('noindex');
})->with([
    ['welcome', 'https://honk.example'],
    ['privacy', 'https://honk.example/privacy'],
    ['terms', 'https://honk.example/terms'],
]);

test('only the public pages are rendered on the server', function () {
    config(['inertia.ssr.enabled' => true, 'inertia.ssr.ensure_bundle_exists' => false]);
    Http::fake(['*/render' => Http::response(['head' => [], 'body' => '<main>rendered on the server</main>'])]);

    $this->get(route('welcome'))->assertSee('rendered on the server');
    $this->get(route('login'))->assertDontSee('rendered on the server');

    Http::assertSentCount(1);
});

test('other pages are kept out of search results', function () {
    $this->get(route('login'))->assertSee('<meta name="robots" content="noindex">', false)->assertDontSee('rel="canonical"', false);
    $this->actingAs(User::factory()->withTwoFactor()->create())->get(route('vehicles.index'))->assertSee('noindex');
});

test('robots and the sitemap use this instance\'s address', function () {
    $this->get('/robots.txt')->assertOk()->assertSee('Sitemap: https://honk.example/sitemap.xml');
    $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml')
        ->assertSee('<loc>https://honk.example/privacy</loc>', false);

    expect(public_path('og-image.png'))->toBeFile()->and(public_path('robots.txt'))->not->toBeFile();
});
