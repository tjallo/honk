<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * A deeper check than /up for uptime monitors. Failures say nothing about why.
 */
final class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        try {
            DB::select('select 1');
            Cache::put('health', '1', 10);
            $oldest = DB::table('jobs')->min('available_at');
            $healthy = Cache::get('health') === '1' && (! is_numeric($oldest) || (int) $oldest > now()->subMinutes(10)->getTimestamp());
        } catch (Throwable) {
            $healthy = false;
        }

        return response()->json(['status' => $healthy ? 'ok' : 'error'], $healthy ? 200 : 503);
    }
}
