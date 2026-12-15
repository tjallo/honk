<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Requests;

use App\Modules\Vehicles\Models\Vehicle;
use App\Support\Format;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class VehicleSaleRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|string>>
     */
    public function rules(): array
    {
        $vehicle = $this->route('vehicle');
        $boughtOn = $vehicle instanceof Vehicle ? $vehicle->purchase_date?->toDateString() : null;

        return [
            'sold_date' => ['required', 'date_format:Y-m-d', ...($boughtOn === null ? [] : ["after_or_equal:{$boughtOn}"])],
            'sale_price' => ['nullable', 'string', 'regex:'.Format::AMOUNT_PATTERN],
            'odometer_km' => ['required', 'integer', 'between:0,9999999'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'sale_price.regex' => __('Enter an amount like 3.750,00.'),
        ];
    }

    /**
     * @return array{sold_date: string, sale_price_cents: int|null, odometer_km: int}
     */
    public function sale(): array
    {
        $price = $this->string('sale_price')->toString();

        return [
            'sold_date' => $this->string('sold_date')->toString(),
            'sale_price_cents' => $price === '' ? null : Format::toCents($price),
            'odometer_km' => $this->integer('odometer_km'),
        ];
    }
}
