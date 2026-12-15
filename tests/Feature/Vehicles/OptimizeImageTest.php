<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Vehicles\Jobs\GenerateThumbnail;
use App\Modules\Vehicles\Jobs\OptimizeImage;
use App\Modules\Vehicles\Models\Attachment;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    extension_loaded('imagick') || $this->markTestSkipped('Imagick is not installed.');
    $this->user = User::factory()->create();
    $this->vehicle = vehicleFor($this->user);
    Storage::fake('s3');
    Queue::fake([GenerateThumbnail::class]);
});

/** A noisy picture with a comment in its metadata, so that it neither compresses to nothing nor stays small. */
function photo(int $width, int $height, string $format = 'jpeg', int $quality = 92): string
{
    $image = new Imagick;
    $image->newPseudoImage($width, $height, 'plasma:fractal');
    $image->setImageFormat($format);
    $image->setImageCompressionQuality($quality);
    $image->setImageProperty('comment', 'secret place');

    return $image->getImageBlob();
}

function stored(User $user, int $vehicleId, string $content, string $mime = 'image/jpeg'): Attachment
{
    $key = 'attachments/'.Str::uuid();
    Storage::disk('s3')->put($key, $content);

    return Attachment::query()->create([
        'user_id' => $user->id, 'attachable_type' => 'vehicle', 'attachable_id' => $vehicleId, 'object_key' => $key,
        'original_name' => 'photo', 'mime_type' => $mime, 'kind' => 'image', 'size_bytes' => strlen($content), 'status' => 'ready',
    ]);
}

test('a large photo is downscaled, stripped of metadata and counted at its new size', function () {
    $original = photo(4000, 3000);
    $attachment = stored($this->user, $this->vehicle->id, $original);

    (new OptimizeImage($attachment->id))->handle();

    $result = new Imagick;
    $result->readImageBlob(Storage::disk('s3')->get($attachment->object_key));

    expect(max($result->getImageWidth(), $result->getImageHeight()))->toBe(2560)
        ->and($result->getImageFormat())->toBe('JPEG')
        ->and($result->getImageProperty('comment'))->toBeFalse()
        ->and($attachment->refresh()->size_bytes)->toBeLessThan(strlen($original))
        ->and($attachment->size_bytes)->toBe(strlen(Storage::disk('s3')->get($attachment->object_key)))
        ->and($this->user->storageUsedBytes())->toBe($attachment->size_bytes);
    Queue::assertPushed(GenerateThumbnail::class);
});

test('a photo that cannot get smaller is left alone', function () {
    $original = photo(64, 64, 'jpeg', 20);
    $attachment = stored($this->user, $this->vehicle->id, $original);
    Storage::disk('s3')->put($attachment->object_key, $original);

    (new OptimizeImage($attachment->id))->handle();

    expect(Storage::disk('s3')->get($attachment->object_key))->toBe($original)
        ->and($attachment->refresh()->size_bytes)->toBe(strlen($original));
});

test('other formats and unreadable files are skipped, and the thumbnail is still made', function () {
    $gif = stored($this->user, $this->vehicle->id, photo(100, 100, 'gif'), 'image/gif');
    $broken = stored($this->user, $this->vehicle->id, 'not an image');

    (new OptimizeImage($gif->id))->handle();
    (new OptimizeImage($broken->id))->handle();

    expect(Storage::disk('s3')->get($broken->object_key))->toBe('not an image');
    Queue::assertPushed(GenerateThumbnail::class, 1);
});
