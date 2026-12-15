<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

final class ExpenseFilterRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|string>>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['nullable', 'integer'],
            'vehicle_id' => ['nullable', 'integer'],
            'year' => ['nullable', 'integer', 'between:1900,2999'],
        ];
    }

    public function categoryId(): ?int
    {
        return $this->filled('category_id') ? $this->integer('category_id') : null;
    }

    public function vehicleId(): ?int
    {
        return $this->filled('vehicle_id') ? $this->integer('vehicle_id') : null;
    }

    public function year(): ?int
    {
        return $this->filled('year') ? $this->integer('year') : null;
    }
}
