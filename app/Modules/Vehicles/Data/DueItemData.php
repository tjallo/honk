<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Data;

use App\Modules\Documents\Enums\DocumentStatus;
use App\Modules\Documents\Models\Document;
use App\Modules\Vehicles\Enums\ServiceLimit;
use App\Modules\Vehicles\Enums\ServiceStatus;
use App\Modules\Vehicles\Models\Vehicle;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Spatie\LaravelData\Data;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Something that needs doing: due soon or overdue.
 */
#[TypeScript]
final class DueItemData extends Data
{
    public function __construct(
        public readonly string $kind,
        public readonly string $title,
        /** 'overdue', 'due_soon', 'expired' or 'expiring' */
        public readonly string $status,
        public readonly string $detail,
        public readonly ?int $vehicle_id,
        public readonly ?string $vehicle_name,
        public readonly string $url,
        /** Roughly the days left, to order items by. */
        public readonly int $urgency,
    ) {}

    public static function fromInterval(ServiceIntervalData $interval, Vehicle $vehicle): ?self
    {
        if ($interval->status !== ServiceStatus::DueSoon && $interval->status !== ServiceStatus::Overdue) {
            return null;
        }

        $km = $interval->remaining_km;
        $days = $interval->remaining_days;

        $overdueBy = self::overdueBy($interval);
        $detail = match (true) {
            $overdueBy !== null => __('overdue by :amount', ['amount' => $overdueBy]),
            $interval->limit === ServiceLimit::Distance && $km !== null => __(':distance km left', ['distance' => Format::number($km)]),
            $days === 0 => __('due today'),
            default => __('in :time', ['time' => self::days((int) $days)]),
        };

        return new self(
            kind: 'service',
            title: $interval->name,
            status: $interval->status->value,
            detail: $detail,
            vehicle_id: $vehicle->id,
            vehicle_name: $vehicle->name,
            url: route('vehicles.show', ['vehicle' => $vehicle->id, 'tab' => 'maintenance'], false),
            urgency: $interval->urgency(),
        );
    }

    /** "200 km" or "5 days"; null when it is not past due. */
    public static function overdueBy(ServiceIntervalData $interval): ?string
    {
        $km = $interval->remaining_km;
        $days = $interval->remaining_days;

        return match (true) {
            $interval->limit === ServiceLimit::Distance && $km !== null => $km <= 0 ? Format::number(-$km).' km' : null,
            $days !== null && $days < 0 => self::days(-$days),
            default => null,
        };
    }

    public static function fromDocument(Document $document, CarbonImmutable $today): ?self
    {
        $status = DocumentStatus::of($document->expires_on, $today, $document->reminders);

        if ($document->expires_on === null || ($status !== DocumentStatus::Expired && $status !== DocumentStatus::Expiring)) {
            return null;
        }

        $days = (int) $today->diffInDays($document->expires_on, false);

        return new self(
            kind: 'document',
            title: $document->title,
            status: $status->value,
            detail: match (true) {
                $days < 0 => __('expired :time ago', ['time' => self::days(-$days)]),
                $days === 0 => __('expires today'),
                default => __('expires in :time', ['time' => self::days($days)]),
            },
            vehicle_id: $document->vehicle_id,
            vehicle_name: $document->vehicle?->name,
            url: route('documents.index', absolute: false),
            urgency: $days,
        );
    }

    /**
     * @return list<self>
     */
    public static function forVehicle(Vehicle $vehicle, CarbonImmutable $today): array
    {
        $intervals = array_map(
            fn (ServiceIntervalData $interval): ?self => self::fromInterval($interval, $vehicle),
            ServiceIntervalData::listFor($vehicle, $today),
        );
        $documents = $vehicle->documents()->with(['vehicle', 'reminders'])->get()
            ->map(fn (Document $document): ?self => self::fromDocument($document, $today))
            ->all();

        return self::sorted(array_values(array_filter([...$intervals, ...$documents])));
    }

    /**
     * Overdue first, then the most urgent.
     *
     * @param  list<self>  $items
     * @return list<self>
     */
    public static function sorted(array $items): array
    {
        $rank = fn (self $item): int => in_array($item->status, ['overdue', 'expired'], true) ? 0 : 1;

        usort($items, fn (self $a, self $b): int => [$rank($a), $a->urgency, $a->title] <=> [$rank($b), $b->urgency, $b->title]);

        return $items;
    }

    private static function days(int $days): string
    {
        return trans_choice(':count day|:count days', $days);
    }
}
