<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class OdometerReadingRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'date' => ['required', 'date_format:Y-m-d'],
            'odometer_km' => ['required', 'integer', 'between:0,9999999'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
