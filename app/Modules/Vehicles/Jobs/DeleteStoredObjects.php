<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Jobs;

use App\Modules\Vehicles\Models\Attachment;
use Aws\S3\Exception\S3Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;

final class DeleteStoredObjects implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /**
     * @param  list<array{key: string, thumbnail_key: string|null, upload_id: string|null}>  $objects
     */
    public function __construct(public readonly array $objects) {}

    public function handle(): void
    {
        $disk = Storage::disk('s3');

        foreach ($this->objects as $object) {
            if ($object['upload_id'] !== null) {
                try {
                    Attachment::client()->abortMultipartUpload([
                        'Bucket' => config()->string('filesystems.disks.s3.bucket'),
                        'Key' => $object['key'],
                        'UploadId' => $object['upload_id'],
                    ]);
                } catch (S3Exception $exception) {
                    if ($exception->getAwsErrorCode() !== 'NoSuchUpload') {
                        throw $exception;
                    }
                }
            }

            $disk->delete(array_values(array_filter([$object['key'], $object['thumbnail_key']])));
        }
    }
}
