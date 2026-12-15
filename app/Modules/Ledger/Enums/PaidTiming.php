<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Enums;

/** Whether a recurring charge pays for the period it starts or the one that just ended. */
enum PaidTiming: string
{
    case InAdvance = 'in_advance';
    case Afterwards = 'afterwards';
}
