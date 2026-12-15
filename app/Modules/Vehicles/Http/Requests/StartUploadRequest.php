<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class StartUploadRequest extends FormRequest
{
    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'attachable_type' => ['required', Rule::in(['vehicle', 'fuel_entry', 'maintenance_record', 'odometer_reading', 'expense', 'recurring_expense', 'document'])],
            'attachable_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:255', 'not_regex:/[\x00-\x1F\x7F\/\\\\]/'],
            'size' => ['required', 'integer', 'min:1'],
            // Only a hint; the real type is read from the file once it is stored.
            'type' => ['nullable', 'string', 'max:100', 'regex:#^(image|video|audio)/|^application/pdf$#'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.regex' => __('Only photos, videos, audio and PDFs can be attached.'),
        ];
    }
}
