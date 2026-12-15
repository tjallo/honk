<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class ServiceIntervalRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'every_km' => ['nullable', 'integer', 'between:1,1000000', 'required_without:every_months'],
            'every_months' => ['nullable', 'integer', 'between:1,240', 'required_without:every_km'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'every_km.required_without' => __('Set a distance, a time, or both.'),
            'every_months.required_without' => __('Set a distance, a time, or both.'),
        ];
    }
}
