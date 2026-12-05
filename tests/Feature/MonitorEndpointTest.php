<?php

namespace Tests\Feature;

use App\Services\Licensing\LicenseManager;
use App\Services\Licensing\LicenseStatus;
use App\Services\Monitoring\RequestMetrics;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class MonitorEndpointTest extends TestCase
{
    private const TOKEN = 'token-de-prueba-0123456789abcdef';

    protected function setUp(): void
    {
        parent::setUp();

        // El límite de peticiones usa el Redis real y se agotaría al repetir la suite.
        $this->withoutMiddleware(\Illuminate\Routing\Middleware\ThrottleRequests::class);

        config([
            'monitor.token' => self::TOKEN,
            'monitor.allowed_ips' => [],
            'monitor.status_cache_seconds' => 0,
            'monitor.requests.enabled' => false,
            'cache.default' => 'array',
        ]);
    }

    private function auth(): array
    {
        return ['Authorization' => 'Bearer '.self::TOKEN, 'Accept' => 'application/json'];
    }

    public function test_endpoint_is_disabled_without_configured_token(): void
    {
        config(['monitor.token' => null]);

        $this->get('/api/monitor/ping', $this->auth())->assertNotFound();
        $this->get('/api/monitor/status', $this->auth())->assertNotFound();
    }

    public function test_rejects_missing_or_wrong_token(): void
    {
        $this->getJson('/api/monitor/ping')->assertStatus(401);
        $this->get('/api/monitor/ping', ['Authorization' => 'Bearer otro', 'Accept' => 'application/json'])->assertStatus(401);
    }

    public function test_rejects_ip_outside_allowlist(): void
    {
        config(['monitor.allowed_ips' => ['10.9.9.9']]);

        $this->get('/api/monitor/ping', $this->auth())->assertStatus(403);
    }

    public function test_allows_ip_in_allowlist(): void
    {
        config(['monitor.allowed_ips' => ['127.0.0.1']]);

        $this->get('/api/monitor/ping', $this->auth())->assertOk();
    }

    public function test_ping_reports_database(): void
    {
        $this->get('/api/monitor/ping', $this->auth())
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertJsonStructure(['status', 'database_ms', 'time'])
            ->assertJsonPath('status', 'ok');
    }

    public function test_ping_returns_503_when_database_is_down(): void
    {
        config([
            'database.connections.monitor_broken' => [
                'driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 1,
                'database' => 'x', 'username' => 'x', 'password' => 'x',
                'options' => [\PDO::ATTR_TIMEOUT => 1],
            ],
            'database.default' => 'monitor_broken',
        ]);

        $this->get('/api/monitor/ping', $this->auth())
            ->assertStatus(503)
            ->assertJsonPath('status', 'critical');
    }

    public function test_status_returns_every_check(): void
    {
        $response = $this->get('/api/monitor/status', $this->auth());

        // En la base de pruebas faltan tablas (transactions): "business" queda en critical → 503.
        $this->assertContains($response->status(), [200, 503]);
        $response->assertJsonStructure([
            'status', 'generated_at', 'duration_ms',
            'checks' => [
                'app', 'database', 'cache', 'requests', 'queue', 'storage', 'scheduler',
                'tasks', 'backups', 'license', 'sunat', 'errors', 'business',
            ],
        ]);

        foreach ($response->json('checks') as $name => $check) {
            $this->assertContains($check['status'], ['ok', 'warning', 'critical', 'skipped'], "Estado inválido en {$name}");
        }
        $this->assertSame($response->json('status') === 'critical' ? 503 : 200, $response->status());
    }

    public function test_status_does_not_leak_sensitive_data(): void
    {
        config(['database.connections.sqlite.password' => 'clave-secreta-db']);

        $body = $this->get('/api/monitor/status', $this->auth())->getContent();

        $this->assertStringNotContainsString(base_path(), $body);
        $this->assertStringNotContainsString(self::TOKEN, $body);
        $this->assertStringNotContainsString('clave-secreta-db', $body);
        $this->assertStringNotContainsString((string) config('app.key'), $body);
    }

    public function test_works_even_when_license_is_invalid(): void
    {
        $this->app->scoped(LicenseManager::class, fn () => new class extends LicenseManager
        {
            public function __construct() {}

            public function status(bool $fresh = false): LicenseStatus
            {
                return new LicenseStatus(LicenseStatus::INVALID, 'tampered');
            }

            public function diagnostics(): array
            {
                return ['mode' => 'local', 'state' => LicenseStatus::INVALID, 'reason' => 'tampered'];
            }
        });
        $this->app->forgetScopedInstances();

        $this->get('/api/monitor/ping', $this->auth())->assertOk();
        $this->get('/api/monitor/status', $this->auth())
            ->assertJsonPath('checks.license.status', 'critical')
            ->assertJsonPath('checks.license.state', 'invalid');
    }

    public function test_request_metrics_are_recorded_in_redis(): void
    {
        try {
            config(['cache.default' => 'redis', 'cache.prefix' => 'bytapos_test_monitor_'.bin2hex(random_bytes(4)).':']);
            Cache::forgetDriver('redis');
            Cache::store('redis')->put('monitor:test:probe', 1, 5);
        } catch (\Throwable) {
            $this->markTestSkipped('Redis no disponible.');
        }

        config(['monitor.requests.enabled' => true, 'monitor.requests.slow_ms' => 0]);
        Route::get('/__monitor/sample', fn () => 'ok');

        $this->get('/__monitor/sample')->assertOk();
        $this->get('/__monitor/sample')->assertOk();

        $metrics = new RequestMetrics;
        $summary = $metrics->summary(2);

        $this->assertGreaterThanOrEqual(2, $summary['requests']);
        $this->assertNotNull($summary['avg_ms']);
        $this->assertSame('GET /__monitor/sample', $metrics->slowest(1)[0]['route']);
        $this->assertSame([], $metrics->hung(), 'Las peticiones terminadas no deben quedar en curso.');

        // Limpieza de las llaves de prueba.
        $store = Cache::store('redis')->getStore();
        $prefix = $store->getPrefix();
        $keys = [$prefix.'monitor:req:inflight', $prefix.'monitor:req:slow', $prefix.'monitor:test:probe'];
        for ($i = 0; $i < 3; $i++) {
            $keys[] = $prefix.'monitor:req:'.date('YmdHi', time() - $i * 60);
        }
        $store->connection()->del(...$keys);
    }
}
