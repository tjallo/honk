<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use App\Modules\Ledger\Data\CategoryData;
use App\Modules\Ledger\Data\ExpenseData;
use App\Modules\Ledger\Data\RecurringExpenseData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class VehicleShowData extends Data
{
    /**
     * @param  list<FuelEntryData>  $fuel_entries
     * @param  list<MaintenanceRecordData>  $maintenance_records
     * @param  list<RecurringExpenseData>  $recurring_expenses
     * @param  list<OdometerReadingData>  $readings
     * @param  list<ExpenseData>  $expenses
     * @param  list<CategoryData>  $categories
     * @param  list<FuelGradeData>  $fuel_grades
     * @param  list<string>  $stations
     * @param  list<ServiceIntervalData>  $service_intervals
     */
    public function __construct(
        public readonly VehicleData $vehicle,
        public readonly array $fuel_entries,
        public readonly ?ConsumptionData $average_consumption,
        public readonly array $maintenance_records,
        public readonly array $recurring_expenses,
        public readonly array $readings,
        public readonly array $expenses,
        public readonly array $categories,
        public readonly VehicleStatsData $stats,
        /** @var list<AttachmentData> */
        public readonly array $attachments,
        public readonly array $fuel_grades,
        public readonly array $stations,
        public readonly array $service_intervals,
    ) {}
}
