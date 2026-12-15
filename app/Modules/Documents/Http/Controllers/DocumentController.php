<?php

declare(strict_types=1);

namespace App\Modules\Documents\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Documents\Data\DocumentData;
use App\Modules\Documents\Data\DocumentsPageData;
use App\Modules\Documents\Http\Requests\DocumentRequest;
use App\Modules\Documents\Models\Document;
use App\Modules\Reminders\Models\Reminder;
use App\Modules\Vehicles\Data\VehicleOptionData;
use App\Modules\Vehicles\Models\Attachment;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

final class DocumentController extends Controller
{
    public function index(#[CurrentUser] User $user): Response
    {
        $documents = $user->documents()->with(['vehicle', 'attachments', 'reminders'])
            ->orderByRaw('expires_on is null')->orderBy('expires_on')->orderBy('title')
            ->get();

        return Inertia::render('documents/index', new DocumentsPageData(
            documents: array_values($documents->map(DocumentData::fromModel(...))->all()),
            vehicles: array_values($user->vehicles()->orderBy('name')->get()->map(VehicleOptionData::fromModel(...))->all()),
        ));
    }

    public function store(DocumentRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        $limit = config()->integer('honk.limits.documents');

        if ($user->documents()->count() >= $limit) {
            throw ValidationException::withMessages(['title' => trans_choice('You have reached the limit of :count document.|You have reached the limit of :count documents.', $limit)]);
        }

        DB::transaction(function () use ($request, $user): void {
            $document = $user->documents()->create($request->document());
            Reminder::sync($document, $request->reminders());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document added.')]);

        return back();
    }

    public function update(DocumentRequest $request, Document $document, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($document->user_id === $user->id, 404);

        DB::transaction(function () use ($request, $document): void {
            $document->update($request->document());
            Reminder::sync($document, $request->reminders());
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document updated.')]);

        return back();
    }

    public function destroy(Document $document, #[CurrentUser] User $user): RedirectResponse
    {
        abort_unless($document->user_id === $user->id, 404);

        DB::transaction(function () use ($document): void {
            Attachment::discard($document->attachments());
            $document->reminders()->delete();
            $document->delete();
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Document deleted.')]);

        return back();
    }
}
