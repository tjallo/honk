<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Models;

use App\Modules\Vehicles\Enums\AttachmentKind;
use App\Modules\Vehicles\Enums\AttachmentStatus;
use App\Modules\Vehicles\Jobs\DeleteStoredObjects;
use Aws\S3\S3Client;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Filesystem\AwsS3V3Adapter;
use Illuminate\Support\Facades\Storage;
use LogicException;

/**
 * @property int $id
 * @property int $user_id
 * @property string $attachable_type
 * @property int $attachable_id
 * @property string $object_key
 * @property string|null $thumbnail_key
 * @property string $original_name
 * @property string $mime_type
 * @property AttachmentKind $kind
 * @property int $size_bytes
 * @property AttachmentStatus $status
 * @property string|null $upload_id
 * @property bool $is_primary
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 */
#[Fillable([
    'user_id', 'attachable_type', 'attachable_id', 'object_key', 'thumbnail_key', 'original_name',
    'mime_type', 'kind', 'size_bytes', 'status', 'upload_id', 'is_primary',
])]
final class Attachment extends Model
{
    public const int PART_BYTES = 32 * 1024 * 1024;

    public static function enabled(): bool
    {
        return filled(config('filesystems.disks.s3.key'));
    }

    /**
     * The S3 client behind one of the Garage disks, for the calls the filesystem does not offer.
     */
    public static function client(string $disk = 's3'): S3Client
    {
        $adapter = Storage::disk($disk);

        return $adapter instanceof AwsS3V3Adapter
            ? $adapter->getClient()
            : throw new LogicException("The {$disk} disk is not an S3 disk.");
    }

    /**
     * Removes the rows now and their objects in the queue, once the transaction has committed.
     *
     * @param  Builder<self>|MorphMany<self, covariant Model>  $query
     */
    public static function discard(Builder|MorphMany $query): void
    {
        $objects = [];

        foreach ($query->get() as $attachment) {
            $objects[] = [
                'key' => $attachment->object_key,
                'thumbnail_key' => $attachment->thumbnail_key,
                'upload_id' => $attachment->upload_id,
            ];
            $attachment->delete();
        }

        if ($objects !== []) {
            DeleteStoredObjects::dispatch($objects)->afterCommit();
        }
    }

    /**
     * Files whose record no longer exists, for instance after a cascade in the database.
     *
     * @return Builder<self>
     */
    public static function orphans(): Builder
    {
        return self::query()->where(function (Builder $query): void {
            foreach (Relation::morphMap() as $type => $model) {
                $query->orWhere(fn (Builder $q) => $q
                    ->where('attachable_type', $type)
                    ->whereNotIn('attachable_id', $model::query()->select('id')));
            }
        });
    }

    public function partCount(): int
    {
        return (int) ceil($this->size_bytes / self::PART_BYTES);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'kind' => AttachmentKind::class,
            'status' => AttachmentStatus::class,
            'size_bytes' => 'integer',
            'is_primary' => 'boolean',
        ];
    }
}
