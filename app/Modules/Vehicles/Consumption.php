<?php

declare(strict_types=1);

namespace App\Modules\Vehicles;

/**
 * Fuel used over a driven distance. Both are always positive.
 */
final readonly class Consumption
{
    public function __construct(
        public float $litres,
        public int $distanceKm,
    ) {}

    public function litresPer100Km(): float
    {
        return $this->litres / $this->distanceKm * 100;
    }

    public function kmPerLitre(): float
    {
        return $this->distanceKm / $this->litres;
    }
}
