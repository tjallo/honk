<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Actions;

use App\Modules\Vehicles\FuelCsv;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Support\Facades\DB;

/**
 * Logs many fill-ups at once: all of them or none.
 *
 * @phpstan-import-type Entry from FuelCsv
 */
final class ImportFuelEntries
{
    public function __construct(private readonly LogFuelEntry $logFuelEntry) {}

    /**
     * @param  list<Entry>  $entries
     */
    public function handle(Vehicle $vehicle, array $entries): void
    {
        DB::transaction(function () use ($vehicle, $entries): void {
            foreach ($entries as $entry) {
                $this->logFuelEntry->handle($vehicle, $entry);
            }
        });
    }
}
