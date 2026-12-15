<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Enums;

enum FuelType: string
{
    case Petrol = 'petrol';
    case Diesel = 'diesel';
    case Lpg = 'lpg';
    case Other = 'other';
}
