<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Http\Requests;

use App\Modules\Ledger\Enums\Interval;
use App\Modules\Ledger\Enums\PaidTiming;
use App\Modules\Ledger\Models\RecurringExpense;
use App\Modules\Reminders\Enums\ReminderUnit;
use App\Support\Format;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class RecurringExpenseRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|Closure|\Stringable|string>>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'description' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')->where('user_id', $userId)],
            'vehicle_id' => ['required', 'integer', Rule::exists('vehicles', 'id')->where('user_id', $userId)],
            'amount' => ['required', 'string', 'regex:'.Format::AMOUNT_PATTERN],
            'interval' => ['required', Rule::enum(Interval::class), $this->lockedOnceGenerated(
                fn (RecurringExpense $recurring): string => $recurring->interval->value,
            )],
            'start_date' => ['required', 'date_format:Y-m-d', $this->lockedOnceGenerated(
                fn (RecurringExpense $recurring): string => $recurring->start_date->toDateString(),
            )],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'paid' => ['required', Rule::enum(PaidTiming::class)],
            'reminders' => ['array', 'max:5', function (string $attribute, mixed $value, Closure $fail): void {
                $pairs = collect(is_array($value) ? $value : [])->map(fn (mixed $row): string => json_encode([data_get($row, 'amount'), data_get($row, 'unit')], JSON_THROW_ON_ERROR));

                if ($pairs->duplicates()->isNotEmpty()) {
                    $fail(__('Each reminder can only be set once.'));
                }
            }],
            'reminders.*.amount' => ['required', 'integer', 'between:1,365'],
            'reminders.*.unit' => ['required', Rule::enum(ReminderUnit::class)],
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
     * @return array{description: string, category_id: int, vehicle_id: int, amount_cents: int, interval: string, start_date: string, end_date: string|null, paid: string}
     */
    public function recurringExpense(): array
    {
        $endDate = $this->string('end_date')->toString();

        return [
            'description' => $this->string('description')->toString(),
            'category_id' => $this->integer('category_id'),
            'vehicle_id' => $this->integer('vehicle_id'),
            'amount_cents' => Format::toCents($this->string('amount')->toString()),
            'interval' => $this->string('interval')->toString(),
            'start_date' => $this->string('start_date')->toString(),
            'end_date' => $endDate === '' ? null : $endDate,
            'paid' => $this->string('paid')->toString(),
        ];
    }

    /**
     * Changing the start or interval would move the periods and make the catch-up
     * create a second set of past expenses.
     *
     * @param  Closure(RecurringExpense): string  $current
     */
    private function lockedOnceGenerated(Closure $current): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($current): void {
            $recurring = $this->route('recurringExpense');

            if ($recurring instanceof RecurringExpense && $value !== $current($recurring) && $recurring->expenses()->exists()) {
                $fail(__('This cannot change once expenses exist. End this one and add a new one.'));
            }
        };
    }

    /**
     * @return list<array{amount: int, unit: string}>
     */
    public function reminders(): array
    {
        /** @var array<array{amount: int|string, unit: string}> $rows */
        $rows = $this->validated('reminders', []);

        return array_values(array_map(
            fn (array $row): array => ['amount' => (int) $row['amount'], 'unit' => $row['unit']],
            $rows,
        ));
    }
}
