<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Jobs;

use App\Modules\Vehicles\Enums\AttachmentKind;
use App\Modules\Vehicles\Enums\AttachmentStatus;
use App\Modules\Vehicles\Models\Attachment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Facades\Storage;
use Imagick;
use RuntimeException;

/**
 * Stores a small WebP next to an uploaded photo, video or PDF. The original is left alone.
 */
final class GenerateThumbnail implements ShouldQueue
{
    use Queueable;

    private const int SIZE = 480;

    public int $tries = 3;

    public int $backoff = 30;

    public function __construct(public readonly int $attachmentId)
    {
        $this->onQueue(config()->string('honk.queues.uploads'));
    }

    public function handle(): void
    {
        $attachment = Attachment::query()->find($this->attachmentId);

        if ($attachment === null || $attachment->status !== AttachmentStatus::Ready || $attachment->kind === AttachmentKind::Audio) {
            return;
        }

        $directory = sys_get_temp_dir().'/thumbnail-'.bin2hex(random_bytes(8));
        mkdir($directory, 0o700);

        try {
            $source = $attachment->kind === AttachmentKind::Video
                ? $this->videoFrame($attachment, "{$directory}/frame.png")
                : $this->download($attachment, "{$directory}/original");

            $key = 'thumbs/'.basename($attachment->object_key).'.webp';
            Storage::disk('s3')->put($key, $this->shrink($source));

            // The attachment may have been deleted while we were busy.
            if (Attachment::query()->whereKey($attachment->id)->update(['thumbnail_key' => $key]) === 0) {
                Storage::disk('s3')->delete($key);
            }
        } finally {
            array_map(unlink(...), glob("{$directory}/*") ?: []);
            rmdir($directory);
        }
    }

    /**
     * Downloads the original and returns it as an ImageMagick source. Naming the format keeps
     * ImageMagick from guessing one from the file's content.
     */
    private function download(Attachment $attachment, string $path): string
    {
        $stream = Storage::disk('s3')->readStream($attachment->object_key);

        if ($stream === null || file_put_contents($path, $stream) === false) {
            throw new RuntimeException('Could not download the original.');
        }

        $format = explode('/', $attachment->mime_type)[1];

        // Only the first page of a PDF, the first frame of an animation.
        return "{$format}:{$path}[0]";
    }

    /** Lets ffmpeg read just what it needs over HTTP instead of downloading the whole video. */
    private function videoFrame(Attachment $attachment, string $path): string
    {
        $url = Storage::disk('s3')->temporaryUrl($attachment->object_key, now()->addMinutes(5));
        // Forcing the container stops a disguised playlist from making ffmpeg fetch other things.
        $container = $attachment->mime_type === 'video/webm' ? 'matroska' : 'mov';

        // One second in, or the first frame of a shorter clip.
        foreach (['1', '0'] as $second) {
            Process::timeout(45)->run([
                'ffmpeg', '-loglevel', 'error', '-protocol_whitelist', 'http,https,tcp,tls',
                '-ss', $second, '-f', $container, '-i', $url, '-frames:v', '1', '-y', $path,
            ])->throw();

            if (is_file($path)) {
                return "png:{$path}";
            }
        }

        throw new RuntimeException('The video has no frame to show.');
    }

    private function shrink(string $source): string
    {
        $image = new Imagick;
        // A small file can describe an enormous picture.
        $image->setResourceLimit(Imagick::RESOURCETYPE_MEMORY, 256 * 1024 * 1024);
        $image->setResourceLimit(Imagick::RESOURCETYPE_DISK, 1024 * 1024 * 1024);

        if (str_starts_with($source, 'pdf:')) {
            $image->setResolution(96, 96);
        }

        $image->readImage($source);
        $image->autoOrient();
        // PDF pages are transparent where nothing is printed.
        $image->setImageBackgroundColor('white');
        $image = $image->mergeImageLayers(Imagick::LAYERMETHOD_FLATTEN);

        if (max($image->getImageWidth(), $image->getImageHeight()) > self::SIZE) {
            $image->thumbnailImage(self::SIZE, self::SIZE, true);
        }

        // Location and other metadata stay in the original only.
        $image->stripImage();
        $image->setImageFormat('webp');

        return $image->getImageBlob();
    }
}
