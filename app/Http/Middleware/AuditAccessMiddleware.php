<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Auth;
use Spatie\Activitylog\ActivityLogger;
use App\Utils\SecurityUtil;

class AuditAccessMiddleware
{
    public const BUSINESS_LOG = 'business_request';

    /** Solo se auditan las acciones que modifican datos (crear, editar, borrar, login). */
    private const AUDITED_METHODS = ['POST', 'PUT', 'PATCH', 'DELETE'];

    private const ATTRIBUTE = '_audit_access';

    public function handle(Request $request, Closure $next)
    {
        // Las consultas (GET/HEAD/OPTIONS, incluidas las AJAX de tablas) no se auditan:
        // eran el 98 % de activity_log, ningún reporte las usaba y costaban 30-100 ms
        // por petición. El monitoreo tampoco se audita.
        if (! in_array($request->method(), self::AUDITED_METHODS, true) || $request->is('api/monitor/*')) {
            return $next($request);
        }

        // Se captura antes de ejecutar (en un logout el usuario deja de existir después).
        $request->attributes->set(self::ATTRIBUTE, [
            'request' => $this->captureRequestData($request),
            'started_at' => microtime(true),
        ]);

        return $next($request);
    }

    /**
     * Se escribe después de enviar la respuesta: el usuario no espera la inserción.
     */
    public function terminate(Request $request, $response): void
    {
        $audit = $request->attributes->get(self::ATTRIBUTE);
        if (! is_array($audit)) {
            return;
        }

        try {
            $this->logActivity(
                $audit['request'],
                $this->captureResponseData($response),
                microtime(true) - $audit['started_at']
            );
            $this->logBusinessRequest($request, $response->getStatusCode());
        } catch (\Throwable $e) {
            report($e);
        }
    }

    private function logBusinessRequest(Request $request, int $status): void
    {
        $route = $request->route();
        if ($route === null || ! in_array($request->method(), ['POST', 'PUT', 'PATCH', 'DELETE'], true)
            || $status < 200 || $status >= 400) {
            return;
        }

        $user = $request->user();
        if (! $user instanceof \App\Models\User || ! $user->business_id
            || $route->getActionMethod() === 'login') {
            return;
        }

        try {
            activity(self::BUSINESS_LOG)
                ->causedBy($user)
                ->withProperties([
                    'operation' => $request->method().' /'.$route->uri(),
                    'status' => $status,
                ])
                ->tap(function ($activity) use ($user) {
                    $activity->business_id = $user->business_id;
                })
                ->log('business_request');
        } catch (\Throwable $e) {
            report($e);
        }
    }

    protected function captureRequestData(Request $request): array
    {
        $user = Auth::user();
        
        return [
            'user_id' => $user ? $user->id : null,
            'user_email' => $user ? $user->email : null,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'method' => $request->method(),
            'url' => $this->sanitizePath($request->url()),
            'path' => $this->sanitizePath($request->path()),
            'route_name' => $request->route() ? $request->route()->getName() : null,
            'parameters' => $this->sanitizeParameters($request->all()),
            'headers' => $this->sanitizeHeaders($request->headers->all()),
            'business_id' => $user?->business_id ?? session('user.business_id'),
            'timestamp' => now()->toISOString(),
        ];
    }

    protected function captureResponseData($response): array
    {
        $content = method_exists($response, 'getContent') ? $response->getContent() : null;

        return [
            'status_code' => $response->getStatusCode(),
            'content_type' => $response->headers->get('Content-Type'),
            'response_size' => is_string($content) ? strlen($content) : null,
            'timestamp' => now()->toISOString(),
        ];
    }

    protected function sanitizeParameters(array $parameters): array
    {
        $sensitiveFields = [
            'password', 'password_confirmation', 'current_password',
            'new_password', 'token', 'api_key', 'secret', 'credit_card',
            'cvv', 'ssn', 'card_security', 'card_number', 'bank_account_number',
            'stripe_token', 'stripetoken', 'razorpay_payment_id', 'clave_sol', 'sol_password',
            'certificate_password', 'client_secret', 'access_token', 'refresh_token', 'license_key', 'activation_secret',
            'authorization', 'cookie'
        ];

        foreach ($parameters as $field => $value) {
            $normalizedField = strtolower((string) $field);
            if (in_array($normalizedField, $sensitiveFields, true)
                || str_contains($normalizedField, 'password')
                || str_contains($normalizedField, 'secret')
                || str_contains($normalizedField, 'license_key')
                || str_ends_with($normalizedField, '_token')) {
                $parameters[$field] = '***REDACTED***';
            } elseif (is_array($value)) {
                $parameters[$field] = $this->sanitizeParameters($value);
            } elseif ($value instanceof \Illuminate\Http\UploadedFile) {
                $parameters[$field] = [
                    'name' => basename($value->getClientOriginalName()),
                    'size' => $value->getSize(),
                ];
            }
        }

        return $parameters;
    }

    protected function sanitizeHeaders(array $headers): array
    {
        $sensitiveHeaders = [
            'authorization', 'cookie', 'x-api-key', 'api-token',
            'x-csrf-token', 'x-xsrf-token'
        ];

        foreach ($sensitiveHeaders as $header) {
            if (isset($headers[$header])) {
                $headers[$header] = ['***REDACTED***'];
            }
        }

        return $headers;
    }

    protected function sanitizePath(string $path): string
    {
        return SecurityUtil::sanitizeUrlForLog($path);
    }

    protected function logActivity(array $requestData, array $responseData, float $executionTime): void
    {
        try {
            if (class_exists(ActivityLogger::class)) {
                activity('access_audit')
                    ->withProperties([
                        'request' => $requestData,
                        'response' => $responseData,
                        'execution_time' => round($executionTime * 1000, 2), // en milisegundos
                        'memory_usage' => memory_get_usage(true),
                        'peak_memory' => memory_get_peak_usage(true),
                    ])
                    ->log('User access logged');
            } else {
                Log::channel('audit')->info('Access audit', [
                    'request' => $requestData,
                    'response' => $responseData,
                    'execution_time' => round($executionTime * 1000, 2),
                    'memory_usage' => memory_get_usage(true),
                    'peak_memory' => memory_get_peak_usage(true),
                ]);
            }
        } catch (\Exception $e) {
            Log::error('Failed to log access audit: ' . $e->getMessage(), [
                'request_data' => $requestData,
                'error' => $e->getMessage()
            ]);
        }
    }
}
