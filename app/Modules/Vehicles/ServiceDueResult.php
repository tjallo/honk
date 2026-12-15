<?php

declare(strict_types=1);

namespace App\Modules\Vehicles;

use App\Modules\Vehicles\Enums\ServiceLimit;
use App\Modules\Vehicles\Enums\ServiceStatus;

final readonly class ServiceDueResult
{
    public function __construct(
        public ServiceStatus $status,
        public ?int $nextDueKm = null,
        public ?string $nextDueDate = null,
        public ?int $remainingKm = null,
        public ?int $remainingDays = null,
        /** The range in which the distance limit is expected to be reached. */
        public ?string $estimateFrom = null,
        public ?string $estimateTo = null,
        /** The limit that is reached first. */
        public ?ServiceLimit $limit = null,
        /** Days to whichever limit comes first, as far as that can be told. */
        public ?int $daysUntilDue = null,
    ) {}
}
