<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Enums;

enum ServiceLimit: string
{
    case Distance = 'distance';
    case Time = 'time';
}
