<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Monitoring\HealthCheckService;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Endpoints para el sistema de monitoreo externo.
 * 200 = ok/warning · 503 = critical (para que cualquier herramienta detecte la caída).
 */
class MonitorController extends Controller
{
    public function __construct(private readonly HealthCheckService $health) {}

    public function ping(): JsonResponse
    {
        $result = $this->health->ping();

        return response()->json($result, $result['status'] === HealthCheckService::CRITICAL ? 503 : 200);
    }

    public function status(): JsonResponse
    {
        $seconds = max(0, (int) config('monitor.status_cache_seconds', 30));

        try {
            $result = $seconds > 0
                ? Cache::remember('monitor:status:result', $seconds, fn () => $this->health->status())
                : $this->health->status();
        } catch (Throwable) {
            // Si la caché falla, se calcula sin ella (la revisión "cache" lo informará).
            $result = $this->health->status();
        }

        return response()->json($result, $result['status'] === HealthCheckService::CRITICAL ? 503 : 200);
    }
}
