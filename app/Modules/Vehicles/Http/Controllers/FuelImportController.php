<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Vehicles\Actions\ImportFuelEntries;
use App\Modules\Vehicles\Data\FuelImportErrorData;
use App\Modules\Vehicles\Data\FuelImportPageData;
use App\Modules\Vehicles\Data\FuelImportPreviewData;
use App\Modules\Vehicles\Data\FuelImportRowData;
use App\Modules\Vehicles\FuelCsv;
use App\Modules\Vehicles\Http\Requests\FuelImportRequest;
use App\Modules\Vehicles\Models\FuelEntry;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class FuelImportController extends Controller
{
    private const int MAX_ROWS = 2000;

    public function create(Vehicle $vehicle, #[CurrentUser] User $user): Response
    {
        abort_unless($vehicle->user_id === $user->id, 404);

        return Inertia::render('vehicles/import', new FuelImportPageData($vehicle->id, $vehicle->name, null));
    }

    /** Shows what the file would add; only writes once that is confirmed. */
    public function store(FuelImportRequest $request, Vehicle $vehicle, ImportFuelEntries $import): Response|RedirectResponse
    {
        ['headers' => $headers, 'rows' => $rows] = FuelCsv::read($request->contents());

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => __('No rows found in this file.')]);
        }

        if (count($rows) > self::MAX_ROWS) {
            throw ValidationException::withMessages(['file' => __('A file can hold at most :count rows.', ['count' => self::MAX_ROWS])]);
        }

        $mapping = $request->mapping() ?? FuelCsv::guess($headers);
        $dateFormat = $request->filled('date_format')
            ? $request->string('date_format')->toString()
            : FuelCsv::guessDateFormat($rows, $mapping['date']);

        $seen = [];

        foreach (FuelEntry::query()->where('vehicle_id', $vehicle->id)->whereNotNull('odometer_km')->get() as $existing) {
            $seen[$existing->date->toDateString().'|'.$existing->odometer_km] = true;
        }

        $entries = [];
        $errors = [];
        $duplicates = 0;

        foreach ($rows as $row) {
            $entry = FuelCsv::entry($row['cells'], $mapping, $dateFormat);

            if (is_string($entry)) {
                $errors[] = new FuelImportErrorData($row['line'], $entry);

                continue;
            }

            $key = $entry['date'].'|'.$entry['odometer_km'];

            if (isset($seen[$key])) {
                $duplicates++;

                continue;
            }

            $seen[$key] = true;
            $entries[] = $entry;
        }

        // Oldest first, so that the history builds up the way it happened.
        usort($entries, fn (array $a, array $b): int => [$a['date'], $a['odometer_km']] <=> [$b['date'], $b['odometer_km']]);

        if (! $request->boolean('confirm')) {
            return Inertia::render('vehicles/import', new FuelImportPageData($vehicle->id, $vehicle->name, new FuelImportPreviewData(
                headers: $headers,
                mapping: $mapping,
                date_format: $dateFormat,
                ready: count($entries),
                duplicates: $duplicates,
                invalid: count($errors),
                sample: array_map(fn (array $entry): FuelImportRowData => new FuelImportRowData($entry['date'], $entry['odometer_km'], $entry['litres'], $entry['amount_cents'], $entry['is_full'], $entry['station']), array_slice($entries, 0, 5)),
                errors: array_slice($errors, 0, 10),
            )));
        }

        if ($entries === []) {
            throw ValidationException::withMessages(['file' => __('There is nothing to import from this file.')]);
        }

        $import->handle($vehicle, $entries);

        Inertia::flash('toast', ['type' => 'success', 'message' => trans_choice(':count fill-up imported.|:count fill-ups imported.', count($entries))]);

        return to_route('vehicles.show', $vehicle);
    }
}
