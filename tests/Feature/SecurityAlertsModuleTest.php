<?php

namespace Tests\Feature;

use App\Utils\ModuleUtil;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Crypt;
use Mockery;
use Modules\SecurityAlerts\Services\SecurityEventRecorder;
use Tests\TestCase;

class SecurityAlertsModuleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $migration = require base_path('Modules/SecurityAlerts/Database/Migrations/2026_11_06_000001_create_security_alert_tables.php');
        $migration->up();
        $receiptsMigration = require base_path('Modules/SecurityAlerts/Database/Migrations/2026_11_06_000002_create_security_alert_receipts.php');
        $receiptsMigration->up();
        $module = Mockery::mock(ModuleUtil::class);
        $module->shouldReceive('isModuleInstalled')->with('SecurityAlerts')->andReturn(true);
        $module->shouldReceive('hasBusinessSubscriptionPermission')->andReturn(true);
        $this->app->instance(ModuleUtil::class, $module);
        DB::table('security_alert_settings')->insert([
            'business_id' => 7, 'enabled' => true, 'events' => json_encode(['sale_deleted']),
            'whatsapp_enabled' => true, 'whatsapp_recipient' => '51999999999', 'phone_number_id' => '123',
            'access_token' => Crypt::encryptString('test-token'), 'template_name' => 'security_alert',
            'template_language' => 'es', 'api_version' => 'v24.0', 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function test_rolled_back_sale_does_not_leave_an_alert(): void
    {
        DB::beginTransaction();
        app(SecurityEventRecorder::class)->record(7, 'sale_deleted', ['venta' => '123'], 2);
        $this->assertSame(1, DB::table('security_alert_deliveries')->count());
        DB::rollBack();
        $this->assertSame(0, DB::table('security_alert_events')->count());
        $this->assertSame(0, DB::table('security_alert_deliveries')->count());
    }

    public function test_sending_uses_meta_template_and_tracks_acceptance(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200)]);
        app(SecurityEventRecorder::class)->record(7, 'sale_deleted', ['venta' => '123'], 2);
        $this->artisan('security-alerts:send')->assertExitCode(0);
        $this->assertDatabaseHas('security_alert_deliveries', ['status' => 'sent', 'provider_id' => 'wamid.test']);
        Http::assertSent(fn ($request) => $request->hasHeader('Authorization', 'Bearer test-token') && $request['template']['name'] === 'security_alert');
    }

    public function test_changed_recipient_cancels_pending_delivery(): void
    {
        Http::fake();
        app(SecurityEventRecorder::class)->record(7, 'sale_deleted', ['venta' => '123'], 2);
        DB::table('security_alert_settings')->where('business_id', 7)->update(['whatsapp_recipient' => '51988888888']);
        $this->artisan('security-alerts:send')->assertExitCode(0);
        $this->assertDatabaseHas('security_alert_deliveries', ['status' => 'cancelled']);
        Http::assertNothingSent();
    }

    public function test_provider_failure_does_not_mark_the_message_as_sent(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['message' => 'rejected']], 400)]);
        app(SecurityEventRecorder::class)->record(7, 'sale_deleted', ['venta' => '123'], 2);
        $this->artisan('security-alerts:send')->assertExitCode(0);
        $this->assertDatabaseHas('security_alert_deliveries', ['status' => 'failed', 'provider_id' => null]);
    }

    public function test_meta_rate_limit_schedules_a_retry(): void
    {
        Http::fake(['graph.facebook.com/*' => Http::response([], 429)]);
        app(SecurityEventRecorder::class)->record(7, 'sale_deleted', ['venta' => '123'], 2);
        $this->artisan('security-alerts:send')->assertExitCode(0);
        $this->assertDatabaseHas('security_alert_deliveries', ['status' => 'pending', 'attempts' => 1]);
    }

    public function test_signed_receipt_updates_only_matching_message(): void
    {
        config(['securityalerts.meta_app_secret' => 'secret']);
        Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.test']]], 200)]);
        app(SecurityEventRecorder::class)->record(7, 'sale_deleted', ['venta' => '123'], 2);
        $this->artisan('security-alerts:send')->assertExitCode(0);
        $payload = json_encode(['entry' => [['changes' => [['value' => ['statuses' => [['id' => 'wamid.test', 'status' => 'delivered', 'timestamp' => '1234567890']]]]]]]]);
        $this->call('POST', '/security-alerts/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256='.hash_hmac('sha256', $payload, 'secret')], $payload)->assertOk();
        $this->assertDatabaseHas('security_alert_deliveries', ['provider_id' => 'wamid.test', 'status' => 'delivered']);
        $this->call('POST', '/security-alerts/webhook', [], [], [], ['CONTENT_TYPE' => 'application/json', 'HTTP_X_HUB_SIGNATURE_256' => 'sha256=invalid'], $payload)->assertForbidden();
    }
}
