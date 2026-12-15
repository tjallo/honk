<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use App\Modules\Vehicles\Enums\ServiceLimit;
use App\Modules\Vehicles\Enums\ServiceStatus;
use App\Modules\Vehicles\Models\MaintenanceRecord;
use App\Modules\Vehicles\Models\OdometerReading;
use App\Modules\Vehicles\Models\ServiceInterval;
use App\Modules\Vehicles\Models\Vehicle;
use App\Modules\Vehicles\RidingRate;
use App\Modules\Vehicles\ServiceDue;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ServiceIntervalData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?int $every_km,
        public readonly ?int $every_months,
        public readonly ?string $notes,
        public readonly ?string $last_done_date,
        public readonly ?int $last_done_km,
        public readonly bool $last_done_by_previous_owner,
        public readonly ServiceStatus $status,
        public readonly ?int $next_due_km,
        public readonly ?string $next_due_date,
        public readonly ?int $remaining_km,
        public readonly ?int $remaining_days,
        public readonly ?string $estimate_from,
        public readonly ?string $estimate_to,
        public readonly ?ServiceLimit $limit,
        public readonly ?int $days_until_due,
    ) {}

    /**
     * @param  list<float>  $rates
     */
    public static function fromModel(ServiceInterval $interval, int $currentKm, CarbonImmutable $today, ?float $kmPerDay, array $rates): self
    {
        // Furthest along the odometer; among equals the newest date, then the newest record.
        $last = $interval->maintenanceRecords
            ->sort(fn (MaintenanceRecord $a, MaintenanceRecord $b): int => [$b->odometer_km, $b->date?->toDateString() ?? '', $b->id]
                <=> [$a->odometer_km, $a->date?->toDateString() ?? '', $a->id])
            ->first();

        $due = ServiceDue::compute(
            $interval->every_km,
            $interval->every_months,
            $last === null ? null : ['date' => $last->date?->toDateString(), 'odometer_km' => $last->odometer_km],
            $currentKm,
            $today,
            $kmPerDay,
            $rates,
        );

        return new self(
            id: $interval->id,
            name: $interval->name,
            every_km: $interval->every_km,
            every_months: $interval->every_months,
            notes: $interval->notes,
            last_done_date: $last?->date?->toDateString(),
            last_done_km: $last?->odometer_km,
            last_done_by_previous_owner: $last !== null && $last->by_previous_owner,
            status: $due->status,
            next_due_km: $due->nextDueKm,
            next_due_date: $due->nextDueDate,
            remaining_km: $due->remainingKm,
            remaining_days: $due->remainingDays,
            estimate_from: $due->estimateFrom,
            estimate_to: $due->estimateTo,
            limit: $due->limit,
            days_until_due: $due->daysUntilDue,
        );
    }

    /** Overdue, due soon, fine, and then what has never been logged. */
    private function rank(): int
    {
        return match ($this->status) {
            ServiceStatus::Overdue => 0,
            ServiceStatus::DueSoon => 1,
            ServiceStatus::Ok => 2,
            ServiceStatus::Never => 3,
        };
    }

    /** Roughly the days left; without an estimate 30 km counts as a day. */
    public function urgency(): int
    {
        return $this->days_until_due ?? ($this->remaining_km === null ? PHP_INT_MAX : intdiv($this->remaining_km, 30));
    }

    /**
     * @return list<self> most urgent first
     */
    public static function listFor(Vehicle $vehicle, CarbonImmutable $today): array
    {
        $points = array_values($vehicle->odometerReadings()->get()->map(fn (OdometerReading $reading): array => [
            'date' => $reading->date->toDateString(),
            'odometer_km' => $reading->odometer_km,
        ])->all());

        if ($vehicle->purchase_date !== null) {
            $points[] = ['date' => $vehicle->purchase_date->toDateString(), 'odometer_km' => $vehicle->starting_odometer_km];
        }

        $kmPerDay = RidingRate::perDay($points, $today);
        $rates = RidingRate::rates($points, $today);
        $currentKm = $vehicle->currentOdometerKm();

        $intervals = array_values($vehicle->serviceIntervals()->with('maintenanceRecords')->get()
            ->map(fn (ServiceInterval $interval): self => self::fromModel($interval, $currentKm, $today, $kmPerDay, $rates))
            ->all());

        usort($intervals, fn (self $a, self $b): int => [$a->rank(), $a->urgency(), $a->name] <=> [$b->rank(), $b->urgency(), $b->name]);

        return $intervals;
    }
}
