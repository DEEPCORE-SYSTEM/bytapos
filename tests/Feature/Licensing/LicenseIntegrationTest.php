<?php

namespace Tests\Feature\Licensing;

use App\Services\Licensing\Base64Url;
use App\Services\Licensing\LicenseActivationException;
use App\Services\Licensing\LicenseManager;
use App\Services\Licensing\LicenseSigner;
use App\Services\Licensing\LicenseStateStore;
use App\Services\Licensing\LicenseStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class LicenseIntegrationTest extends TestCase
{
    protected bool $licenseSaasMode = false;

    private const SERVER = 'https://licencias.test';
    private const DOMAIN = 'pos.cliente.pe';

    /** Respuestas mutables por endpoint (Http::fake acumula stubs y gana el primero). */
    private array $responses = [];

    private array $keys;
    private LicenseSigner $signer;
    private string $statePath;

    protected function setUp(): void
    {
        parent::setUp();

        $this->keys = LicenseSigner::generateKeyPair('bx-test');
        $this->signer = new LicenseSigner('bx-test', Base64Url::decode($this->keys['secret_key']), Base64Url::decode($this->keys['public_key']));
        $this->statePath = sys_get_temp_dir().'/bytapos-lic-'.bin2hex(random_bytes(6)).'/state.json';

        config([
            'app.url' => 'https://www.'.self::DOMAIN,
            'licensing.mode' => 'local',
            'licensing.server_url' => self::SERVER,
            'licensing.public_keys' => ['bx-test' => $this->keys['public_key']],
            'licensing.dev_public_keys' => [],
            'licensing.state_path' => $this->statePath,
        ]);
        $this->rebuild();

        Http::fake(function (HttpRequest $request) {
            $endpoint = basename(parse_url($request->url(), PHP_URL_PATH));
            $response = $this->responses[$endpoint] ?? $this->responses['*'] ?? null;
            if ($response instanceof \Throwable) {
                throw $response;
            }

            return $response ?? Http::response(['error' => 'bad_response'], 500);
        });

        // Rutas de prueba detrás del grupo web real (con EnsureValidLicense).
        Route::middleware('web')->get('/__lic/read', fn () => 'read-ok');
        Route::middleware('web')->post('/__lic/write', fn () => 'write-ok');
        Route::middleware(['web', 'license.module:repair'])->get('/__lic/repair', fn () => 'repair-ok');
        Route::middleware(['web', 'license.module:manufacturing'])->get('/__lic/manufacturing', fn () => 'mfg-ok');
        Route::middleware(['web', 'license.module:ecommerce'])->get('/__lic/ecommerce', fn () => 'ecommerce-ok');
    }

    protected function tearDown(): void
    {
        $dir = dirname($this->statePath);
        foreach (glob($dir.'/{,.}*', GLOB_BRACE) ?: [] as $f) {
            if (is_file($f)) {
                unlink($f);
            }
        }
        @rmdir($dir);
        parent::tearDown();
    }

    private function rebuild(): void
    {
        foreach ([\App\Services\Licensing\LicenseKeyRing::class, \App\Services\Licensing\LicenseVerifier::class, LicenseStateStore::class, \App\Services\Licensing\LicenseServerClient::class] as $abstract) {
            $this->app->forgetInstance($abstract);
        }
        $this->app->forgetScopedInstances();
    }

    private function manager(): LicenseManager
    {
        $this->app->forgetScopedInstances();

        return app(LicenseManager::class);
    }

    private function token(array $overrides = [], ?string $installationId = null): string
    {
        $now = CarbonImmutable::now('UTC')->startOfSecond();

        return $this->signer->sign(array_merge([
            'v' => 1,
            'license_id' => 'LIC-TEST',
            'activation_id' => '11111111-1111-4111-8111-111111111111',
            'installation_id' => $installationId ?? app(LicenseStateStore::class)->installationId(),
            'domain' => self::DOMAIN,
            'modules' => ['core', 'repair'],
            'plan' => 'pro',
            'issued_at' => $now->format('Y-m-d\TH:i:s\Z'),
            'expires_at' => $now->addYear()->format('Y-m-d\TH:i:s\Z'),
            'offline_until' => $now->addDays(7)->format('Y-m-d\TH:i:s\Z'),
        ], $overrides));
    }

    private function fakeActivation(?string $token = null, array $extra = []): void
    {
        $this->responses['activate'] = Http::response(array_merge([
            'activation_id' => '11111111-1111-4111-8111-111111111111',
            'activation_secret' => 'secreto-de-activacion-largo-y-aleatorio',
            'token' => $token ?? $this->token(),
        ], $extra));
    }

    public function test_daily_refresh_is_shared_and_retries_after_failure(): void
    {
        config(['app.timezone' => 'America/Lima']);
        $this->travelTo(CarbonImmutable::parse('2026-12-14 23:59:00', 'America/Lima'));
        $this->fakeActivation();
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');
        $this->manager()->refresh(oncePerDay: true);
        Http::assertSentCount(1);

        $this->travel(2)->minutes();
        $this->assertNotNull($this->manager()->refresh(oncePerDay: true));
        $this->responses['refresh'] = Http::response(['token' => $this->token()]);
        $this->assertNull($this->manager()->refresh(oncePerDay: true));
        $this->manager()->refresh(oncePerDay: true);
        Http::assertSentCount(3);
        $this->responses['refresh'] = Http::response(['token' => $this->token()]);
        $this->manager()->refresh();
        Http::assertSentCount(4);
    }

    public function test_without_license_reads_and_writes_are_blocked(): void
    {
        $this->assertSame(LicenseStatus::MISSING, $this->manager()->status()->state);

        $this->get('/__lic/read')->assertRedirect(route('license.show'));
        $this->postJson('/__lic/write')->assertStatus(403)->assertJson(['error' => 'license_required']);
        $this->get('/login')->assertOk();
    }

    public function test_activation_stores_verified_token_and_unlocks_system(): void
    {
        $this->fakeActivation();

        $status = $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');

        $this->assertSame(LicenseStatus::ACTIVE, $status->state);
        Http::assertSent(fn (HttpRequest $r) => $r->url() === self::SERVER.'/api/v1/activate'
            && $r['domain'] === self::DOMAIN
            && $r['license_key'] === 'BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE'
            && ! str_contains($r->url(), 'BYTA'));

        $this->get('/__lic/read')->assertOk()->assertSee('read-ok');
        $this->post('/__lic/write')->assertOk();
        $this->get('/__lic/repair')->assertOk();
        $this->get('/__lic/manufacturing')->assertForbidden();
        $this->get('/__lic/ecommerce')->assertForbidden();
    }

    public function test_state_file_is_private_and_contains_no_plain_secrets(): void
    {
        $this->fakeActivation();
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');

        $this->assertSame('0600', substr(sprintf('%o', fileperms($this->statePath)), -4));
        $raw = file_get_contents($this->statePath);
        $this->assertStringNotContainsString('secreto-de-activacion', $raw);
        $this->assertStringNotContainsString('BYTA-AAAAA', $raw);
    }

    public function test_forged_or_foreign_tokens_from_server_are_rejected(): void
    {
        $other = LicenseSigner::generateKeyPair('bx-test');
        $forger = new LicenseSigner('bx-test', Base64Url::decode($other['secret_key']), Base64Url::decode($other['public_key']));
        $this->fakeActivation($forger->sign(json_decode(Base64Url::decode(explode('.', $this->token())[2]), true)));

        try {
            $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');
            $this->fail('Se esperaba rechazo');
        } catch (LicenseActivationException $e) {
            $this->assertSame('bad_token', $e->reason);
        }
        $this->assertSame(LicenseStatus::MISSING, $this->manager()->status()->state);

        // Token válido pero emitido para otra instalación.
        $this->fakeActivation($this->token([], 'inst-'.str_repeat('f', 32)));
        $this->expectException(LicenseActivationException::class);
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');
    }

    public function test_activation_id_mismatch_is_rejected(): void
    {
        $this->fakeActivation(null, ['activation_id' => '22222222-2222-4222-8222-222222222222']);

        $this->expectException(LicenseActivationException::class);
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');
    }

    public function test_server_errors_are_mapped(): void
    {
        $this->responses['activate'] = Http::response(['error' => 'activation_limit_reached'], 409);

        try {
            $this->manager()->activate('BYTA-X');
            $this->fail();
        } catch (LicenseActivationException $e) {
            $this->assertSame('activation_limit_reached', $e->reason);
            $this->assertStringContainsString('máximo', $e->getMessage());
        }
    }

    public function test_refresh_replaces_token_and_denials_restrict_writes(): void
    {
        $this->fakeActivation();
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');

        $this->responses['refresh'] = Http::response(['token' => $this->token(['modules' => ['core', 'manufacturing']])]);
        $this->assertNull($this->manager()->refresh());
        $this->assertTrue($this->manager()->hasModule('manufacturing'));
        Http::assertSent(fn (HttpRequest $r) => str_ends_with($r->url(), '/refresh') && ($r->data()['activation_secret'] ?? null) === 'secreto-de-activacion-largo-y-aleatorio');

        $this->responses['refresh'] = Http::response(['error' => 'license_revoked'], 403);
        $this->assertSame('license_revoked', $this->manager()->refresh());

        $status = $this->manager()->status();
        $this->assertSame(LicenseStatus::RESTRICTED, $status->state);
        $this->assertSame('license_revoked', $status->reason);
        $this->get('/__lic/read')->assertOk();
        $this->postJson('/__lic/write')->assertStatus(403)->assertJson(['error' => 'license_restricted']);
        $this->post('/__lic/write')->assertForbidden()->assertSee('Operación no permitida');
    }

    public function test_network_failure_keeps_working_until_offline_limit(): void
    {
        $this->fakeActivation();
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');

        $this->responses = ['*' => new \Illuminate\Http\Client\ConnectionException('down')];
        $this->assertSame('network_error', $this->manager()->refresh());
        $this->assertSame(LicenseStatus::ACTIVE, $this->manager()->status()->state);

        $this->travel(8)->days();
        $status = $this->manager()->status();
        $this->assertSame(LicenseStatus::RESTRICTED, $status->state);
        $this->assertSame('offline_grace_expired', $status->reason);
        $this->get('/__lic/read')->assertOk();
        $this->get('/__lic/repair')->assertOk(); // lectura de módulo incluido
        $this->post('/__lic/write')->assertForbidden()->assertSee('Operación no permitida');
    }

    public function test_bad_token_on_refresh_does_not_replace_valid_one(): void
    {
        $this->fakeActivation();
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');
        $before = json_decode(file_get_contents($this->statePath), true)['token'];

        $this->responses['refresh'] = Http::response(['token' => 'BYTA1.bx-test.AAAA.BBBB']);
        $this->assertSame('bad_token', $this->manager()->refresh());

        $this->assertSame($before, json_decode(file_get_contents($this->statePath), true)['token']);
        $this->assertSame(LicenseStatus::ACTIVE, $this->manager()->status()->state);
    }

    public function test_tampered_state_file_invalidates_license(): void
    {
        $this->fakeActivation();
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');

        $state = json_decode(file_get_contents($this->statePath), true);
        [$p, $kid, $payload, $sig] = explode('.', $state['token']);
        $data = json_decode(Base64Url::decode($payload), true);
        $data['modules'][] = 'manufacturing';
        $state['token'] = implode('.', [$p, $kid, Base64Url::encode(json_encode($data, JSON_UNESCAPED_SLASHES)), $sig]);
        file_put_contents($this->statePath, json_encode($state));

        $this->assertSame(LicenseStatus::INVALID, $this->manager()->status()->state);
        $this->get('/__lic/read')->assertRedirect(route('license.show'));
    }

    public function test_domain_comes_from_app_url_not_request_host(): void
    {
        $this->fakeActivation();
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');

        $this->get('http://otro-dominio.pe/__lic/read')->assertOk();

        config(['app.url' => 'https://otro-cliente.pe']);
        $this->rebuild();
        $this->assertSame('domain_mismatch', $this->manager()->status()->reason);
    }

    public function test_clock_rollback_after_high_water_restricts(): void
    {
        $this->fakeActivation();
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');

        $this->travel(3)->days();
        $this->manager()->status(); // avanza la marca de reloj
        $this->travelBack();
        $this->travel(-1)->days();

        $this->assertSame('clock_invalid', $this->manager()->status()->reason);
    }

    public function test_saas_mode_requires_signed_saas_license(): void
    {
        config(['licensing.mode' => 'saas']);
        $this->rebuild();
        // Solo la variable de entorno no basta.
        $this->assertFalse($this->manager()->isSaas());
        $this->assertSame(LicenseStatus::MISSING, $this->manager()->status()->state);

        // Licencia normal (plan pro) en modo saas: se comporta como local.
        $this->fakeActivation();
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');
        $this->assertSame(LicenseStatus::ACTIVE, $this->manager()->status()->state);

        // Licencia firmada con plan saas: modo SaaS.
        $this->fakeActivation($this->token(['plan' => 'saas']));
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');
        $this->assertTrue($this->manager()->isSaas());
        $this->assertTrue($this->manager()->hasModule('manufacturing'));

        // Licencia saas pero modo local: no activa SaaS.
        config(['licensing.mode' => 'local']);
        $this->rebuild();
        $this->assertSame(LicenseStatus::ACTIVE, $this->manager()->status()->state);
    }

    public function test_activation_without_trusted_keys_does_not_contact_server(): void
    {
        config(['licensing.public_keys' => []]);
        $this->rebuild();

        try {
            $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');
            $this->fail();
        } catch (LicenseActivationException $e) {
            $this->assertSame('no_trusted_keys', $e->reason);
        }
        Http::assertNothingSent();
    }

    public function test_server_5xx_or_off_contract_errors_are_not_denials(): void
    {
        $this->fakeActivation();
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');

        $this->responses['refresh'] = Http::response(['error' => 'license_revoked'], 503);
        $this->assertSame('server_unavailable', $this->manager()->refresh());
        $this->assertSame(LicenseStatus::ACTIVE, $this->manager()->status()->state);

        $this->responses['refresh'] = Http::response(['error' => 'license_revoked'], 409);
        $this->assertSame('bad_response', $this->manager()->refresh());
        $this->assertSame(LicenseStatus::ACTIVE, $this->manager()->status()->state);

        $this->responses['refresh'] = Http::response(str_repeat('x', 70000), 403);
        $this->assertSame('bad_response', $this->manager()->refresh());
        $this->assertSame(LicenseStatus::ACTIVE, $this->manager()->status()->state);
    }

    public function test_deactivate_requires_explicit_confirmation(): void
    {
        $this->fakeActivation();
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');

        $this->responses['deactivate'] = Http::response([]);
        $this->assertSame('bad_response', $this->manager()->deactivate());
        $this->assertNotNull(app(LicenseStateStore::class)->read()['token']);
    }

    public function test_high_water_is_not_rewritten_on_every_restricted_request(): void
    {
        $this->fakeActivation();
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');
        $this->travel(8)->days();

        $this->manager()->status();
        $first = filemtime($this->statePath).json_decode(file_get_contents($this->statePath), true)['high_water_mark'];
        clearstatcache();
        $this->manager()->status();
        $this->manager()->status();
        $this->assertSame($first, filemtime($this->statePath).json_decode(file_get_contents($this->statePath), true)['high_water_mark']);
    }

    public function test_dev_keys_only_trusted_in_local_and_testing(): void
    {
        $prod = LicenseSigner::generateKeyPair('bx-prod');
        $prodSigner = new LicenseSigner('bx-prod', Base64Url::decode($prod['secret_key']), Base64Url::decode($prod['public_key']));
        config(['licensing.public_keys' => ['bx-prod' => $prod['public_key']], 'licensing.dev_public_keys' => ['bx-test' => $this->keys['public_key']]]);

        foreach (['testing' => true, 'local' => true, 'live' => false, 'production' => false, 'staging' => false] as $env => $devTrusted) {
            $this->app['env'] = $env;
            $this->rebuild();

            // Token de desarrollo (bx-test).
            $this->fakeActivation();
            try {
                $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');
                $this->assertTrue($devTrusted, "clave dev aceptada en $env");
            } catch (LicenseActivationException $e) {
                $this->assertFalse($devTrusted, "clave dev rechazada en $env");
                $this->assertSame('bad_token', $e->reason);
            }

            // Token de producción (bx-prod): aceptado siempre.
            $payload = json_decode(Base64Url::decode(explode('.', $this->token())[2]), true);
            $this->fakeActivation($prodSigner->sign($payload));
            $this->assertSame(LicenseStatus::ACTIVE, $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE')->state, "clave prod en $env");
        }
        $this->app['env'] = 'testing';
    }

    public function test_legal_pages_are_public_without_license(): void
    {
        $this->get('/terminos')->assertOk();
    }

    public function test_unreadable_secret_is_reported_not_silently_ignored(): void
    {
        $this->fakeActivation();
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');
        app(LicenseStateStore::class)->update(['activation_secret' => 'cifrado-con-otra-app-key']);

        $this->assertSame('secret_unreadable', $this->manager()->refresh());
        $this->assertSame('secret_unreadable', $this->manager()->deactivate());
        $this->assertNotNull(app(LicenseStateStore::class)->read()['token']);
        Http::assertSentCount(1); // solo la activación
    }

    public function test_restricted_mode_blocks_get_routes_with_side_effects(): void
    {
        $this->fakeActivation();
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');
        $this->responses['refresh'] = Http::response(['error' => 'license_revoked'], 403);
        $this->manager()->refresh();

        Route::middleware('web')->get('/sells/duplicate/{id}', fn () => 'dup');
        Route::middleware('web')->get('/subscription/{id}/confirm', fn () => 'sub');
        $this->get('/sells/duplicate/1')->assertForbidden()->assertSee('revocada');
        $this->call('HEAD', '/sells/duplicate/1')->assertForbidden();
        $this->get('/subscription/5/confirm')->assertForbidden();
        $this->get('/__lic/read')->assertOk();
    }

    public function test_middleware_is_global_and_covers_routes_outside_groups(): void
    {
        Route::get('/__lic/no-group', fn () => 'sin-grupo');
        Route::post('/connector/api/__lic', fn () => 'connector');

        $this->get('/__lic/no-group')->assertRedirect(route('license.show'));
        $this->post('/connector/api/__lic')->assertStatus(403)->assertJson(['error' => 'license_required']);
        $this->assertContains(\App\Http\Middleware\EnsureValidLicense::class, (fn () => $this->middleware)->call(app(\Illuminate\Contracts\Http\Kernel::class)));
    }

    public function test_license_key_is_redacted_from_access_audit_and_flash(): void
    {
        $this->assertSame('***REDACTED***', \App\Utils\SecurityUtil::redactSensitiveData(['license_key' => 'BYTA-SECRETO'])['license_key']);
        $handler = app(\App\Exceptions\Handler::class);
        $this->assertContains('license_key', (fn () => $this->dontFlash)->call($handler));
    }

    public function test_deactivate_clears_credentials_but_keeps_installation_id(): void
    {
        $this->fakeActivation();
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');
        $installation = app(LicenseStateStore::class)->installationId();

        $this->responses['deactivate'] = Http::response(['status' => 'deactivated']);
        $this->assertNull($this->manager()->deactivate());

        $state = app(LicenseStateStore::class)->read();
        $this->assertNull($state['token']);
        $this->assertNull($state['activation_secret']);
        $this->assertSame($installation, $state['installation_id']);
    }

    public function test_deactivate_keeps_credentials_when_server_unreachable(): void
    {
        $this->fakeActivation();
        $this->manager()->activate('BYTA-AAAAA-BBBBB-CCCCC-DDDDD-EEEEE');

        $this->responses = ['*' => new \Illuminate\Http\Client\ConnectionException('down')];
        $this->assertSame('network_error', $this->manager()->deactivate());
        $this->assertNotNull(app(LicenseStateStore::class)->read()['token']);
    }

    public function test_insecure_server_url_is_refused(): void
    {
        config(['licensing.server_url' => 'http://licencias.bytahex.com']);
        $this->rebuild();

        $this->expectException(\RuntimeException::class);
        $this->manager()->activate('BYTA-X');
    }

    public function test_license_page_requires_admin(): void
    {
        $this->get(route('license.show'))->assertRedirect();
        $this->post(route('license.activate'), ['license_key' => 'x'])->assertRedirect();
    }
}
