<?php

declare(strict_types=1);

/**
 * @return list<string> the literal keys passed to the given functions
 */
function translationKeys(string $directory, string $functions): array
{
    $keys = [];
    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));

    foreach ($files as $file) {
        if (! in_array($file->getExtension(), ['php', 'ts', 'svelte'], true)) {
            continue;
        }

        preg_match_all(
            '/(?<![\w$>])(?:'.$functions.')\(\s*(?:\'((?:[^\'\\\\]|\\\\.)*)\'|"((?:[^"\\\\]|\\\\.)*)")/',
            (string) file_get_contents($file->getPathname()),
            $matches,
            PREG_SET_ORDER,
        );

        foreach ($matches as $match) {
            $keys[] = stripcslashes($match[2] ?? $match[1]);
        }
    }

    return $keys;
}

test('every translatable string has a Dutch line with the same placeholders', function () {
    $root = dirname(__DIR__, 2);
    $dutch = json_decode((string) file_get_contents("{$root}/lang/nl.json"), true, flags: JSON_THROW_ON_ERROR);

    $keys = [
        ...translationKeys("{$root}/app", '__|trans_choice'),
        ...translationKeys("{$root}/resources/js", 't|tc|msg'),
    ];
    // Keys like "categories.parts" live in lang/nl/*.php.
    $keys = array_filter($keys, fn (string $key): bool => preg_match('/^[a-z_]+\.([a-z_.]+$|\{)/', $key) !== 1);

    expect(array_values(array_unique(array_diff($keys, array_keys($dutch)))))->toBe([]);

    $placeholders = function (string $line): array {
        preg_match_all('/:[a-z_]+/', $line, $matches);
        $names = array_unique($matches[0]);
        sort($names);

        return $names;
    };

    foreach ($dutch as $english => $line) {
        expect($placeholders($line))->toBe($placeholders($english), $english);
    }
});

test('every framework message has a Dutch line', function () {
    $root = dirname(__DIR__, 2);
    // Dot keys without PHP's nesting, so a missing variant of a rule shows up too.
    $keys = function (array $lines, string $prefix = '') use (&$keys): array {
        $found = [];

        foreach ($lines as $key => $line) {
            $found = [...$found, ...(is_array($line) ? $keys($line, "{$prefix}{$key}.") : ["{$prefix}{$key}"])];
        }

        return $found;
    };

    foreach (['auth', 'pagination', 'passwords', 'validation'] as $file) {
        $english = $keys(require "{$root}/vendor/laravel/framework/src/Illuminate/Translation/lang/en/{$file}.php");
        $dutch = $keys(require "{$root}/lang/nl/{$file}.php");
        $missing = array_filter(array_diff($english, $dutch), fn (string $key): bool => preg_match('/^(custom|attributes)\./', $key) !== 1);

        expect(array_values($missing))->toBe([], $file);
    }
});
