<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Protege /api/monitor/*: token propio del monitoreo (no un usuario) y,
 * opcionalmente, lista de IPs permitidas. Sin token configurado: 404.
 */
class MonitorTokenMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = (string) config('monitor.token', '');
        if ($expected === '') {
            abort(404);
        }

        $allowed = (array) config('monitor.allowed_ips', []);
        if ($allowed !== [] && ! in_array($request->ip(), $allowed, true)) {
            return response()->json(['message' => 'IP no permitida.'], 403);
        }

        $given = (string) $request->bearerToken();
        if ($given === '' || ! hash_equals(hash('sha256', $expected), hash('sha256', $given))) {
            return response()->json(['message' => 'Token de monitoreo inválido.'], 401);
        }

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
