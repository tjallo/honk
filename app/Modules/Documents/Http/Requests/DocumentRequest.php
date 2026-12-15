<?php

declare(strict_types=1);

namespace App\Modules\Documents\Http\Requests;

use App\Modules\Reminders\Enums\ReminderUnit;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class DocumentRequest extends FormRequest
{
    /**
     * @return array<string, list<ValidationRule|\Stringable|Closure|string>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'vehicle_id' => ['required', 'integer', Rule::exists('vehicles', 'id')->where('user_id', $this->user()?->id)],
            'expires_on' => ['nullable', 'date_format:Y-m-d'],
            'notes' => ['nullable', 'string', 'max:5000'],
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
     * @return array{title: string, vehicle_id: int, expires_on: string|null, notes: string|null}
     */
    public function document(): array
    {
        $expiresOn = $this->string('expires_on')->toString();
        $notes = $this->string('notes')->toString();

        return [
            'title' => $this->string('title')->toString(),
            'vehicle_id' => $this->integer('vehicle_id'),
            'expires_on' => $expiresOn === '' ? null : $expiresOn,
            'notes' => $notes === '' ? null : $notes,
        ];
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
