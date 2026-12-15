<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Requests;

use App\Modules\Vehicles\Enums\FuelType;
use App\Modules\Vehicles\Enums\VehicleType;
use App\Support\Format;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class VehicleRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|\Stringable|string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'type' => ['required', Rule::enum(VehicleType::class)],
            'license_plate' => ['nullable', 'string', 'max:20'],
            'fuel_type' => ['required', Rule::enum(FuelType::class)],
            'starting_odometer_km' => ['required', 'integer', 'between:0,9999999'],
            'make' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'between:1885,'.(now()->year + 1)],
            'tank_litres' => ['nullable', 'numeric', 'gt:0', 'max:9999', 'decimal:0,2'],
            'purchase_date' => ['nullable', 'date_format:Y-m-d'],
            'purchase_price' => ['nullable', 'string', 'regex:'.Format::AMOUNT_PATTERN],
            'estimated_value' => ['nullable', 'string', 'regex:'.Format::AMOUNT_PATTERN],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'purchase_price.regex' => __('Enter an amount like 3.750,00.'),
            'estimated_value.regex' => __('Enter an amount like 3.000,00.'),
        ];
    }

    /**
     * The validated input as vehicle columns. Fields left out of the request are left alone.
     *
     * @return array<string, mixed>
     */
    public function vehicle(): array
    {
        $attributes = [];

        foreach ($this->validated() as $field => $value) {
            if ($field === 'purchase_price' || $field === 'estimated_value') {
                $attributes["{$field}_cents"] = is_string($value) ? Format::toCents($value) : null;
            } else {
                $attributes[$field] = $value;
            }
        }

        return $attributes;
    }

    protected function prepareForValidation(): void
    {
        $litres = $this->input('tank_litres');

        if (is_string($litres)) {
            $this->merge(['tank_litres' => str_replace(',', '.', $litres)]);
        }
    }
}
