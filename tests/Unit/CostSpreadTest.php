<?php

declare(strict_types=1);

use App\Modules\Ledger\CostSpread;

test('without a cover period the amount counts in its own month', function () {
    expect(CostSpread::byMonth(3800, '2026-07-28', null, null))->toBe(['2026-07' => 3800]);
});

test('a yearly payment is spread over thirteen months and adds up exactly', function () {
    $parts = CostSpread::byMonth(20048, '2026-11-02', '2026-11-02', '2027-11-01');

    expect($parts)->toHaveCount(13)
        ->and(array_key_first($parts))->toBe('2026-11')
        ->and(array_key_last($parts))->toBe('2027-11')
        ->and(array_sum($parts))->toBe(20048);
});

test('a quarter touches four months', function () {
    $parts = CostSpread::byMonth(3800, '2026-07-28', '2026-07-28', '2026-10-27');

    expect(array_keys($parts))->toBe(['2026-07', '2026-08', '2026-09', '2026-10'])
        ->and(array_sum($parts))->toBe(3800);
});

test('a single day takes everything', function () {
    expect(CostSpread::byMonth(100, '2026-01-01', '2026-03-05', '2026-03-05'))->toBe(['2026-03' => 100]);
});
