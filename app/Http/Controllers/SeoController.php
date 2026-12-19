<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\Response;

/** Routes rather than files in public/, because both need this instance's own address. */
final class SeoController extends Controller
{
    private const array PUBLIC_ROUTES = ['welcome', 'privacy', 'terms'];

    public function robots(): Response
    {
        return response("User-agent: *\nDisallow:\n\nSitemap: {$this->url(route('sitemap', absolute: false))}\n", 200, ['Content-Type' => 'text/plain']);
    }

    public function sitemap(): Response
    {
        $urls = implode('', array_map(
            fn (string $name): string => '<url><loc>'.e(rtrim($this->url(route($name, absolute: false)), '/')).'</loc></url>',
            self::PUBLIC_ROUTES,
        ));

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$urls.'</urlset>', 200, ['Content-Type' => 'application/xml']);
    }

    private function url(string $path): string
    {
        return rtrim(config()->string('app.url'), '/').$path;
    }
}
