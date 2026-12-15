<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Http\Requests;

use App\Support\Format;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class ExpenseRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|\Stringable|string>>
     */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('user_id', $this->user()?->id)],
            'vehicle_id' => ['required', 'integer', Rule::exists('vehicles', 'id')->where('user_id', $this->user()?->id)],
            'date' => ['required', 'date_format:Y-m-d'],
            'amount' => ['required', 'string', 'regex:'.Format::AMOUNT_PATTERN],
            'description' => ['nullable', 'string', 'max:255'],
            'covers_from' => ['nullable', 'date_format:Y-m-d', 'required_with:covers_to'],
            'covers_to' => ['nullable', 'date_format:Y-m-d', 'required_with:covers_from', 'after_or_equal:covers_from'],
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
     * @return array{category_id: int, vehicle_id: int, date: string, amount_cents: int, description: string|null, covers_from: string|null, covers_to: string|null}
     */
    public function expenseAttributes(): array
    {
        $description = $this->string('description')->toString();

        return [
            'category_id' => $this->integer('category_id'),
            'vehicle_id' => $this->integer('vehicle_id'),
            'date' => $this->string('date')->toString(),
            'amount_cents' => Format::toCents($this->string('amount')->toString()),
            'description' => $description === '' ? null : $description,
            'covers_from' => $this->filled('covers_from') ? $this->string('covers_from')->toString() : null,
            'covers_to' => $this->filled('covers_to') ? $this->string('covers_to')->toString() : null,
        ];
    }
}
