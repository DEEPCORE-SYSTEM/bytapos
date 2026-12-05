<?php

namespace App\Http\Middleware;

use App\Services\Monitoring\RequestMetrics;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mide la duración de cada petición para el monitoreo. El registro final se hace
 * en terminate(), después de enviar la respuesta: no agrega espera al usuario.
 */
class RecordRequestMetrics
{
    private const ATTRIBUTE = '_monitor_request_id';

    public function __construct(private readonly RequestMetrics $metrics) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->is('api/monitor/*')) {
            $request->attributes->set(self::ATTRIBUTE, $this->metrics->start($request));
        }

        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        $this->metrics->finish($request, $response, $request->attributes->get(self::ATTRIBUTE));
    }
}
