<?php

namespace App\Http\Middleware;

use App\Services\Licensing\LicenseManager;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Uso: ->middleware('license.module:repair'). En SaaS siempre pasa
 * (prevalecen suscripciones y Superadmin).
 */
class EnsureLicensedModule
{
    public function __construct(private readonly LicenseManager $licenses) {}

    public function handle(Request $request, Closure $next, string $module): Response
    {
        if ($this->licenses->hasModule($module)) {
            return $next($request);
        }

        // Licencia restringida: el módulo sigue siendo legible si estaba incluido.
        $status = $this->licenses->status();
        if ($request->isMethodSafe() && $status->allowsReads() && (bool) $status->payload()?->hasModule($module)) {
            return $next($request);
        }

        $message = __('El módulo no está incluido en la licencia Bytahex de esta instalación.');

        return $request->expectsJson()
            ? response()->json(['error' => 'module_not_licensed', 'message' => $message], 403)
            : abort(403, $message);
    }
}
