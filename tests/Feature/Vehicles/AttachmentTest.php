<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Vehicles\Enums\AttachmentStatus;
use App\Modules\Vehicles\Jobs\DeleteStoredObjects;
use App\Modules\Vehicles\Jobs\GenerateThumbnail;
use App\Modules\Vehicles\Jobs\OptimizeImage;
use App\Modules\Vehicles\Models\Attachment;
use Aws\Command;
use Aws\Result;
use GuzzleHttp\Promise\Create;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->user = User::factory()->withTwoFactor()->create();
    $this->actingAs($this->user);
    $this->vehicle = vehicleFor($this->user);
    Queue::fake([GenerateThumbnail::class, OptimizeImage::class]);
    $this->s3 = fakeS3("\xFF\xD8\xFF".str_repeat('x', 100));
});

/**
 * Answers S3 calls at the SDK level and records them. Signing URLs needs no answer.
 */
function fakeS3(string $content): object
{
    $s3 = new class($content)
    {
        /** @var list<string> */
        public array $calls = [];

        public function __construct(public string $content) {}

        public function __invoke(Command $command): mixed
        {
            $this->calls[] = $command->getName();

            return Create::promiseFor(new Result(match ($command->getName()) {
                'CreateMultipartUpload' => ['UploadId' => 'upload-1'],
                'HeadObject' => ['ContentLength' => strlen($this->content)],
                'GetObject' => ['Body' => $this->content],
                default => [],
            }));
        }
    };

    foreach (['s3', 's3_public'] as $disk) {
        config()->set("filesystems.disks.{$disk}.key", 'GKtest');
        config()->set("filesystems.disks.{$disk}.secret", 'secret');
        config()->set("filesystems.disks.{$disk}.handler", $s3);
        Storage::forgetDisk($disk);
    }
    config()->set('filesystems.disks.s3.endpoint', 'http://garage:3900');
    config()->set('filesystems.disks.s3_public.endpoint', 'https://s3.example.test');

    return $s3;
}

function uploadInput(array $overrides = []): array
{
    return ['attachable_type' => 'vehicle', 'name' => 'photo.jpg', 'size' => 103, 'type' => 'image/jpeg', ...$overrides];
}

function attachmentFor(User $user, int $vehicleId, array $overrides = []): Attachment
{
    return Attachment::query()->create([
        'user_id' => $user->id, 'attachable_type' => 'vehicle', 'attachable_id' => $vehicleId,
        'object_key' => 'attachments/'.Str::uuid(), 'original_name' => 'photo.jpg', 'mime_type' => 'image/jpeg',
        'kind' => 'image', 'size_bytes' => 103, 'status' => 'ready', ...$overrides,
    ]);
}

test('starting an upload returns a signed URL per part for the browser host', function () {
    $response = $this->postJson(route('attachments.store'), uploadInput(['attachable_id' => $this->vehicle->id, 'size' => 70 * 1024 * 1024, 'type' => 'video/mp4']))
        ->assertCreated()
        ->assertJsonCount(3, 'urls');

    expect($response->json('urls.1'))->toStartWith('https://s3.example.test/honk-private/attachments/')->toContain('X-Amz-Signature=', 'partNumber=1')
        ->not->toContain('x-amz-checksum')
        ->and(Attachment::query()->sole()->status)->toBe(AttachmentStatus::Pending);
});

test('starting an upload rejects bad input', function (array $input, string $field) {
    $this->postJson(route('attachments.store'), uploadInput(['attachable_id' => $this->vehicle->id, ...$input]))
        ->assertJsonValidationErrorFor($field);

    expect(Attachment::query()->count())->toBe(0);
})->with([
    'empty' => [['size' => 0], 'size'],
    'a program' => [['type' => 'application/x-msdownload'], 'type'],
    'a path as name' => [['name' => '../evil.jpg'], 'name'],
    'unknown record type' => [['attachable_type' => 'user'], 'attachable_type'],
]);

test('records of another user cannot be attached to', function (string $type) {
    $other = User::factory()->create();
    $vehicle = vehicleFor($other);
    $category = $other->categories()->create(['name' => 'Parts']);
    $id = match ($type) {
        'vehicle' => $vehicle->id,
        'odometer_reading' => $vehicle->odometerReadings()->create(['date' => '2026-01-01', 'odometer_km' => 1])->id,
        'expense' => $other->expenses()->create(['category_id' => $category->id, 'vehicle_id' => $vehicle->id, 'date' => '2026-01-01', 'amount_cents' => 1])->id,
    };

    $this->postJson(route('attachments.store'), uploadInput(['attachable_type' => $type, 'attachable_id' => $id]))->assertNotFound();
})->with(['vehicle', 'odometer_reading', 'expense']);

test('an expense without a vehicle accepts an upload', function () {
    $category = $this->user->categories()->create(['name' => 'Parts']);
    $expense = $this->user->expenses()->create(['category_id' => $category->id, 'date' => '2026-01-01', 'amount_cents' => 1]);

    $this->postJson(route('attachments.store'), uploadInput(['attachable_type' => 'expense', 'attachable_id' => $expense->id]))
        ->assertCreated();
});

test('uploads are off while storage is not configured', function () {
    config()->set('filesystems.disks.s3.key');

    $this->postJson(route('attachments.store'), uploadInput(['attachable_id' => $this->vehicle->id]))->assertNotFound();
});

test('fresh part URLs can be requested, within the upload only', function () {
    $attachment = attachmentFor($this->user, $this->vehicle->id, ['status' => 'pending', 'upload_id' => 'upload-1']);

    $this->postJson(route('attachments.parts', $attachment), ['numbers' => [1]])->assertOk()->assertJsonCount(1, 'urls');
    $this->postJson(route('attachments.parts', $attachment), ['numbers' => [2]])->assertJsonValidationErrorFor('numbers.0');
    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->postJson(route('attachments.parts', $attachment), ['numbers' => [1]])->assertNotFound();
});

test('completing an upload sniffs the type and marks it ready', function (string $head, string $mime, string $kind) {
    $this->s3->content = $head.str_repeat("\0", 50);
    $attachment = attachmentFor($this->user, $this->vehicle->id, ['status' => 'pending', 'upload_id' => 'upload-1']);

    $this->postJson(route('attachments.complete', $attachment), ['parts' => [['number' => 1, 'etag' => '"a"']]])->assertOk();

    expect($attachment->refresh())->status->toBe(AttachmentStatus::Ready)->mime_type->toBe($mime)
        ->and($attachment->kind->value)->toBe($kind)
        ->and($attachment->size_bytes)->toBe(strlen($this->s3->content));
    $kind === 'image' && str_starts_with($mime, 'image/jpeg')
        ? Queue::assertPushed(OptimizeImage::class)
        : Queue::assertPushed(GenerateThumbnail::class);
})->with([
    'jpeg' => ["\xFF\xD8\xFF", 'image/jpeg', 'image'],
    'pdf' => ['%PDF-1.7', 'application/pdf', 'pdf'],
    'iphone photo' => ["\0\0\0\x18ftypheic\0\0\0\0mif1heic", 'image/heic', 'image'],
    'avif' => ["\0\0\0\x1cftypmif1\0\0\0\0mif1avifmiaf", 'image/avif', 'image'],
    'iphone video' => ["\0\0\0\x14ftypqt  \0\0\0\0qt  ", 'video/quicktime', 'video'],
    'mp4' => ["\0\0\0\x18ftypisom\0\0\0\0isommp42", 'video/mp4', 'video'],
    'voice memo' => ["\0\0\0\x18ftypM4A \0\0\0\0M4A mp42", 'audio/mp4', 'audio'],
    'mp3' => ['ID3', 'audio/mpeg', 'audio'],
]);

test('completing an upload of a disallowed file deletes it', function () {
    $this->s3->content = 'MZ this is a program';
    $attachment = attachmentFor($this->user, $this->vehicle->id, ['status' => 'pending', 'upload_id' => 'upload-1']);

    $this->postJson(route('attachments.complete', $attachment), ['parts' => [['number' => 1, 'etag' => '"a"']]])
        ->assertJsonValidationErrorFor('file');

    expect($attachment->refresh()->status)->toBe(AttachmentStatus::Failed)
        ->and($this->s3->calls)->toContain('DeleteObject');
});

test('completing rejects bad input and another user', function () {
    $attachment = attachmentFor($this->user, $this->vehicle->id, ['status' => 'pending', 'upload_id' => 'upload-1']);

    $this->postJson(route('attachments.complete', $attachment), ['parts' => []])->assertJsonValidationErrorFor('parts');
    $this->actingAs(User::factory()->withTwoFactor()->create())
        ->postJson(route('attachments.complete', $attachment), ['parts' => [['number' => 1, 'etag' => '"a"']]])->assertNotFound();
});

test('opening redirects the owner to a short-lived signed URL', function () {
    $attachment = attachmentFor($this->user, $this->vehicle->id, ['original_name' => 'bon é.jpg']);

    $location = $this->get(route('attachments.show', $attachment))->assertRedirect()->headers->get('Location');
    expect($location)->toStartWith('https://s3.example.test/honk-private/')->toContain('X-Amz-Expires=300', 'inline');
    expect($this->get(route('attachments.show', [$attachment, 'download' => 1]))->headers->get('Location'))->toContain('response-content-disposition=attachment');

    $this->actingAs(User::factory()->withTwoFactor()->create())->get(route('attachments.show', $attachment))->assertNotFound();
});

test('unfinished uploads cannot be opened', function () {
    $attachment = attachmentFor($this->user, $this->vehicle->id, ['status' => 'pending']);

    $this->get(route('attachments.show', $attachment))->assertNotFound();
});

test('deleting aborts an unfinished upload, only for its owner', function () {
    $attachment = attachmentFor($this->user, $this->vehicle->id, ['status' => 'pending', 'upload_id' => 'upload-1']);

    $this->actingAs(User::factory()->withTwoFactor()->create())->deleteJson(route('attachments.destroy', $attachment))->assertNotFound();
    $this->actingAs($this->user)->deleteJson(route('attachments.destroy', $attachment))->assertNoContent();

    expect(Attachment::query()->count())->toBe(0)
        ->and($this->s3->calls)->toContain('AbortMultipartUpload');
});

test('deleting a record or vehicle removes its files', function () {
    $reading = $this->vehicle->odometerReadings()->create(['date' => '2026-01-01', 'odometer_km' => 10001]);
    attachmentFor($this->user, $this->vehicle->id, ['attachable_type' => 'odometer_reading', 'attachable_id' => $reading->id]);
    attachmentFor($this->user, $this->vehicle->id);

    $this->delete(route('odometer-readings.destroy', $reading));
    expect(Attachment::query()->count())->toBe(1);

    $this->delete(route('vehicles.destroy', $this->vehicle));
    expect(Attachment::query()->count())->toBe(0)
        ->and(array_count_values($this->s3->calls)['DeleteObject'])->toBe(2);
});

test('deleting a vehicle discards the files of its records and its gallery', function () {
    Queue::fake();
    $entry = $this->vehicle->fuelEntries()->create(['date' => '2026-01-01', 'odometer_km' => 10001, 'liters' => 10, 'is_full' => true]);
    attachmentFor($this->user, $this->vehicle->id, ['attachable_type' => 'fuel_entry', 'attachable_id' => $entry->id]);
    attachmentFor($this->user, $this->vehicle->id);

    $this->delete(route('vehicles.destroy', $this->vehicle));

    expect(Attachment::query()->count())->toBe(0);
    Queue::assertPushed(DeleteStoredObjects::class);
});

test('setting a cover leaves the covers of other vehicles', function () {
    $other = vehicleFor($this->user, 'Car');
    $theirs = attachmentFor($this->user, $other->id, ['thumbnail_key' => 'thumbs/c.webp', 'is_primary' => true]);
    $mine = attachmentFor($this->user, $this->vehicle->id, ['thumbnail_key' => 'thumbs/a.webp']);

    $this->put(route('attachments.primary', $mine));

    expect([$theirs->refresh()->is_primary, $mine->refresh()->is_primary])->toBe([true, true]);
});

test('the daily sweep removes files whose record is gone', function () {
    $category = $this->user->categories()->create(['name' => 'Parts']);
    $expense = $this->user->expenses()->create(['category_id' => $category->id, 'date' => '2026-01-01', 'amount_cents' => 1]);
    attachmentFor($this->user, $this->vehicle->id, ['attachable_type' => 'expense', 'attachable_id' => $expense->id]);
    $kept = attachmentFor($this->user, $this->vehicle->id);
    DB::table('expenses')->delete();

    $this->artisan('schedule:test', ['--name' => 'discard-orphaned-attachments'])->assertSuccessful();

    expect(Attachment::query()->pluck('id')->all())->toBe([$kept->id]);
});

test('stale unfinished uploads are cleaned up daily', function () {
    attachmentFor($this->user, $this->vehicle->id, ['status' => 'pending', 'upload_id' => 'upload-1']);
    attachmentFor($this->user, $this->vehicle->id);
    $this->travel(25)->hours();
    attachmentFor($this->user, $this->vehicle->id, ['status' => 'pending']);

    $this->artisan('schedule:test', ['--name' => 'discard-stale-uploads'])->assertSuccessful();

    expect(Attachment::query()->count())->toBe(2);
});

test('the vehicle page lists only finished files', function () {
    attachmentFor($this->user, $this->vehicle->id);
    attachmentFor($this->user, $this->vehicle->id, ['status' => 'pending']);

    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn (Assert $page) => $page
        ->has('attachments', 1)
        ->where('uploadsEnabled', true));
});

test('thumbnails redirect the owner to a signed URL, when there is one', function () {
    $attachment = attachmentFor($this->user, $this->vehicle->id);
    $this->get(route('attachments.thumbnail', $attachment))->assertNotFound();

    $attachment->update(['thumbnail_key' => 'thumbs/a.webp']);
    expect($this->get(route('attachments.thumbnail', $attachment))->assertRedirect()->headers->get('Location'))
        ->toStartWith('https://s3.example.test/honk-private/thumbs/a.webp');
    $this->actingAs(User::factory()->withTwoFactor()->create())->get(route('attachments.thumbnail', $attachment))->assertNotFound();
});

test('one gallery photo is the cover and marking another moves it', function () {
    $first = attachmentFor($this->user, $this->vehicle->id, ['thumbnail_key' => 'thumbs/a.webp']);
    $second = attachmentFor($this->user, $this->vehicle->id, ['thumbnail_key' => 'thumbs/b.webp']);

    $this->put(route('attachments.primary', $first));
    $this->put(route('attachments.primary', $second));

    expect([$first->refresh()->is_primary, $second->refresh()->is_primary])->toBe([false, true]);
    $this->get(route('vehicles.show', $this->vehicle))->assertInertia(fn (Assert $page) => $page->where('vehicle.cover_id', $second->id));
});

test('only your own gallery photos can be the cover', function () {
    $reading = $this->vehicle->odometerReadings()->create(['date' => '2026-01-01', 'odometer_km' => 10001]);
    $onReading = attachmentFor($this->user, $this->vehicle->id, ['attachable_type' => 'odometer_reading', 'attachable_id' => $reading->id]);
    $pdf = attachmentFor($this->user, $this->vehicle->id, ['kind' => 'pdf']);
    $photo = attachmentFor($this->user, $this->vehicle->id);

    $this->put(route('attachments.primary', $onReading))->assertStatus(422);
    $this->put(route('attachments.primary', $pdf))->assertStatus(422);
    $this->actingAs(User::factory()->withTwoFactor()->create())->put(route('attachments.primary', $photo))->assertNotFound();

    expect(Attachment::query()->where('is_primary', true)->count())->toBe(0);
});

test('audio gets no thumbnail', function () {
    $attachment = attachmentFor($this->user, $this->vehicle->id, ['kind' => 'audio', 'mime_type' => 'audio/mpeg']);

    (new GenerateThumbnail($attachment->id))->handle();

    expect($attachment->refresh()->thumbnail_key)->toBeNull()
        ->and($this->s3->calls)->toBe([]);
});

test('a file too large for its kind is refused before anything starts', function () {
    $input = uploadInput(['attachable_id' => $this->vehicle->id, 'size' => 26 * 1024 * 1024]);

    $this->postJson(route('attachments.store'), $input)->assertJsonValidationErrorFor('file');
    $this->postJson(route('attachments.store'), [...$input, 'type' => 'video/mp4'])->assertCreated();

    expect(Attachment::query()->count())->toBe(1)
        ->and($this->s3->calls)->toBe(['CreateMultipartUpload']);
});

test('uploads must fit the storage left, and pending uploads count', function () {
    $this->user->forceFill(['storage_quota_bytes' => 1000])->save();
    attachmentFor($this->user, $this->vehicle->id, ['size_bytes' => 900, 'status' => 'pending', 'upload_id' => 'upload-1']);
    attachmentFor(User::factory()->create(), vehicleFor(User::factory()->create())->id, ['size_bytes' => 5000]);

    $this->postJson(route('attachments.store'), uploadInput(['attachable_id' => $this->vehicle->id, 'size' => 200]))->assertJsonValidationErrorFor('file');
    $this->postJson(route('attachments.store'), uploadInput(['attachable_id' => $this->vehicle->id, 'size' => 100]))->assertCreated();

    expect($this->user->storageUsedBytes())->toBe(1000)->and($this->user->storageFreeBytes())->toBe(0);
});

test('completing refuses a file that turns out too large for what it is', function () {
    config()->set('honk.limits.file_bytes.image', 50);
    $this->s3->content = "\xFF\xD8\xFF".str_repeat('x', 100);
    $attachment = attachmentFor($this->user, $this->vehicle->id, ['status' => 'pending', 'upload_id' => 'upload-1', 'size_bytes' => 10]);

    $this->postJson(route('attachments.complete', $attachment), ['parts' => [['number' => 1, 'etag' => '"a"']]])
        ->assertJsonValidationErrorFor('file');

    expect($attachment->refresh()->status)->toBe(AttachmentStatus::Failed)
        ->and($this->s3->calls)->toContain('DeleteObject');
});

test('completing refuses a file that does not fit the storage left', function () {
    $this->user->forceFill(['storage_quota_bytes' => 100])->save();
    $this->s3->content = "\xFF\xD8\xFF".str_repeat('x', 200);
    $attachment = attachmentFor($this->user, $this->vehicle->id, ['status' => 'pending', 'upload_id' => 'upload-1', 'size_bytes' => 100]);

    $this->postJson(route('attachments.complete', $attachment), ['parts' => [['number' => 1, 'etag' => '"a"']]])
        ->assertJsonValidationErrorFor('file');

    expect($attachment->refresh()->status)->toBe(AttachmentStatus::Failed);
});

test('starting uploads is rate limited', function () {
    config()->set('honk.limits.uploads_per_hour', 2);
    $input = uploadInput(['attachable_id' => $this->vehicle->id]);

    $this->postJson(route('attachments.store'), $input)->assertCreated();
    $this->postJson(route('attachments.store'), $input)->assertCreated();
    $this->postJson(route('attachments.store'), $input)->assertStatus(429);
});
