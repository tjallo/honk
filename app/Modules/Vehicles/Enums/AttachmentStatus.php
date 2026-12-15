<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Enums;

enum AttachmentStatus: string
{
    case Pending = 'pending';
    case Ready = 'ready';
    case Failed = 'failed';
}
