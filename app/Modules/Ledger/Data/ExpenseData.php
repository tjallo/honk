<?php

declare(strict_types=1);

namespace App\Modules\Ledger\Data;

use App\Modules\Ledger\Models\Expense;
use App\Modules\Vehicles\Data\AttachmentData;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class ExpenseData extends Data
{
    public function __construct(
        public readonly int $id,
        public readonly string $date,
        public readonly int $category_id,
        public readonly string $category_name,
        public readonly ?int $vehicle_id,
        public readonly ?string $vehicle_name,
        public readonly int $amount_cents,
        public readonly ?string $description,
        public readonly ?string $covers_from,
        public readonly ?string $covers_to,
        public readonly ?string $source,
        public readonly bool $is_auto,
        /** @var list<AttachmentData> */
        public readonly array $attachments,
    ) {}

    public static function fromModel(Expense $expense): self
    {
        return new self(
            id: $expense->id,
            date: $expense->date->toDateString(),
            category_id: $expense->category_id,
            category_name: $expense->category->displayName(),
            vehicle_id: $expense->vehicle_id,
            vehicle_name: $expense->vehicle?->name,
            amount_cents: $expense->amount_cents,
            description: $expense->description,
            covers_from: $expense->covers_from?->toDateString(),
            covers_to: $expense->covers_to?->toDateString(),
            source: $expense->source(),
            is_auto: $expense->period_date !== null,
            attachments: AttachmentData::ready($expense->attachments),
        );
    }
}
