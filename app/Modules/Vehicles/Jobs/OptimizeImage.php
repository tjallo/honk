<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Jobs;

use App\Modules\Vehicles\Enums\AttachmentKind;
use App\Modules\Vehicles\Enums\AttachmentStatus;
use App\Modules\Vehicles\Models\Attachment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Imagick;
use ImagickException;

/**
 * Downscales and re-encodes an uploaded photo and strips its metadata, location included.
 * Only replaces the stored file when the result is smaller. The thumbnail is made from the result.
 */
final class OptimizeImage implements ShouldQueue
{
    use Queueable;

    public const array TYPES = ['image/jpeg', 'image/png', 'image/webp'];

    private const int LONGEST_EDGE = 2560;

    private const int MAX_PIXELS = 100_000_000;

    public int $tries = 2;

    public int $timeout = 120;

    public function __construct(public readonly int $attachmentId)
    {
        $this->onQueue(config()->string('honk.queues.uploads'));
    }

    public function handle(): void
    {
        $attachment = Attachment::query()->find($this->attachmentId);

        if ($attachment === null || $attachment->status !== AttachmentStatus::Ready || $attachment->kind !== AttachmentKind::Image || ! in_array($attachment->mime_type, self::TYPES, true)) {
            return;
        }

        try {
            $this->optimize($attachment);
        } catch (ImagickException) {
            // A file that cannot be read stays as it is; the thumbnail job reports it.
        } finally {
            GenerateThumbnail::dispatch($attachment->id);
        }
    }

    private function optimize(Attachment $attachment): void
    {
        $disk = Storage::disk('s3');
        $original = $disk->get($attachment->object_key);

        if ($original === null) {
            return;
        }

        $image = new Imagick;
        // A small file can describe an enormous picture.
        $image->setResourceLimit(Imagick::RESOURCETYPE_MEMORY, 256 * 1024 * 1024);
        $image->setResourceLimit(Imagick::RESOURCETYPE_DISK, 1024 * 1024 * 1024);
        $image->pingImageBlob($original);

        if ($image->getImageWidth() * $image->getImageHeight() > self::MAX_PIXELS) {
            return;
        }

        // The ping loaded an image of its own; without this the frame check below always sees two.
        $image->clear();
        $image->readImageBlob($original);

        if ($image->getNumberImages() > 1) {
            return;
        }

        // Before the metadata goes: the rotation lives in it.
        $image->autoOrient();

        if (max($image->getImageWidth(), $image->getImageHeight()) > self::LONGEST_EDGE) {
            $image->thumbnailImage(self::LONGEST_EDGE, self::LONGEST_EDGE, true);
        }

        $image->stripImage();

        match ($attachment->mime_type) {
            'image/jpeg' => $this->jpeg($image),
            'image/webp' => $this->webp($image),
            default => $this->png($image),
        };

        $result = $image->getImageBlob();

        if (strlen($result) >= strlen($original)) {
            return;
        }

        $disk->put($attachment->object_key, $result);
        $attachment->update(['size_bytes' => strlen($result)]);
    }

    private function jpeg(Imagick $image): void
    {
        $image->setImageFormat('jpeg');
        $image->setImageCompressionQuality(85);
        $image->setInterlaceScheme(Imagick::INTERLACE_PLANE);
    }

    private function webp(Imagick $image): void
    {
        $image->setImageFormat('webp');
        $image->setImageCompressionQuality(85);
    }

    private function png(Imagick $image): void
    {
        $image->setImageFormat('png');
        $image->setImageCompressionQuality(95);
    }
}
