<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Requests;

use App\Modules\Vehicles\Enums\FuelType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class FuelGradeRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|\Stringable|string>>
     */
    public function rules(): array
    {
        return [
            'name' => [
                'required', 'string', 'max:50',
                Rule::unique('fuel_grades')
                    ->where('user_id', $this->user()?->id)
                    ->ignore($this->route('fuelGrade')),
            ],
            'fuel_type' => ['nullable', Rule::enum(FuelType::class)],
        ];
    }
}
