<?php

declare(strict_types=1);

namespace App\Http\Controllers\Settings;

use App\Data\StorageKindData;
use App\Data\StoragePageData;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Vehicles\Data\AttachmentData;
use App\Modules\Vehicles\Enums\AttachmentKind;
use App\Modules\Vehicles\Enums\AttachmentStatus;
use App\Modules\Vehicles\Models\Attachment;
use Illuminate\Container\Attributes\CurrentUser;
use Inertia\Inertia;
use Inertia\Response;

final class StorageController extends Controller
{
    public function edit(#[CurrentUser] User $user): Response
    {
        $ready = Attachment::query()->where('user_id', $user->id)->where('status', AttachmentStatus::Ready);

        $kinds = array_values(array_filter(array_map(
            fn (AttachmentKind $kind): StorageKindData => new StorageKindData($kind, (clone $ready)->where('kind', $kind)->count(), (int) (clone $ready)->where('kind', $kind)->sum('size_bytes')),
            AttachmentKind::cases(),
        ), fn (StorageKindData $row): bool => $row->count > 0));

        return Inertia::render('settings/Storage', new StoragePageData(
            used_bytes: $user->storageUsedBytes(),
            quota_bytes: $user->storageQuotaBytes(),
            kinds: $kinds,
            largest: AttachmentData::ready((clone $ready)->orderByDesc('size_bytes')->limit(10)->get()),
        ));
    }
}
