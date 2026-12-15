<?php

declare(strict_types=1);

namespace App\Modules\Reminders\Models;

use App\Modules\Documents\Models\Document;
use App\Modules\Ledger\Models\RecurringExpense;
use App\Modules\Reminders\Enums\ReminderUnit;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;

/**
 * @property int $id
 * @property string $remindable_type
 * @property int $remindable_id
 * @property int $amount
 * @property ReminderUnit $unit
 * @property CarbonImmutable|null $notified_for
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable(['amount', 'unit', 'notified_for'])]
final class Reminder extends Model
{
    /**
     * Rows that stay the same are left alone, so they don't fire again.
     *
     * @param  list<array{amount: int, unit: string}>  $rows
     */
    public static function sync(Document|RecurringExpense $remindable, array $rows): void
    {
        $wanted = [];

        foreach ($rows as $row) {
            $wanted[$row['amount'].' '.$row['unit']] = $row;
        }

        foreach ($remindable->reminders()->get() as $reminder) {
            $key = $reminder->amount.' '.$reminder->unit->value;

            if (isset($wanted[$key])) {
                unset($wanted[$key]);
            } else {
                $reminder->delete();
            }
        }

        foreach ($wanted as $row) {
            $remindable->reminders()->create($row);
        }
    }

    public function remindOn(CarbonImmutable $event): CarbonImmutable
    {
        return $this->unit->before($event, $this->amount);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function remindable(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'unit' => ReminderUnit::class,
            'notified_for' => 'immutable_date',
        ];
    }
}
