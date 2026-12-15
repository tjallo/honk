<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Data\LegalPageData;
use Inertia\Inertia;
use Inertia\Response;

final class LegalController extends Controller
{
    public function privacy(): Response
    {
        return $this->page('privacy');
    }

    public function terms(): Response
    {
        return $this->page('terms');
    }

    private function page(string $key): Response
    {
        $operator = config()->array('honk.operator');
        $repository = rtrim(config()->string('honk.repository_url'), '/');
        $replace = [
            'repository' => $repository,
            'operator' => is_string($operator['name'] ?? null) ? $operator['name'] : '',
            'email' => is_string($operator['email'] ?? null) ? $operator['email'] : '',
            'address' => is_string($operator['address'] ?? null) ? $operator['address'] : '',
        ];

        $sections = [];
        foreach (trans("legal.{$key}.sections") as $section) {
            if (is_array($section) && is_string($section['heading'] ?? null) && is_array($section['body'] ?? null)) {
                $lines = array_filter($section['body'], fn (mixed $line): bool => $repository !== '' || ! is_string($line) || ! str_contains($line, ':repository'));
                $body = array_map(fn (mixed $line): string => is_string($line) ? str_replace(array_map(fn (string $key): string => ':'.$key, array_keys($replace)), array_values($replace), $line) : '', $lines);
                $sections[] = ['heading' => $section['heading'], 'body' => array_values(array_filter($body, fn (string $line): bool => trim($line) !== ''))];
            }
        }

        return Inertia::render('legal/show', new LegalPageData(
            title: __("legal.{$key}.title"),
            updated: __('legal.updated'),
            sections: $sections,
        ));
    }
}
