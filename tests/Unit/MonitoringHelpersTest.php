<?php

namespace Tests\Unit;

use App\Services\Monitoring\HealthCheckService;
use App\Services\Monitoring\RequestMetrics;
use App\Services\Monitoring\ScheduledTaskMonitor;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\EventMutex;
use Illuminate\Console\Scheduling\Event as SchedulingEvent;
use Tests\TestCase;

class MonitoringHelpersTest extends TestCase
{
    public function test_bucket_and_percentile(): void
    {
        $this->assertSame(0, RequestMetrics::bucketFor(50));
        $this->assertSame(3, RequestMetrics::bucketFor(1000));
        $this->assertSame(7, RequestMetrics::bucketFor(20000));

        // 90 rápidas (≤100 ms) y 10 lentas (≤2000 ms): p95 cae en el tramo de 2000.
        $buckets = [90, 0, 0, 0, 10, 0, 0, 0];
        $this->assertSame(2000, RequestMetrics::percentileFromBuckets($buckets, 0.95));
        $this->assertSame(100, RequestMetrics::percentileFromBuckets($buckets, 0.5));
        $this->assertNull(RequestMetrics::percentileFromBuckets(array_fill(0, 8, 0), 0.95));
        $this->assertSame('>10000', RequestMetrics::percentileFromBuckets([0, 0, 0, 0, 0, 0, 0, 5], 0.95));
    }

    public function test_summarize(): void
    {
        $summary = RequestMetrics::summarize(['count' => 10, 'sum_ms' => 3000, 'status_5xx' => 1, 'buckets' => [5, 5, 0, 0, 0, 0, 0, 0]], 5);

        $this->assertSame(10, $summary['requests']);
        $this->assertSame(2.0, $summary['per_minute']);
        $this->assertSame(300, $summary['avg_ms']);
        $this->assertSame(10.0, $summary['errors_5xx_percent']);
    }

    public function test_sanitize_path_hides_ids_and_tokens(): void
    {
        $this->assertSame('/sells/{id}/edit', RequestMetrics::sanitizePath('sells/123/edit'));
        $this->assertSame('/invoice/{token}', RequestMetrics::sanitizePath('invoice/'.str_repeat('a1B2', 16)));
        $this->assertSame('/products', RequestMetrics::sanitizePath('products'));
    }

    public function test_worst_and_grade(): void
    {
        $this->assertSame('critical', HealthCheckService::worst(['ok', 'critical', 'warning']));
        $this->assertSame('ok', HealthCheckService::worst(['ok', 'skipped']));

        config(['monitor.thresholds.disk_free_percent' => ['warning' => 15, 'critical' => 5]]);
        $this->assertSame('ok', HealthCheckService::grade(50, 'disk_free_percent', false));
        $this->assertSame('warning', HealthCheckService::grade(10, 'disk_free_percent', false));
        $this->assertSame('critical', HealthCheckService::grade(3, 'disk_free_percent', false));
        $this->assertSame('ok', HealthCheckService::grade(null, 'disk_free_percent', false));
    }

    public function test_timing_summary(): void
    {
        $summary = HealthCheckService::timingSummary([2, 4, 6, 8, 30]);

        $this->assertSame(5, $summary['count']);
        $this->assertSame(10.0, $summary['avg_seconds']);
        $this->assertSame(30, $summary['p95_seconds']);
        $this->assertSame(30, $summary['max_seconds']);
        $this->assertNull(HealthCheckService::timingSummary([])['avg_seconds']);
    }

    public function test_count_log_entries_only_last_24_hours(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-04 12:00:00', config('app.timezone')));
        $path = tempnam(sys_get_temp_dir(), 'log');
        file_put_contents($path, implode("\n", [
            '[2026-12-02 10:00:00] production.ERROR: viejo',
            '[2026-12-04 09:00:00] production.ERROR: reciente',
            '#0 /ruta/stack trace',
            '[2026-12-04 10:00:00] production.INFO: informativo',
            '[2026-12-04 11:00:00] production.CRITICAL: grave',
        ])."\n");

        $result = HealthCheckService::countLogEntries($path, now()->subDay(), ['ERROR', 'CRITICAL']);
        unlink($path);
        Carbon::setTestNow();

        $this->assertSame(['ERROR' => 1, 'CRITICAL' => 1], $result['by_level']);
        $this->assertStringStartsWith('2026-12-04T11:00:00', $result['last_at']);
    }

    public function test_task_name_strips_server_paths(): void
    {
        $event = new SchedulingEvent($this->createMock(EventMutex::class), "'/usr/bin/php8.4' 'artisan' backup:run --only-db");

        $this->assertSame('backup:run --only-db', ScheduledTaskMonitor::taskName($event));
    }
}
