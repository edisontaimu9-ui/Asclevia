<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Throwable;

final class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->database(),
            'cache' => $this->cache(),
        ];

        $healthy = ! in_array('unavailable', $checks, true);

        return ApiResponse::success([
            'status' => $healthy ? 'ok' : 'degraded',
            'app' => config('asclevia.name'),
            'api_version' => config('asclevia.api_version'),
            'version' => config('asclevia.version'),
            'cache_store' => config('cache.default'),
            'checks' => $checks,
        ], $healthy ? 'Healthy' : 'Degraded', $healthy ? 200 : 503);
    }

    private function database(): string
    {
        try {
            DB::select('select 1');

            return 'ok';
        } catch (Throwable) {
            return 'unavailable';
        }
    }

    private function cache(): string
    {
        try {
            Cache::put('health-check', '1', 10);

            return Cache::get('health-check') === '1' ? 'ok' : 'unavailable';
        } catch (Throwable) {
            return 'unavailable';
        }
    }
}
