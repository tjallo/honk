<?php

declare(strict_types=1);

namespace App\Support;

use InvalidArgumentException;

/**
 * Dutch number formatting. Money is handled as whole cents, never as a float.
 */
final class Format
{
    /** Accepts "12", "12,5", "12.50" and "1.234,56"; rejects the ambiguous "1.234". */
    public const string AMOUNT_PATTERN = '/^(\d{1,3}(\.\d{3}){1,2},\d{1,2}|\d{1,7}([.,]\d{1,2})?)$/D';

    private const array SYMBOLS = ['EUR' => '€', 'USD' => '$', 'GBP' => '£'];

    public static function money(int $cents, string $currency = 'EUR'): string
    {
        $absolute = abs($cents);

        return sprintf(
            "%s\u{00A0}%s%s,%02d",
            self::SYMBOLS[$currency] ?? $currency,
            $cents < 0 ? '-' : '',
            self::number(intdiv($absolute, 100)),
            $absolute % 100,
        );
    }

    public static function number(int|float $value, int $decimals = 0): string
    {
        return number_format($value, $decimals, ',', '.');
    }

    public static function toCents(string $amount): int
    {
        if (preg_match(self::AMOUNT_PATTERN, $amount) !== 1) {
            throw new InvalidArgumentException("Not a valid amount: {$amount}");
        }

        $normalised = str_contains($amount, ',') ? str_replace(['.', ','], ['', '.'], $amount) : $amount;
        [$euros, $decimals] = array_pad(explode('.', $normalised, 2), 2, '');

        return (int) $euros * 100 + (int) str_pad($decimals, 2, '0');
    }
}
