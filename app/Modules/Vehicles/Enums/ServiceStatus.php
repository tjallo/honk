<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Enums;

enum ServiceStatus: string
{
    case Ok = 'ok';
    case DueSoon = 'due_soon';
    case Overdue = 'overdue';
    case Never = 'never';
}
