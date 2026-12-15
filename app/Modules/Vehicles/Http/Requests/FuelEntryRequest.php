<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Requests;

use App\Modules\Vehicles\Models\FuelEntry;
use App\Support\Format;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class FuelEntryRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|\Stringable|string>>
     */
    public function rules(): array
    {
        $required = $this->completeRequired();

        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'odometer_km' => [...$required, 'nullable', 'integer', 'between:0,9999999'],
            'litres' => [...$required, 'nullable', 'numeric', 'gt:0', 'max:9999', 'decimal:0,3'],
            'amount' => [...$required, 'nullable', 'string', 'regex:'.Format::AMOUNT_PATTERN],
            'is_full' => ['boolean'],
            'missed_previous' => ['boolean'],
            'fuel_grade_id' => ['nullable', 'integer', Rule::exists('fuel_grades', 'id')->where('user_id', $this->user()?->id)],
            'station' => ['nullable', 'string', 'max:100'],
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
        ];
    }

    /**
     * @return array{date: string, odometer_km: int|null, litres: string|null, amount_cents: int|null, is_full: bool, missed_previous: bool, fuel_grade_id: int|null, station: string|null, notes: string|null}
     */
    public function fuelEntry(): array
    {
        $litres = $this->string('litres')->toString();
        $amount = $this->string('amount')->toString();
        $station = $this->string('station')->trim()->toString();
        $notes = $this->string('notes')->toString();

        return [
            'date' => $this->string('date')->toString(),
            'odometer_km' => $this->filled('odometer_km') ? $this->integer('odometer_km') : null,
            'litres' => $litres === '' ? null : $litres,
            'amount_cents' => $amount === '' ? null : Format::toCents($amount),
            'is_full' => $this->boolean('is_full', true),
            'missed_previous' => $this->boolean('missed_previous'),
            'fuel_grade_id' => $this->filled('fuel_grade_id') ? $this->integer('fuel_grade_id') : null,
            'station' => $station === '' ? null : $station,
            'notes' => $notes === '' ? null : $notes,
        ];
    }

    protected function prepareForValidation(): void
    {
        $litres = $this->input('litres');

        // People type "12,5"; the database wants "12.5".
        if (is_string($litres)) {
            $this->merge(['litres' => str_replace(',', '.', $litres)]);
        }
    }

    /**
     * A completed fill-up cannot go back to being a draft.
     *
     * @return list<string>
     */
    private function completeRequired(): array
    {
        $entry = $this->route('fuel_entry');

        return $entry instanceof FuelEntry && ! $entry->isDraft() ? ['required'] : [];
    }
}
