<?php

declare(strict_types=1);

namespace App\Modules\Vehicles\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Vehicles\Data\AttachmentData;
use App\Modules\Vehicles\Enums\AttachmentKind;
use App\Modules\Vehicles\Enums\AttachmentStatus;
use App\Modules\Vehicles\FileType;
use App\Modules\Vehicles\Http\Requests\CompleteUploadRequest;
use App\Modules\Vehicles\Http\Requests\StartUploadRequest;
use App\Modules\Vehicles\Jobs\GenerateThumbnail;
use App\Modules\Vehicles\Jobs\OptimizeImage;
use App\Modules\Vehicles\Models\Attachment;
use App\Modules\Vehicles\Models\FuelEntry;
use App\Modules\Vehicles\Models\MaintenanceRecord;
use App\Modules\Vehicles\Models\OdometerReading;
use App\Modules\Vehicles\Models\Vehicle;
use Aws\S3\Exception\S3Exception;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Number;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Psr\Http\Message\StreamInterface;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * The browser uploads straight to Garage; these routes only start, finish and hand out signed URLs.
 */
final class AttachmentController extends Controller
{
    private const string LINK_LIFETIME = '+5 minutes';

    public function store(StartUploadRequest $request, #[CurrentUser] User $user): JsonResponse
    {
        abort_unless(Attachment::enabled(), 404);

        $type = $request->string('attachable_type')->toString();
        $id = $request->integer('attachable_id');
        $this->ensureAttachable($type, $id, $user);

        $size = $request->integer('size');
        $kind = AttachmentKind::fromDeclaredType($request->string('type')->toString());

        if ($size > $kind->limitBytes()) {
            throw ValidationException::withMessages(['file' => __('This file is too large. The limit is :limit.', ['limit' => Number::fileSize($kind->limitBytes())])]);
        }

        if ($size > $user->storageFreeBytes()) {
            throw ValidationException::withMessages(['file' => __('Not enough storage left. You have :free free of :quota.', ['free' => Number::fileSize($user->storageFreeBytes()), 'quota' => Number::fileSize($user->storageQuotaBytes())])]);
        }

        $key = 'attachments/'.Str::uuid()->toString();

        $uploadId = Attachment::client()->createMultipartUpload(['Bucket' => $this->bucket(), 'Key' => $key])['UploadId'];

        $attachment = Attachment::query()->create([
            'user_id' => $user->id,
            'attachable_type' => $type,
            'attachable_id' => $id,
            'object_key' => $key,
            'original_name' => $request->string('name')->toString(),
            // Placeholders until the stored file has been looked at.
            'mime_type' => 'application/octet-stream',
            'kind' => AttachmentKind::Image,
            'size_bytes' => $size,
            'status' => AttachmentStatus::Pending,
            'upload_id' => $uploadId,
        ]);

        return response()->json([
            'id' => $attachment->id,
            'part_size' => Attachment::PART_BYTES,
            'urls' => $this->partUrls($attachment, range(1, $attachment->partCount())),
        ], 201);
    }

    /** Fresh URLs for parts whose URL has expired. */
    public function parts(Request $request, Attachment $attachment, #[CurrentUser] User $user): JsonResponse
    {
        $this->ensurePending($attachment, $user);

        /** @var array{numbers: list<int|string>} $input */
        $input = $request->validate([
            'numbers' => ['required', 'array', 'list', 'max:64'],
            'numbers.*' => ['integer', 'between:1,'.$attachment->partCount()],
        ]);

        return response()->json(['urls' => $this->partUrls($attachment, array_map(intval(...), $input['numbers']))]);
    }

    public function complete(CompleteUploadRequest $request, Attachment $attachment, #[CurrentUser] User $user): JsonResponse
    {
        $this->ensurePending($attachment, $user);

        $object = ['Bucket' => $this->bucket(), 'Key' => $attachment->object_key];
        $uploadId = $attachment->upload_id ?? abort(404);

        try {
            Attachment::client()->completeMultipartUpload([
                ...$object,
                'UploadId' => $uploadId,
                'MultipartUpload' => ['Parts' => $request->parts()],
            ]);
        } catch (S3Exception) {
            throw ValidationException::withMessages(['file' => __('The upload is incomplete. Try again.')]);
        }

        $disk = Storage::disk('s3');
        $size = $disk->size($attachment->object_key);
        $head = $this->firstBytes($object);
        $type = FileType::sniff($head, $request->string('type')->toString());

        // The announced size is already counted in the user's storage, so only the difference is new.
        $tooLarge = $type !== null && $size > $type->kind->limitBytes();
        $overQuota = $size > $user->storageFreeBytes() + $attachment->size_bytes;

        if ($type === null || $tooLarge || $overQuota) {
            Attachment::client()->deleteObject($object);
            $attachment->update(['status' => AttachmentStatus::Failed, 'upload_id' => null]);

            throw ValidationException::withMessages(['file' => match (true) {
                $type === null => __('Only photos, videos, audio and PDFs can be attached.'),
                $tooLarge => __('This file is too large. The limit is :limit.', ['limit' => Number::fileSize($type->kind->limitBytes())]),
                default => __('Not enough storage left. You have :free free of :quota.', ['free' => Number::fileSize($user->storageFreeBytes()), 'quota' => Number::fileSize($user->storageQuotaBytes())]),
            }]);
        }

        $attachment->update([
            'status' => AttachmentStatus::Ready,
            'upload_id' => null,
            'mime_type' => $type->mimeType,
            'kind' => $type->kind,
            'size_bytes' => $size,
        ]);

        in_array($type->mimeType, OptimizeImage::TYPES, true)
            ? OptimizeImage::dispatch($attachment->id)
            : GenerateThumbnail::dispatch($attachment->id);

        return response()->json(AttachmentData::fromModel($attachment));
    }

    public function show(Request $request, Attachment $attachment, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($attachment->user_id === $user->id && $attachment->status === AttachmentStatus::Ready, 404);

        $name = $attachment->original_name;
        $disposition = HeaderUtils::makeDisposition(
            $request->boolean('download') ? HeaderUtils::DISPOSITION_ATTACHMENT : HeaderUtils::DISPOSITION_INLINE,
            $name,
            str_replace(['%', '/', '\\'], '_', Str::ascii($name)),
        );

        $url = Storage::disk('s3_public')->temporaryUrl($attachment->object_key, now()->modify(self::LINK_LIFETIME), [
            'ResponseContentDisposition' => $disposition,
            'ResponseContentType' => $attachment->mime_type,
        ]);

        return redirect()->away($url)->withHeaders(['Cache-Control' => 'private, no-store']);
    }

    public function thumbnail(Attachment $attachment, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($attachment->user_id === $user->id && $attachment->status === AttachmentStatus::Ready, 404);
        $key = $attachment->thumbnail_key ?? abort(404);

        $url = Storage::disk('s3_public')->temporaryUrl($key, now()->modify(self::LINK_LIFETIME));

        // Shorter than the link itself, so a cached redirect never leads to an expired one.
        return redirect()->away($url)->withHeaders(['Cache-Control' => 'private, max-age=240']);
    }

    /** Makes a gallery photo the cover of its vehicle. */
    public function primary(Attachment $attachment, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($attachment->user_id === $user->id && $attachment->status === AttachmentStatus::Ready, 404);
        abort_unless($attachment->attachable_type === 'vehicle' && $attachment->kind === AttachmentKind::Image, 422, __('Only a gallery photo can be the cover.'));

        DB::transaction(function () use ($attachment): void {
            Attachment::query()
                ->where('attachable_type', 'vehicle')
                ->where('attachable_id', $attachment->attachable_id)
                ->update(['is_primary' => false]);
            $attachment->update(['is_primary' => true]);
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Cover photo set.')]);

        return back();
    }

    /** Also aborts an unfinished upload. */
    public function destroy(Attachment $attachment, #[CurrentUser] User $user): Response
    {
        abort_unless($attachment->user_id === $user->id, 404);

        Attachment::discard(Attachment::query()->whereKey($attachment->id));

        return response()->noContent();
    }

    private function ensureAttachable(string $type, int $id, User $user): void
    {
        if ($type === 'vehicle') {
            $user->vehicles()->findOrFail($id);

            return;
        }

        if ($type === 'document') {
            $user->documents()->findOrFail($id);

            return;
        }

        if ($type === 'recurring_expense') {
            $user->recurringExpenses()->findOrFail($id);

            return;
        }

        if ($type === 'expense') {
            if ($user->expenses()->findOrFail($id)->source() !== null) {
                $this->refuse(__('Attach files to the vehicle entry this expense belongs to.'));
            }

            return;
        }

        $record = match ($type) {
            'fuel_entry' => FuelEntry::query()->whereRelation('vehicle', 'user_id', $user->id)->findOrFail($id),
            'maintenance_record' => MaintenanceRecord::query()->whereRelation('vehicle', 'user_id', $user->id)->findOrFail($id),
            default => OdometerReading::query()->whereRelation('vehicle', 'user_id', $user->id)->findOrFail($id),
        };

        if ($record instanceof OdometerReading && $record->source_type !== null) {
            $this->refuse(__('Attach files to the entry this reading came from.'));
        }
    }

    /**
     * @param  array{Bucket: string, Key: string}  $object
     */
    private function firstBytes(array $object): string
    {
        $body = Attachment::client()->getObject([...$object, 'Range' => 'bytes=0-4095'])->get('Body');

        return $body instanceof StreamInterface || is_string($body) ? (string) $body : '';
    }

    private function refuse(string $message): never
    {
        throw ValidationException::withMessages(['attachable_id' => $message]);
    }

    private function ensurePending(Attachment $attachment, User $user): void
    {
        abort_unless($attachment->user_id === $user->id && $attachment->status === AttachmentStatus::Pending, 404);
    }

    /**
     * @param  list<int>  $numbers
     * @return array<int, string>
     */
    private function partUrls(Attachment $attachment, array $numbers): array
    {
        $client = Attachment::client('s3_public');
        $urls = [];

        foreach ($numbers as $number) {
            $command = $client->getCommand('UploadPart', [
                'Bucket' => $this->bucket(),
                'Key' => $attachment->object_key,
                'UploadId' => $attachment->upload_id,
                'PartNumber' => $number,
            ]);
            $urls[$number] = (string) $client->createPresignedRequest($command, self::LINK_LIFETIME)->getUri();
        }

        return $urls;
    }

    private function bucket(): string
    {
        return config()->string('filesystems.disks.s3.bucket');
    }
}
