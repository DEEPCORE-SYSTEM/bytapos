<?php

namespace App\Services\Monitoring;

use Illuminate\Cache\RedisStore;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Velocidad de las peticiones HTTP, guardada en Redis con contadores por minuto.
 *
 * - Por minuto: cantidad, suma de ms, histograma y errores 5xx (hash con caducidad).
 * - Lentas: últimas 25 peticiones que superaron `monitor.requests.slow_ms`.
 * - En curso: cada petición se anota al empezar y se borra al terminar; la que
 *   sigue anotada más de `hung_minutes` está colgada (o PHP la mató a la fuerza).
 *
 * Nunca debe romper una petición: todo error se ignora en silencio.
 */
class RequestMetrics
{
    /** Límites superiores (ms) del histograma; el último tramo es "más que eso". */
    public const BUCKETS = [100, 250, 500, 1000, 2000, 5000, 10000];

    private const INFLIGHT = 'monitor:req:inflight';

    private const SLOW = 'monitor:req:slow';

    private ?bool $available = null;

    public function enabled(): bool
    {
        if ($this->available === null) {
            $this->available = (bool) config('monitor.requests.enabled', true) && $this->store() !== null;
        }

        return $this->available;
    }

    public function start(Request $request): ?string
    {
        if (! $this->enabled()) {
            return null;
        }

        try {
            $id = Str::random(16);
            $this->redis()->hset($this->key(self::INFLIGHT), $id, json_encode([
                'method' => $request->method(),
                'path' => self::sanitizePath($request->path()),
                'started_at' => $this->startedAt($request),
            ]));

            return $id;
        } catch (Throwable) {
            $this->available = false;

            return null;
        }
    }

    public function finish(Request $request, Response $response, ?string $id): void
    {
        if ($id === null || ! $this->enabled()) {
            return;
        }

        try {
            $ms = (int) round((microtime(true) - $this->startedAt($request)) * 1000);
            $status = $response->getStatusCode();
            $bucketKey = $this->key('monitor:req:'.date('YmdHi'));
            $ttl = max(5, (int) config('monitor.requests.retention_minutes', 120)) * 60;
            $route = $request->route();
            $label = $request->method().' /'.ltrim($route?->uri() ?? self::sanitizePath($request->path()), '/');

            $slow = $ms >= (int) config('monitor.requests.slow_ms', 2000)
                ? json_encode(['route' => $label, 'ms' => $ms, 'status' => $status, 'at' => date(DATE_ATOM)])
                : null;
            $inflightKey = $this->key(self::INFLIGHT);
            $slowKey = $this->key(self::SLOW);

            $this->redis()->pipeline(function ($pipe) use ($bucketKey, $ttl, $ms, $status, $slow, $id, $inflightKey, $slowKey) {
                $pipe->hdel($inflightKey, $id);
                $pipe->hincrby($bucketKey, 'count', 1);
                $pipe->hincrby($bucketKey, 'sum_ms', $ms);
                $pipe->hincrby($bucketKey, 'b'.self::bucketFor($ms), 1);
                if ($status >= 500) {
                    $pipe->hincrby($bucketKey, 'status_5xx', 1);
                }
                $pipe->expire($bucketKey, $ttl);
                if ($slow !== null) {
                    $pipe->lpush($slowKey, $slow);
                    $pipe->ltrim($slowKey, 0, 24);
                }
            });
        } catch (Throwable) {
            // Las métricas nunca deben afectar al usuario.
        }
    }

    /**
     * Resumen de los últimos $minutes minutos (incluye el minuto en curso).
     */
    public function summary(int $minutes): array
    {
        $totals = ['count' => 0, 'sum_ms' => 0, 'status_5xx' => 0, 'buckets' => array_fill(0, count(self::BUCKETS) + 1, 0)];
        $now = time();

        foreach ($this->readBuckets($minutes, $now) as $hash) {
            $totals['count'] += (int) ($hash['count'] ?? 0);
            $totals['sum_ms'] += (int) ($hash['sum_ms'] ?? 0);
            $totals['status_5xx'] += (int) ($hash['status_5xx'] ?? 0);
            foreach ($totals['buckets'] as $i => $value) {
                $totals['buckets'][$i] = $value + (int) ($hash['b'.$i] ?? 0);
            }
        }

        return self::summarize($totals, $minutes);
    }

    /** Pura (sin Redis) para poder probarla: arma el resumen a partir de los totales. */
    public static function summarize(array $totals, int $minutes): array
    {
        $count = (int) $totals['count'];

        return [
            'window_minutes' => $minutes,
            'requests' => $count,
            'per_minute' => $minutes > 0 ? round($count / $minutes, 1) : 0,
            'avg_ms' => $count > 0 ? (int) round($totals['sum_ms'] / $count) : null,
            'p95_ms_approx' => self::percentileFromBuckets($totals['buckets'], 0.95),
            'errors_5xx' => (int) $totals['status_5xx'],
            'errors_5xx_percent' => $count > 0 ? round($totals['status_5xx'] * 100 / $count, 2) : 0,
            'distribution' => self::labelBuckets($totals['buckets']),
        ];
    }

    /**
     * Percentil aproximado: el límite superior del tramo donde cae.
     * Devuelve null sin datos; para el último tramo devuelve "> último límite".
     */
    public static function percentileFromBuckets(array $buckets, float $percentile): int|string|null
    {
        $total = array_sum($buckets);
        if ($total === 0) {
            return null;
        }

        $target = (int) ceil($total * $percentile);
        $running = 0;
        foreach ($buckets as $i => $value) {
            $running += $value;
            if ($running >= $target) {
                return self::BUCKETS[$i] ?? '>'.self::BUCKETS[count(self::BUCKETS) - 1];
            }
        }

        return '>'.self::BUCKETS[count(self::BUCKETS) - 1];
    }

    /** {"<=100ms": 40, "<=250ms": 12, ..., ">10000ms": 0} */
    public static function labelBuckets(array $buckets): array
    {
        $labels = [];
        foreach ($buckets as $i => $value) {
            $label = isset(self::BUCKETS[$i])
                ? '<='.self::BUCKETS[$i].'ms'
                : '>'.self::BUCKETS[count(self::BUCKETS) - 1].'ms';
            $labels[$label] = (int) $value;
        }

        return $labels;
    }

    public static function bucketFor(int $ms): int
    {
        foreach (self::BUCKETS as $i => $limit) {
            if ($ms <= $limit) {
                return $i;
            }
        }

        return count(self::BUCKETS);
    }

    /** Quita IDs y tokens de la ruta (p. ej. enlaces públicos de facturas). */
    public static function sanitizePath(string $path): string
    {
        $segments = array_map(function (string $segment): string {
            if (ctype_digit($segment)) {
                return '{id}';
            }

            return strlen($segment) >= 16 && preg_match('/^[A-Za-z0-9_\-]+$/', $segment) ? '{token}' : $segment;
        }, explode('/', trim($path, '/')));

        return '/'.implode('/', $segments);
    }

    /** Últimas peticiones lentas. */
    public function slowest(int $limit = 10): array
    {
        if (! $this->enabled()) {
            return [];
        }

        try {
            return array_values(array_filter(array_map(
                fn ($row) => json_decode((string) $row, true),
                (array) $this->redis()->lrange($this->key(self::SLOW), 0, $limit - 1)
            )));
        } catch (Throwable) {
            return [];
        }
    }

    /**
     * Peticiones que siguen en curso más de `hung_minutes`. Las de más de una hora
     * se informan una vez y se borran (el proceso ya no existe).
     */
    public function hung(): array
    {
        if (! $this->enabled()) {
            return [];
        }

        try {
            $hungSeconds = max(1, (int) config('monitor.requests.hung_minutes', 5)) * 60;
            $now = microtime(true);
            $hung = [];
            $expired = [];

            foreach ((array) $this->redis()->hgetall($this->key(self::INFLIGHT)) as $id => $raw) {
                $row = json_decode((string) $raw, true) ?: [];
                $age = $now - (float) ($row['started_at'] ?? $now);
                if ($age >= $hungSeconds) {
                    $hung[] = [
                        'route' => ($row['method'] ?? '?').' '.($row['path'] ?? '?'),
                        'running_minutes' => (int) floor($age / 60),
                        'started_at' => date(DATE_ATOM, (int) ($row['started_at'] ?? $now)),
                    ];
                }
                if ($age >= 3600) {
                    $expired[] = $id;
                }
            }

            if ($expired !== []) {
                $this->redis()->hdel($this->key(self::INFLIGHT), ...$expired);
            }

            usort($hung, fn ($a, $b) => $b['running_minutes'] <=> $a['running_minutes']);

            return array_slice($hung, 0, 20);
        } catch (Throwable) {
            return [];
        }
    }

    private function readBuckets(int $minutes, int $now): array
    {
        if (! $this->enabled()) {
            return [];
        }

        try {
            $keys = [];
            for ($i = 0; $i < $minutes; $i++) {
                $keys[] = $this->key('monitor:req:'.date('YmdHi', $now - $i * 60));
            }

            return (array) $this->redis()->pipeline(function ($pipe) use ($keys) {
                foreach ($keys as $key) {
                    $pipe->hgetall($key);
                }
            });
        } catch (Throwable) {
            return [];
        }
    }

    private function startedAt(Request $request): float
    {
        return (float) ($request->server('REQUEST_TIME_FLOAT') ?: microtime(true));
    }

    private function store(): ?RedisStore
    {
        try {
            $store = Cache::store()->getStore();

            return $store instanceof RedisStore ? $store : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function redis()
    {
        return $this->store()->connection();
    }

    private function key(string $name): string
    {
        return $this->store()->getPrefix().$name;
    }
}
