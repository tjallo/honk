<?php

declare(strict_types=1);

namespace App\Support;

/**
 * A starting guess for a new user's currency from their browser's timezone. They can change it in the settings.
 */
final class Region
{
    private const array BY_ZONE = [
        'Europe/London' => 'GBP', 'Europe/Zurich' => 'CHF', 'Europe/Stockholm' => 'SEK', 'Europe/Oslo' => 'NOK',
        'Europe/Copenhagen' => 'DKK', 'Europe/Warsaw' => 'PLN', 'Europe/Prague' => 'CZK',
        'America/Toronto' => 'CAD', 'America/Vancouver' => 'CAD', 'America/Edmonton' => 'CAD', 'America/Winnipeg' => 'CAD', 'America/Halifax' => 'CAD',
        'Australia/Sydney' => 'AUD', 'Australia/Melbourne' => 'AUD', 'Australia/Brisbane' => 'AUD', 'Australia/Perth' => 'AUD', 'Australia/Adelaide' => 'AUD',
        'America/New_York' => 'USD', 'America/Chicago' => 'USD', 'America/Denver' => 'USD', 'America/Los_Angeles' => 'USD',
        'America/Phoenix' => 'USD', 'America/Anchorage' => 'USD', 'Pacific/Honolulu' => 'USD',
    ];

    public static function currencyFor(string $timezone): string
    {
        return self::BY_ZONE[$timezone] ?? 'EUR';
    }
}
