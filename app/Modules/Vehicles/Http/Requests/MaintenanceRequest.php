<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Requests;

use App\Modules\Vehicles\Models\MaintenanceRecord;
use App\Modules\Vehicles\Models\ServiceInterval;
use App\Modules\Vehicles\Models\Vehicle;
use App\Support\Format;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class MaintenanceRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|\Stringable|string>>
     */
    public function rules(): array
    {
        $vehicle = $this->route('vehicle');
        $record = $this->route('maintenance_record');
        $vehicleId = match (true) {
            $vehicle instanceof Vehicle => $vehicle->id,
            $record instanceof MaintenanceRecord => $record->vehicle_id,
            default => null,
        };

        return [
            'by_previous_owner' => ['boolean'],
            'date' => [Rule::requiredIf(! $this->boolean('by_previous_owner')), 'nullable', 'date_format:Y-m-d'],
            'odometer_km' => ['required', 'integer', 'between:0,9999999'],
            'title' => ['nullable', 'string', 'max:255', 'required_without:service_interval_ids'],
            'amount' => ['nullable', 'string', 'regex:'.Format::AMOUNT_PATTERN],
            'service_interval_ids' => ['array'],
            'service_interval_ids.*' => ['integer', Rule::exists('service_intervals', 'id')->where('vehicle_id', $vehicleId)],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'amount.regex' => __('Enter an amount like 12,50.'),
            'title.required_without' => __('Say what was done, or tick an interval.'),
        ];
    }

    /**
     * @return array{date: string|null, odometer_km: int, title: string, amount_cents: int|null, by_previous_owner: bool, service_interval_ids: list<int>, notes: string|null}
     */
    public function maintenance(): array
    {
        $date = $this->string('date')->toString();
        $amount = $this->string('amount')->toString();
        $title = $this->string('title')->toString();
        $notes = $this->string('notes')->toString();
        $byPreviousOwner = $this->boolean('by_previous_owner');
        $intervalIds = array_values($this->collect('service_interval_ids')
            ->map(fn (mixed $id): int => is_numeric($id) ? (int) $id : 0)
            ->all());

        return [
            'date' => $date === '' ? null : $date,
            'odometer_km' => $this->integer('odometer_km'),
            'title' => $title !== '' ? $title : ServiceInterval::query()->whereKey($intervalIds)->orderBy('name')->pluck('name')->implode(' + '),
            'amount_cents' => $amount === '' || $byPreviousOwner ? null : Format::toCents($amount),
            'by_previous_owner' => $byPreviousOwner,
            'service_interval_ids' => $intervalIds,
            'notes' => $notes === '' ? null : $notes,
        ];
    }
}
