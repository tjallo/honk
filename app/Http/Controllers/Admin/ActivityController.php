<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Data\Admin\AdminActivityPageData;
use App\Data\Admin\AuditLogData;
use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ActivityController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $action = AuditAction::tryFrom($request->string('action')->toString());
        $query = AuditLog::query()->with('actor')->latest('id');

        if ($action !== null) {
            $query->where('action', $action);
        }

        $page = $query->paginate(50)->withQueryString();

        return Inertia::render('admin/activity', new AdminActivityPageData(
            logs: array_values($page->getCollection()->map(AuditLogData::fromModel(...))->all()),
            page: $page->currentPage(),
            last_page: $page->lastPage(),
            action: $action->value ?? '',
            actions: array_map(fn (AuditAction $case): string => $case->value, AuditAction::cases()),
        ));
    }
}
