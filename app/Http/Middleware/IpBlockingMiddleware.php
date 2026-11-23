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
        'suspicious_patterns' => [        // Patrones sospechosos
            'sql_injection' => ['union', 'select', 'drop', 'exec'],
            'xss' => ['<script', 'javascript:', 'onload='],
            'path_traversal' => ['../', '..\\', '/etc/'],
            'command_injection' => ['|', '&', ';', '`']
        ]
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
        $patterns = $this->config['suspicious_patterns'];
        
        $url = SecurityUtil::sanitizeUrlForLog($request->fullUrl());
        $params = $request->all();
        
        foreach ($patterns as $type => $patternList) {
            foreach ($patternList as $pattern) {
                if (stripos($url, $pattern) !== false) {
                    $suspiciousScore += 2;
                }
                
                foreach ($params as $key => $value) {
                    if (is_string($value) && stripos($value, $pattern) !== false) {
                        $suspiciousScore += 3;
                    }
                }
            }
        }
        
        $suspiciousHeaders = $this->getSuspiciousHeaders($request);
        $suspiciousScore += count($suspiciousHeaders);
        
        if ($suspiciousScore >= 5) {
            $this->handleHighSuspiciousScore($request, $ip, $suspiciousScore);
        }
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

        $key = "rate_limit_{$ip}";
        $maxAttempts = 100; // 100 requests por minuto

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
        Log::warning('Rate limit exceeded', [
            'ip' => $ip,
            'url' => SecurityUtil::sanitizeUrlForLog($request->fullUrl())
        ]);
        
        if ($request->expectsJson()) {
            return response()->json([
                'error' => 'Too many requests',
                'message' => 'Rate limit exceeded. Please try again later.'
            ], 429);
        }
        
        abort(429, 'Too many requests. Please try again later.');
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
