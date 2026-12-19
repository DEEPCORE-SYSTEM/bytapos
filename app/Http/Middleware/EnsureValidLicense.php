<?php

namespace App\Http\Middleware;

use App\Services\Licensing\LicenseManager;
use App\Services\Licensing\LicenseStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aplica la licencia Bytahex. Es middleware GLOBAL: cubre todas las rutas
 * (web, api, Connector y módulos), no solo las de un grupo.
 *
 *  - sin licencia válida: solo autenticación y gestión de licencia;
 *  - modo restringido: se permiten consultas e impresión (GET/HEAD sin efectos),
 *    se bloquean escrituras nuevas; nunca se borran ni alteran datos;
 *  - SaaS (licencia firmada con plan "saas"): no interviene.
 */
class EnsureValidLicense
{
    /** Rutas siempre disponibles. */
    private const EXEMPT = [
        'login', 'logout', 'password/*', 'email/*',
        'bytahex/license', 'bytahex/license/*',
        'up',
        // Avisos legales públicos (enlazados desde el inicio de sesión).
        'terminos', 'privacidad', 'cookies', 'inteligencia-artificial',
        // Excepción explícita a la política de escritura: recibe alertas de
        // seguridad firmadas (HMAC) y debe funcionar aun sin licencia.
        'security-alerts/webhook',
        // Monitoreo externo (token propio): debe poder avisar justo cuando la licencia falla.
        'api/monitor/*',
    ];

    /** Registro de la primera empresa (solo mientras no exista ninguna). */
    private const FIRST_BUSINESS = ['business/register', 'business/register/*'];

    public function __construct(private readonly LicenseManager $licenses) {}

    public function handle(Request $request, Closure $next): Response
    {
        // Sin .env la aplicación no está configurada. No hay instalador web:
        // BytaPOS se instala desde la terminal (php artisan migrate --seed).
        if (! file_exists(base_path('.env'))) {
            return response('BytaPOS no está configurado en este servidor.', 503)
                ->header('Content-Type', 'text/plain; charset=UTF-8');
        }

        if ($request->is(...self::EXEMPT)) {
            return $next($request);
        }

        // Instalación nueva: se permite registrar la PRIMERA empresa sin licencia,
        // para tener un administrador que luego active la licencia en /bytahex/license.
        if ($request->is(...self::FIRST_BUSINESS) && ! $this->anyBusinessExists()) {
            return $next($request);
        }

        $status = $this->licenses->status();

        if ($status->allowsWrites()) {
            return $next($request);
        }

        if (! $status->allowsReads()) {
            return $this->deny($request, 'license_required', __('Esta instalación no tiene una licencia Bytahex válida.'), true);
        }

        if ($request->isMethodSafe() && ! $request->is(...config('licensing.restricted_unsafe_get', []))) {
            return $next($request);
        }

        return $this->deny($request, 'license_restricted', self::restrictedMessage($status->reason), false);
    }

    private function anyBusinessExists(): bool
    {
        try {
            return \App\Models\Business::query()->exists();
        } catch (\Throwable $e) {
            return true; // Ante la duda, no abrir la excepción.
        }
    }

    private function deny(Request $request, string $code, string $message, bool $toLicensePage): Response
    {
        if ($request->expectsJson() || $request->is('api/*', 'connector/api/*', 'oauth/*')) {
            return response()->json(['error' => $code, 'message' => $message], 403);
        }

        if ($toLicensePage) {
            return redirect()->route('license.show');
        }

        // Middleware global: aún no hay sesión para mensajes flash.
        return response()->view('licensing.restricted', ['message' => $message], 403);
    }

    /** Mensaje para el usuario según el motivo de la restricción (también lo usa el aviso del layout). */
    public static function restrictedMessage(?string $reason): string
    {
        return match ($reason) {
            'expired', 'license_expired' => __('La licencia Bytahex venció. Puede consultar e imprimir, pero no registrar operaciones nuevas.'),
            'offline_grace_expired' => __('La licencia no se renueva hace demasiado tiempo (sin conexión). Conecte el servidor a internet o renueve desde Licencia.'),
            'clock_invalid' => __('La fecha del servidor es inconsistente. Corrija el reloj y renueve la licencia.'),
            'license_revoked' => __('La licencia Bytahex fue revocada. Contacte a Bytahex.'),
            'license_suspended' => __('La licencia Bytahex está suspendida. Contacte a Bytahex.'),
            default => __('La licencia Bytahex está en modo restringido. Revise la pantalla de Licencia.'),
        };
    }
}
