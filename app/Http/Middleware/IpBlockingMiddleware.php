<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use App\Utils\SecurityUtil;

class IpBlockingMiddleware
{
    protected $config = [
        'max_failed_logins' => 5,        // Máximo intentos de login fallidos
        'max_suspicious_requests' => 10,  // Máximo requests sospechosos
        'block_duration' => 3600,        // Duración del bloqueo en segundos (1 hora)
        // Patrones de ataque reales (palabras completas y combinaciones), para no
        // marcar búsquedas normales como "reunión", "seleccionar" o "A & B".
        'suspicious_patterns' => [
            'sql_injection' => [
                '/\\bunion\\b[\\s\\S]{0,40}\\bselect\\b/i',
                '/\\bselect\\b[\\s\\S]{1,80}\\bfrom\\b[\\s\\S]{1,80}\\b(where|information_schema|users|mysql)\\b/i',
                '/\\b(drop|truncate|alter)\\s+(table|database)\\b/i',
                '/;\\s*(drop|delete|update|insert|shutdown)\\b/i',
                "/'\\s*or\\s*'?\\d+'?\\s*=\\s*'?\\d+/i",
                '/\\b(sleep|benchmark|pg_sleep|waitfor\\s+delay)\\s*\\(/i',
                '/\\bexec(ute)?\\s*(\\(|xp_)/i',
            ],
            'xss' => [
                '/<\\s*script\\b/i',
                '/javascript\\s*:/i',
                '/\\bon(load|error|click|mouseover|focus)\\s*=/i',
                '/<\\s*(iframe|object|embed)\\b/i',
            ],
            'path_traversal' => [
                '#\\.\\.[/\\\\]#',
                '#/etc/(passwd|shadow)#i',
                '/%2e%2e(%2f|%5c)/i',
            ],
            'command_injection' => [
                '/[;&|`]\\s*(cat|ls|wget|curl|bash|sh|nc|rm|whoami|chmod|python|perl)\\b/i',
                '/\\$\\([^)]{1,80}\\)/',
            ],
        ],
    ];

    public function handle(Request $request, Closure $next)
    {
        $ip = $request->ip();

        if (config('security.ip_blocking.enabled', true)) {
            if ($this->isIpBlocked($ip)) {
                return $this->handleBlockedIp($request, $ip);
            }

            if ($this->isIpBlacklisted($ip)) {
                return $this->handleBlacklistedIp($request, $ip);
            }

            $this->analyzeSuspiciousBehavior($request, $ip);
        }
        
        if ($this->isRateLimited($request, $ip)) {
            return $this->handleRateLimit($request, $ip);
        }
        
        return $next($request);
    }

    protected function isIpBlocked(string $ip): bool
    {
        $blockKey = "ip_blocked_{$ip}";
        return Cache::has($blockKey);
    }

    protected function isIpBlacklisted(string $ip): bool
    {
        $blacklistedIps = config('security.blacklisted_ips', []);
        
        return in_array($ip, $blacklistedIps);
    }

    protected function analyzeSuspiciousBehavior(Request $request, string $ip): void
    {
        $suspiciousScore = 0;
        $url = rawurldecode((string) $request->getRequestUri());
        $values = $this->flattenInput($request->except(['password', 'password_confirmation', 'current_password', 'new_password', 'new_password_confirmation', '_token']));

        foreach ($this->config['suspicious_patterns'] as $patternList) {
            foreach ($patternList as $pattern) {
                if (preg_match($pattern, $url)) {
                    $suspiciousScore += 5;
                }
                foreach ($values as $value) {
                    if (preg_match($pattern, $value)) {
                        $suspiciousScore += 5;
                        break;
                    }
                }
            }
        }

        $suspiciousScore += count($this->getSuspiciousHeaders($request));

        if ($suspiciousScore >= 5) {
            $this->handleHighSuspiciousScore($request, $ip, $suspiciousScore);
        }
    }

    /** Todos los valores de texto de la petición (incluye arreglos anidados). */
    protected function flattenInput(array $input): array
    {
        $values = [];
        array_walk_recursive($input, function ($value) use (&$values) {
            if (is_string($value) && $value !== '') {
                $values[] = mb_substr($value, 0, 2000);
            }
        });

        return $values;
    }

    protected function getSuspiciousHeaders(Request $request): array
    {
        $suspicious = [];
        $headers = $request->headers->all();
        
        $suspiciousHeaderPatterns = [
            'x-forwarded-for' => '/^(?!127\.0\.0\.1|::1|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.|192\.168\.)/',
            'x-real-ip' => '/^(?!127\.0\.0\.1|::1|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.|192\.168\.)/',
            'x-originating-ip' => '/^(?!127\.0\.0\.1|::1|10\.|172\.(1[6-9]|2[0-9]|3[0-1])\.|192\.168\.)/',
        ];
        
        foreach ($suspiciousHeaderPatterns as $header => $pattern) {
            if (isset($headers[$header])) {
                $value = $headers[$header][0] ?? '';
                if (preg_match($pattern, $value)) {
                    $suspicious[] = "{$header}: {$value}";
                }
            }
        }
        
        return $suspicious;
    }

    protected function handleHighSuspiciousScore(Request $request, string $ip, int $score): void
    {
        $key = "suspicious_requests_{$ip}";
        $count = Cache::get($key, 0) + 1;
        
        Cache::put($key, $count, $this->config['block_duration']);
        
        Log::warning('High suspicious behavior detected', [
            'ip' => $ip,
            'score' => $score,
            'count' => $count,
            'url' => SecurityUtil::sanitizeUrlForLog($request->fullUrl()),
            'user_agent' => $request->userAgent(),
            'headers' => $this->sanitizeHeaders($request->headers->all())
        ]);
        
        if ($count >= $this->config['max_suspicious_requests']) {
            $this->blockIp($ip, 'suspicious_behavior');
        }
    }

    protected function isRateLimited(Request $request, string $ip): bool
    {
        if (! config('security.rate_limiting.enabled', true)) {
            return false;
        }

        // Consultas automáticas (notificaciones del panel, navegador) no cuentan.
        if ($request->is(...config('security.rate_limiting.global_skip_paths', []))) {
            return false;
        }

        $key = "rate_limit_{$ip}";
        $maxAttempts = max(60, (int) config('security.rate_limiting.global_per_minute', 600));

        if (RateLimiter::tooManyAttempts($key, $maxAttempts)) {
            return true;
        }

        RateLimiter::hit($key, 60);

        return false;
    }

    protected function handleBlockedIp(Request $request, string $ip)
    {
        $blockInfo = Cache::get("ip_blocked_{$ip}");
        
        Log::warning('Blocked IP attempted access', [
            'ip' => $ip,
            'reason' => $blockInfo['reason'] ?? 'unknown',
            'blocked_at' => $blockInfo['blocked_at'] ?? 'unknown',
            'url' => SecurityUtil::sanitizeUrlForLog($request->fullUrl())
        ]);
        
        if ($request->expectsJson()) {
            return response()->json([
                'error' => 'Access denied',
                'message' => 'Your IP address has been temporarily blocked due to suspicious activity.',
                'blocked_until' => $blockInfo['blocked_until'] ?? 'unknown'
            ], 403);
        }
        
        abort(403, 'Access denied. Your IP address has been temporarily blocked.');
    }

    protected function handleBlacklistedIp(Request $request, string $ip)
    {
        Log::critical('Blacklisted IP attempted access', [
            'ip' => $ip,
            'url' => SecurityUtil::sanitizeUrlForLog($request->fullUrl()),
            'user_agent' => $request->userAgent()
        ]);
        
        if ($request->expectsJson()) {
            return response()->json([
                'error' => 'Access denied',
                'message' => 'Access denied from this IP address.'
            ], 403);
        }
        
        abort(403, 'Access denied from this IP address.');
    }

    protected function handleRateLimit(Request $request, string $ip)
    {
        $seconds = max(1, RateLimiter::availableIn("rate_limit_{$ip}"));

        Log::warning('Rate limit exceeded', [
            'ip' => $ip,
            'url' => SecurityUtil::sanitizeUrlForLog($request->fullUrl())
        ]);

        $message = "Demasiadas solicitudes seguidas. Espera {$seconds} segundos y vuelve a intentarlo.";
        $headers = ['Retry-After' => $seconds];

        if ($request->expectsJson()) {
            return response()->json([
                'error' => 'Too many requests',
                'message' => $message,
            ], 429, $headers);
        }

        $html = '<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
            .'<meta http-equiv="refresh" content="'.$seconds.'"><title>Un momento…</title></head>'
            .'<body style="font-family:system-ui,sans-serif;display:flex;min-height:100vh;align-items:center;justify-content:center;margin:0;background:#f8fafc;color:#0f172a">'
            .'<div style="text-align:center;padding:24px;max-width:420px"><h1 style="font-size:1.4rem">Un momento…</h1>'
            .'<p style="color:#475569">'.e($message).' La página se recargará sola.</p></div></body></html>';

        return response($html, 429, $headers);
    }

    protected function blockIp(string $ip, string $reason): void
    {
        $blockKey = "ip_blocked_{$ip}";
        $blockInfo = [
            'reason' => $reason,
            'blocked_at' => now()->toISOString(),
            'blocked_until' => now()->addSeconds($this->config['block_duration'])->toISOString()
        ];
        
        Cache::put($blockKey, $blockInfo, $this->config['block_duration']);
        
        Log::critical('IP address blocked', [
            'ip' => $ip,
            'reason' => $reason,
            'blocked_until' => $blockInfo['blocked_until']
        ]);
    }

    protected function sanitizeHeaders(array $headers): array
    {
        $sensitiveHeaders = ['authorization', 'cookie', 'x-api-key'];
        
        foreach ($sensitiveHeaders as $header) {
            if (isset($headers[$header])) {
                $headers[$header] = ['***REDACTED***'];
            }
        }
        
        return $headers;
    }

    public static function unblockIp(string $ip): bool
    {
        $blockKey = "ip_blocked_{$ip}";
        $suspiciousKey = "suspicious_requests_{$ip}";
        
        Cache::forget($blockKey);
        Cache::forget($suspiciousKey);
        
        Log::info('IP address unblocked', ['ip' => $ip]);
        
        return true;
    }
}
