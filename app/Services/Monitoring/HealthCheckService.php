<?php

namespace App\Services\Monitoring;

use App\Services\Licensing\LicenseManager;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * Estado del sistema para el monitoreo externo.
 *
 * Cada revisión es independiente: si una falla, se informa como "critical"
 * con su mensaje y las demás siguen. Nunca devuelve rutas del servidor,
 * credenciales, correos ni montos: solo estados, tiempos y conteos.
 */
class HealthCheckService
{
    public const OK = 'ok';

    public const WARNING = 'warning';

    public const CRITICAL = 'critical';

    /** No aplica en este servidor (p. ej. módulo no instalado); no afecta al estado general. */
    public const SKIPPED = 'skipped';

    private const SEVERITY = [self::SKIPPED => 0, self::OK => 1, self::WARNING => 2, self::CRITICAL => 3];

    public function __construct(
        private readonly RequestMetrics $requests,
        private readonly ScheduledTaskMonitor $tasks,
        private readonly SunatCertificateInspector $certificates,
    ) {}

    /** Revisión mínima para /ping: solo la base de datos. */
    public function ping(): array
    {
        $database = $this->run(fn () => $this->database());

        return [
            'status' => $database['status'] === self::CRITICAL ? self::CRITICAL : self::OK,
            'database_ms' => $database['latency_ms'] ?? null,
            'time' => now()->toAtomString(),
        ];
    }

    public function status(): array
    {
        $started = microtime(true);

        $checks = [
            'app' => $this->run(fn () => $this->app()),
            'database' => $this->run(fn () => $this->database()),
            'cache' => $this->run(fn () => $this->cache()),
            'requests' => $this->run(fn () => $this->requestMetrics()),
            'queue' => $this->run(fn () => $this->queue()),
            'storage' => $this->run(fn () => $this->storage()),
            'scheduler' => $this->run(fn () => $this->scheduler()),
            'tasks' => $this->run(fn () => $this->scheduledTasks()),
            'backups' => $this->run(fn () => $this->backups()),
            'license' => $this->run(fn () => $this->license()),
            'sunat' => $this->run(fn () => $this->sunat()),
            'errors' => $this->run(fn () => $this->logErrors()),
            'business' => $this->run(fn () => $this->business()),
        ];

        return [
            'status' => self::worst(array_column($checks, 'status')),
            'generated_at' => now()->toAtomString(),
            'duration_ms' => (int) round((microtime(true) - $started) * 1000),
            'checks' => $checks,
        ];
    }

    public static function worst(array $statuses): string
    {
        $worst = self::OK;
        foreach ($statuses as $status) {
            if ((self::SEVERITY[$status] ?? 0) > self::SEVERITY[$worst]) {
                $worst = $status;
            }
        }

        return $worst;
    }

    /** Ubica un valor en ok / warning / critical según los umbrales de config. */
    public static function grade(float|int|null $value, string $threshold, bool $higherIsWorse = true): string
    {
        if ($value === null) {
            return self::OK;
        }

        $limits = (array) config('monitor.thresholds.'.$threshold, []);
        $exceeds = fn ($limit) => $higherIsWorse ? $value >= $limit : $value <= $limit;

        if (isset($limits['critical']) && $exceeds($limits['critical'])) {
            return self::CRITICAL;
        }
        if (isset($limits['warning']) && $exceeds($limits['warning'])) {
            return self::WARNING;
        }

        return self::OK;
    }

    private function run(callable $check): array
    {
        $started = microtime(true);
        try {
            $result = $check();
        } catch (Throwable $e) {
            report($e);
            $result = ['status' => self::CRITICAL, 'message' => 'La revisión falló: '.class_basename($e)];
        }

        return $result + ['check_ms' => (int) round((microtime(true) - $started) * 1000)];
    }

    private function app(): array
    {
        $env = (string) config('app.env');
        $debug = (bool) config('app.debug');
        $production = in_array($env, ['production', 'live'], true);
        $down = app()->isDownForMaintenance();

        $opcache = null;
        if (function_exists('opcache_get_status')) {
            $info = @opcache_get_status(false);
            if (is_array($info)) {
                $stats = $info['opcache_statistics'] ?? [];
                $memory = $info['memory_usage'] ?? [];
                $used = (float) ($memory['used_memory'] ?? 0);
                $free = (float) ($memory['free_memory'] ?? 0);
                $opcache = [
                    'enabled' => (bool) ($info['opcache_enabled'] ?? false),
                    'hit_rate_percent' => isset($stats['opcache_hit_rate']) ? round((float) $stats['opcache_hit_rate'], 1) : null,
                    'memory_used_percent' => $used + $free > 0 ? round($used * 100 / ($used + $free), 1) : null,
                ];
            }
        }

        $status = self::OK;
        $messages = [];
        if ($down) {
            $status = self::CRITICAL;
            $messages[] = 'Sistema en modo mantenimiento.';
        }
        if ($debug && $production) {
            $status = self::worst([$status, self::WARNING]);
            $messages[] = 'APP_DEBUG activo en producción.';
        }
        if ($production && ($opcache === null || ! $opcache['enabled'])) {
            $status = self::worst([$status, self::WARNING]);
            $messages[] = 'OPcache desactivado: PHP compila el código en cada petición.';
        }

        return array_filter([
            'status' => $status,
            'message' => implode(' ', $messages) ?: null,
            'version' => config('author.app_version'),
            'environment' => $env,
            'debug' => $debug,
            'maintenance' => $down,
            'php' => PHP_VERSION,
            'laravel' => app()->version(),
            'timezone' => config('app.timezone'),
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => (int) ini_get('max_execution_time'),
            'opcache' => $opcache,
        ], fn ($value) => $value !== null);
    }

    private function database(): array
    {
        $started = microtime(true);
        DB::select('SELECT 1');
        $latency = round((microtime(true) - $started) * 1000, 1);

        return [
            'status' => self::grade($latency, 'db_latency_ms'),
            'latency_ms' => $latency,
            'driver' => DB::connection()->getDriverName(),
        ];
    }

    private function cache(): array
    {
        $key = 'monitor:probe:'.Str::random(8);
        $started = microtime(true);
        Cache::put($key, 'ok', 10);
        $read = Cache::get($key);
        Cache::forget($key);
        $latency = round((microtime(true) - $started) * 1000, 1);

        if ($read !== 'ok') {
            return ['status' => self::CRITICAL, 'driver' => config('cache.default'), 'message' => 'La caché no devolvió el valor escrito.'];
        }

        return [
            'status' => self::grade($latency, 'cache_latency_ms'),
            'driver' => config('cache.default'),
            'latency_ms' => $latency,
        ];
    }

    private function requestMetrics(): array
    {
        if (! $this->requests->enabled()) {
            return ['status' => self::SKIPPED, 'message' => 'Requiere caché Redis y MONITOR_REQUEST_METRICS activo.'];
        }

        $last5 = $this->requests->summary(5);
        $last60 = $this->requests->summary(60);
        $hung = $this->requests->hung();

        $status = self::worst([
            self::grade($last5['avg_ms'], 'request_avg_ms'),
            $last5['requests'] >= 20 ? self::grade($last5['errors_5xx_percent'], 'request_5xx_percent') : self::OK,
            $hung === [] ? self::OK : self::CRITICAL,
        ]);

        return [
            'status' => $status,
            'message' => $hung === [] ? null : count($hung).' petición(es) colgada(s) o terminada(s) a la fuerza.',
            'last_5_minutes' => $last5,
            'last_60_minutes' => $last60,
            'hung' => $hung,
            'slowest_recent' => $this->requests->slowest(10),
            'slow_threshold_ms' => (int) config('monitor.requests.slow_ms'),
        ];
    }

    private function queue(): array
    {
        $connection = (string) config('queue.default');
        if ($connection === 'sync') {
            return ['status' => self::SKIPPED, 'connection' => 'sync', 'message' => 'Sin cola: los trabajos se ejecutan al momento.'];
        }

        $result = ['status' => self::OK, 'connection' => $connection];
        try {
            $result['pending'] = Queue::connection($connection)->size();
        } catch (Throwable) {
            $result['status'] = self::CRITICAL;
            $result['message'] = 'No se pudo leer la cola.';
        }

        $failedTable = (string) config('queue.failed.table', 'failed_jobs');
        if (Schema::hasTable($failedTable)) {
            $failed = DB::table($failedTable)->where('failed_at', '>=', now()->subDay())->count();
            $result['failed_24h'] = $failed;
            if ($failed > 0) {
                $result['status'] = self::worst([$result['status'], self::WARNING]);
            }
        }

        return $result;
    }

    private function storage(): array
    {
        $free = @disk_free_space(base_path());
        $total = @disk_total_space(base_path());
        $freePercent = $free !== false && $total ? round($free * 100 / $total, 1) : null;

        $folders = [
            'storage/logs' => storage_path('logs'),
            'storage/framework/cache' => storage_path('framework/cache'),
            'storage/framework/sessions' => storage_path('framework/sessions'),
            'storage/framework/views' => storage_path('framework/views'),
            'bootstrap/cache' => base_path('bootstrap/cache'),
            'public/uploads/temp' => public_path('uploads/temp'),
        ];
        $notWritable = [];
        foreach ($folders as $label => $path) {
            if (! is_dir($path) || ! is_writable($path)) {
                $notWritable[] = $label;
            }
        }

        return array_filter([
            'status' => self::worst([
                self::grade($freePercent, 'disk_free_percent', false),
                $notWritable === [] ? self::OK : self::CRITICAL,
            ]),
            'message' => $notWritable === [] ? null : 'Sin permiso de escritura: '.implode(', ', $notWritable),
            'disk_free_percent' => $freePercent,
            'disk_free_gb' => $free !== false ? round($free / 1073741824, 2) : null,
            'disk_total_gb' => $total ? round($total / 1073741824, 2) : null,
            'not_writable' => $notWritable,
        ], fn ($value) => $value !== null);
    }

    private function scheduler(): array
    {
        $last = $this->tasks->lastHeartbeat();
        if ($last === null) {
            return ['status' => self::WARNING, 'message' => 'El cron nunca registró actividad. Verifique que "schedule:run" esté en el crontab.'];
        }

        $minutes = (int) floor((time() - $last) / 60);
        $status = self::grade($minutes, 'scheduler_minutes');

        return array_filter([
            'status' => $status,
            'message' => $status === self::OK ? null : "El cron no corre hace {$minutes} min.",
            'last_run_at' => date(DATE_ATOM, $last),
            'last_run_minutes_ago' => $minutes,
        ], fn ($value) => $value !== null);
    }

    private function scheduledTasks(): array
    {
        $tasks = $this->tasks->all();
        if ($tasks === []) {
            return ['status' => self::OK, 'message' => 'Todavía no se registró ninguna ejecución.', 'items' => []];
        }

        $hung = array_values(array_filter($tasks, fn ($task) => $task['hung']));
        $failed = array_values(array_filter($tasks, fn ($task) => $task['last_status'] === 'failed'));

        $messages = [];
        if ($hung !== []) {
            $messages[] = 'Colgada(s): '.implode(', ', array_column($hung, 'task')).'.';
        }
        if ($failed !== []) {
            $messages[] = 'Falló la última vez: '.implode(', ', array_column($failed, 'task')).'.';
        }

        return array_filter([
            'status' => self::worst(array_column($tasks, 'status')),
            'message' => implode(' ', $messages) ?: null,
            'items' => $tasks,
        ], fn ($value) => $value !== null);
    }

    private function backups(): array
    {
        if (! in_array(config('app.env'), ['production', 'live'], true)) {
            return ['status' => self::SKIPPED, 'message' => 'Los respaldos automáticos solo se programan en producción.'];
        }

        $name = (string) config('backup.backup.name');
        $latest = null;
        $size = null;
        foreach ((array) config('backup.backup.destination.disks', []) as $disk) {
            foreach (Storage::disk($disk)->files($name) as $file) {
                if (! str_ends_with($file, '.zip')) {
                    continue;
                }
                $modified = Storage::disk($disk)->lastModified($file);
                if ($latest === null || $modified > $latest) {
                    $latest = $modified;
                    $size = Storage::disk($disk)->size($file);
                }
            }
        }

        if ($latest === null) {
            return ['status' => self::CRITICAL, 'message' => 'No hay ningún respaldo.'];
        }

        $hours = round((time() - $latest) / 3600, 1);
        $status = self::grade($hours, 'backup_hours');

        return array_filter([
            'status' => $status,
            'message' => $status === self::OK ? null : "El último respaldo tiene {$hours} h.",
            'last_backup_at' => date(DATE_ATOM, $latest),
            'age_hours' => $hours,
            'size_mb' => $size !== null ? round($size / 1048576, 1) : null,
        ], fn ($value) => $value !== null);
    }

    private function license(): array
    {
        $info = app(LicenseManager::class)->diagnostics();
        $state = (string) ($info['state'] ?? 'unknown');

        if ($info['mode'] === 'saas') {
            return ['status' => self::OK, 'mode' => 'saas', 'state' => $state];
        }

        $daysLeft = null;
        if (! empty($info['expires_at'])) {
            $daysLeft = (int) floor((Carbon::parse($info['expires_at'])->getTimestamp() - time()) / 86400);
        }

        $status = match ($state) {
            'active' => self::grade($daysLeft, 'license_days', false),
            'restricted', 'invalid', 'missing' => self::CRITICAL,
            default => self::WARNING,
        };
        if ($status === self::OK && ! empty($info['last_refresh_error'])) {
            $status = self::WARNING;
        }
        // Sin contacto con el servidor de licencias, el sistema pasa a modo restringido
        // en offline_until: se avisa con 2 días de anticipación.
        $offlineHours = null;
        if (! empty($info['offline_until'])) {
            $offlineHours = (int) floor((Carbon::parse($info['offline_until'])->getTimestamp() - time()) / 3600);
            if ($status === self::OK && $offlineHours < 48) {
                $status = self::WARNING;
            }
        }

        return array_filter([
            'status' => $status,
            'mode' => $info['mode'],
            'state' => $state,
            'reason' => $info['reason'] ?? null,
            'plan' => $info['plan'] ?? null,
            'expires_at' => $info['expires_at'] ?? null,
            'days_left' => $daysLeft,
            'offline_until' => $info['offline_until'] ?? null,
            'offline_hours_left' => $offlineHours,
            'last_refresh_at' => $info['last_refresh_at'] ?? null,
            'last_refresh_error' => $info['last_refresh_error'] ?? null,
        ], fn ($value) => $value !== null);
    }

    private function sunat(): array
    {
        if (! Schema::hasTable('comprobantes')) {
            return ['status' => self::SKIPPED, 'message' => 'Módulo Facturación no instalado.'];
        }

        $since = now()->subDay();
        $byState = DB::table('comprobantes')
            ->where('created_at', '>=', $since)
            ->selectRaw('estado, COUNT(*) as total')
            ->groupBy('estado')
            ->pluck('total', 'estado')
            ->map(fn ($total) => (int) $total)
            ->all();

        // Tiempos de emisión: SUNAT = desde que se envió hasta su respuesta;
        // total = desde que se creó el comprobante hasta la respuesta.
        $rows = DB::table('comprobantes')
            ->where('enviado_at', '>=', $since)
            ->whereNotNull('last_attempt_at')
            ->whereIn('estado', ['aceptado', 'aceptado_observado', 'rechazado'])
            ->orderByDesc('enviado_at')
            ->limit(2000)
            ->get(['created_at', 'last_attempt_at', 'enviado_at']);

        $sunatSeconds = [];
        $totalSeconds = [];
        foreach ($rows as $row) {
            $sent = strtotime((string) $row->enviado_at);
            $sunatSeconds[] = max(0, $sent - strtotime((string) $row->last_attempt_at));
            $totalSeconds[] = max(0, $sent - strtotime((string) $row->created_at));
        }

        $stuckMinutes = (int) config('monitor.thresholds.sunat_stuck_minutes', 10);
        $stuckQuery = DB::table('comprobantes')
            ->whereIn('estado', ['pendiente', 'firmado', 'enviando'])
            ->whereRaw('COALESCE(processing_started_at, updated_at) < ?', [now()->subMinutes($stuckMinutes)]);
        $stuck = (clone $stuckQuery)->count();
        $oldestStuck = $stuck > 0 ? (clone $stuckQuery)->selectRaw('MIN(COALESCE(processing_started_at, updated_at)) as oldest')->value('oldest') : null;

        $uncertain = DB::table('comprobantes')->where('estado', 'envio_incierto')->count();

        $certificates = $this->certificates->inspectAll();
        $missingCertificates = count(array_filter($certificates, fn ($c) => ! $c['available']));
        $days = array_values(array_filter(array_column($certificates, 'remaining_days'), fn ($d) => $d !== null));
        $soonestCertificate = $days === [] ? null : min($days);

        $emission = self::timingSummary($sunatSeconds);
        $statuses = [
            $uncertain > 0 || $stuck > 0 ? self::CRITICAL : self::OK,
            ($byState['rechazado'] ?? 0) + ($byState['error'] ?? 0) > 0 ? self::WARNING : self::OK,
            self::grade($emission['avg_seconds'], 'sunat_seconds'),
            $missingCertificates > 0 || ($soonestCertificate !== null && $soonestCertificate < 0) ? self::CRITICAL : self::OK,
            self::grade($soonestCertificate, 'certificate_days', false),
        ];

        $messages = [];
        if ($stuck > 0) {
            $messages[] = "{$stuck} comprobante(s) sin respuesta de SUNAT hace más de {$stuckMinutes} min.";
        }
        if ($uncertain > 0) {
            $messages[] = "{$uncertain} comprobante(s) con envío incierto: recuperar el CDR antes de reenviar.";
        }
        if ($missingCertificates > 0) {
            $messages[] = "{$missingCertificates} certificado(s) no disponible(s).";
        }

        return array_filter([
            'status' => self::worst($statuses),
            'message' => implode(' ', $messages) ?: null,
            'last_24h_by_state' => $byState,
            'emission_time_sunat' => $emission,
            'emission_time_total' => self::timingSummary($totalSeconds),
            'stuck' => $stuck,
            'stuck_oldest_at' => $oldestStuck ? Carbon::parse($oldestStuck)->toAtomString() : null,
            'uncertain' => $uncertain,
            'certificates' => count($certificates),
            'certificates_missing' => $missingCertificates,
            'certificate_soonest_days' => $soonestCertificate,
        ], fn ($value) => $value !== null);
    }

    /** Promedio, p95 y máximo de una lista de segundos. */
    public static function timingSummary(array $seconds): array
    {
        if ($seconds === []) {
            return ['count' => 0, 'avg_seconds' => null, 'p95_seconds' => null, 'max_seconds' => null];
        }

        sort($seconds);
        $count = count($seconds);

        return [
            'count' => $count,
            'avg_seconds' => round(array_sum($seconds) / $count, 1),
            'p95_seconds' => $seconds[(int) max(0, ceil($count * 0.95) - 1)],
            'max_seconds' => end($seconds),
        ];
    }

    private function logErrors(): array
    {
        $since = now()->subDay();
        $laravel = self::countLogEntries(storage_path('logs/laravel.log'), $since, ['ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY']);
        $security = self::countLogEntries(storage_path('logs/security.log'), $since, ['WARNING', 'ERROR', 'CRITICAL', 'ALERT', 'EMERGENCY']);
        $errors = array_sum($laravel['by_level']);

        return array_filter([
            'status' => self::grade($errors, 'log_errors_24h'),
            'errors_24h' => $errors,
            'errors_by_level' => $laravel['by_level'],
            'last_error_at' => $laravel['last_at'],
            'security_events_24h' => array_sum($security['by_level']),
            'note' => $laravel['truncated'] ? 'Conteo sobre los últimos 2 MB del log.' : null,
        ], fn ($value) => $value !== null);
    }

    /**
     * Cuenta entradas de log por nivel desde $since leyendo solo el final del archivo.
     * Formato de Laravel: "[2026-12-04 20:15:00] production.ERROR: ...".
     */
    public static function countLogEntries(string $path, Carbon $since, array $levels, int $maxBytes = 2097152): array
    {
        $result = ['by_level' => [], 'last_at' => null, 'truncated' => false];
        if (! is_file($path) || ! is_readable($path)) {
            return $result;
        }

        $size = filesize($path);
        $handle = fopen($path, 'rb');
        if ($handle === false) {
            return $result;
        }
        if ($size > $maxBytes) {
            fseek($handle, -$maxBytes, SEEK_END);
            fgets($handle); // descarta la línea cortada
            $result['truncated'] = true;
        }

        $pattern = '/^\[(\d{4}-\d{2}-\d{2}[ T]\d{2}:\d{2}:\d{2})[^\]]*\]\s+[\w\-]+\.('.implode('|', $levels).'):/';
        $sinceTs = $since->getTimestamp();
        $tz = config('app.timezone');

        while (($line = fgets($handle)) !== false) {
            if ($line === '' || $line[0] !== '[' || ! preg_match($pattern, $line, $match)) {
                continue;
            }
            $at = Carbon::parse($match[1], $tz);
            if ($at->getTimestamp() < $sinceTs) {
                continue;
            }
            $result['by_level'][$match[2]] = ($result['by_level'][$match[2]] ?? 0) + 1;
            $result['last_at'] = $at->toAtomString();
        }
        fclose($handle);

        return $result;
    }

    private function business(): array
    {
        $today = now()->startOfDay();
        $hourAgo = now()->subHour();

        $sales = DB::table('transactions')
            ->where('type', 'sell')
            ->where('status', 'final')
            ->where('created_at', '>=', $today)
            ->selectRaw('COUNT(*) as today, SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) as last_hour', [$hourAgo])
            ->first();

        return [
            'status' => self::OK,
            'sales_today' => (int) ($sales->today ?? 0),
            'sales_last_hour' => (int) ($sales->last_hour ?? 0),
            'active_businesses' => DB::table('business')->where('is_active', 1)->count(),
        ];
    }
}
