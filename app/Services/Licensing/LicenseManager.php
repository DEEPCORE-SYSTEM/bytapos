<?php

namespace App\Services\Licensing;

use Carbon\CarbonImmutable;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * Punto único de verdad sobre la licencia Bytahex de esta instalación.
 *
 * - El dominio se toma de APP_URL (configuración propia), nunca de la petición.
 * - Todo token recibido del servidor se verifica localmente ANTES de guardarse.
 * - Modo SaaS: requiere BYTAHEX_LICENSE_MODE=saas Y una licencia firmada con
 *   plan "saas" (emitida por Bytahex para su propia infraestructura). Sin esa
 *   licencia, la instalación se comporta como local.
 * - Las negaciones explícitas del servidor (revocada, suspendida, vencida,
 *   activación liberada) se aplican de inmediato como modo restringido.
 * - Un fallo de red o del servidor conserva el token hasta su offline_until.
 */
class LicenseManager
{
    public const SAAS_PLAN = 'saas';

    /** Errores del servidor que significan "esta instalación ya no está autorizada". */
    public const DENIALS = ['license_revoked', 'license_suspended', 'license_expired', 'activation_inactive', 'invalid_credentials', 'installation_mismatch', 'domain_mismatch'];

    private ?LicenseStatus $memo = null;

    public function __construct(
        private readonly LicenseVerifier $verifier,
        private readonly LicenseStateStore $store,
        private readonly LicenseServerClient $client,
        private readonly string $mode,
        private readonly string $appUrl,
        private readonly int $highWaterInterval = 3600,
        private readonly ?LicenseKeyRing $keyRing = null,
    ) {}

    public function isSaas(): bool
    {
        return $this->status()->isSaas();
    }

    public function status(bool $fresh = false): LicenseStatus
    {
        if ($this->memo !== null && ! $fresh) {
            return $this->memo;
        }

        return $this->memo = $this->evaluate();
    }

    /**
     * Habilitación de un módulo. En SaaS la decide la suscripción (Superadmin).
     */
    public function hasModule(string $module): bool
    {
        $status = $this->status();

        return $status->isSaas() || ($status->state === LicenseStatus::ACTIVE && (bool) $status->evaluation?->allowsModule($module));
    }

    public function domain(): string
    {
        return DomainNormalizer::normalize($this->appUrl);
    }

    public function installationId(): string
    {
        return $this->store->installationId();
    }

    /**
     * Activa esta instalación con la clave entregada por Bytahex.
     *
     * @throws LicenseActivationException
     */
    public function activate(#[\SensitiveParameter] string $licenseKey): LicenseStatus
    {
        if ($this->keyRing?->isEmpty()) {
            // Sin claves públicas no podríamos verificar el token: no se consume un cupo en vano.
            throw new LicenseActivationException('no_trusted_keys');
        }

        $installationId = $this->installationId();
        try {
            $domain = $this->domain();
        } catch (LicenseException) {
            throw new LicenseActivationException('invalid_request');
        }

        $this->store->lockOperation(function () use ($licenseKey, $installationId, $domain) {
            $res = $this->client->post('activate', [
                'license_key' => trim($licenseKey),
                'installation_id' => $installationId,
                'domain' => $domain,
            ]);

            if (! $res['ok']) {
                throw new LicenseActivationException($res['error'] ?? LicenseServerClient::BAD_RESPONSE);
            }

            $token = $res['data']['token'] ?? null;
            $activationId = $res['data']['activation_id'] ?? null;
            $secret = $res['data']['activation_secret'] ?? null;
            if (! is_string($token) || ! is_string($activationId) || ! is_string($secret) || $secret === '' || strlen($secret) > 128) {
                throw new LicenseActivationException(LicenseServerClient::BAD_RESPONSE);
            }

            try {
                $evaluation = $this->verifier->verify($token, $installationId, $domain, $this->now());
            } catch (LicenseException) {
                throw new LicenseActivationException('bad_token');
            }
            if (! hash_equals($evaluation->license->activationId, $activationId)) {
                throw new LicenseActivationException(LicenseServerClient::BAD_RESPONSE);
            }

            $encrypted = $this->store->encryptSecret($secret);
            $this->store->mutate(fn (array $state) => [
                'token' => $token,
                'activation_id' => $activationId,
                'activation_secret' => $encrypted,
                'high_water_mark' => $this->maxTime($state['high_water_mark'], $this->nowString()),
                'last_refresh_at' => $this->nowString(),
                'last_refresh_error' => null,
                'server_denial' => null,
            ]);

            Log::info('Licencia Bytahex activada', ['license_id' => $evaluation->license->licenseId, 'domain' => $domain]);
        });

        return $this->status(true);
    }

    /**
     * Renovación (tarea diaria). Devuelve el error o null si renovó.
     */
    public function refresh(): ?string
    {
        $result = $this->store->lockOperation(function () {
            $state = $this->store->read();
            if ($state['activation_id'] === null) {
                return 'not_activated';
            }

            $secret = $this->store->decryptSecret($state['activation_secret']);
            if (! is_string($secret)) {
                $this->store->update(['last_refresh_error' => 'secret_unreadable']);
                Log::error('Licencia Bytahex: no se puede descifrar la credencial de activación (¿cambió APP_KEY?). Reactive con la clave de licencia.');

                return 'secret_unreadable';
            }

            $installationId = $this->installationId();
            $domain = $this->domain();

            $res = $this->client->post('refresh', [
                'activation_id' => $state['activation_id'],
                'activation_secret' => $secret,
                'installation_id' => $installationId,
                'domain' => $domain,
            ]);

            if ($res['ok']) {
                $token = $res['data']['token'] ?? null;
                try {
                    if (! is_string($token)) {
                        throw new LicenseException(LicenseException::MALFORMED);
                    }
                    $evaluation = $this->verifier->verify($token, $installationId, $domain, $this->now());
                    if (! hash_equals((string) $state['activation_id'], $evaluation->license->activationId)) {
                        throw new LicenseException(LicenseException::INVALID_PAYLOAD);
                    }
                } catch (LicenseException $e) {
                    // Respuesta "exitosa" con token inválido: no se reemplaza el token vigente.
                    $this->store->update(['last_refresh_error' => 'bad_token']);

                    return 'bad_token';
                }

                $this->store->mutate(fn (array $current) => [
                    'token' => $token,
                    'last_refresh_at' => $this->nowString(),
                    'high_water_mark' => $this->maxTime($current['high_water_mark'], $this->nowString()),
                    'last_refresh_error' => null,
                    'server_denial' => null,
                ]);

                return null;
            }

            $error = $res['error'] ?? LicenseServerClient::BAD_RESPONSE;
            $changes = ['last_refresh_error' => $error];
            if (in_array($error, self::DENIALS, true)) {
                $changes['server_denial'] = $error;
                Log::warning('Licencia Bytahex denegada por el servidor', ['reason' => $error]);
            }
            $this->store->update($changes);

            return $error;
        });

        $this->memo = null;

        return $result;
    }

    /**
     * Libera esta instalación en el servidor (para migrar a otro dominio/servidor).
     * Solo se borra el estado local si el servidor confirma la liberación.
     */
    public function deactivate(): ?string
    {
        $result = $this->store->lockOperation(function () {
            $state = $this->store->read();
            if ($state['activation_id'] === null) {
                return 'not_activated';
            }

            $secret = $this->store->decryptSecret($state['activation_secret']);
            if (! is_string($secret)) {
                return 'secret_unreadable';
            }

            $res = $this->client->post('deactivate', ['activation_id' => $state['activation_id'], 'activation_secret' => $secret]);
            if (! $res['ok']) {
                return $res['error'] ?? LicenseServerClient::BAD_RESPONSE;
            }
            if (($res['data']['status'] ?? null) !== 'deactivated') {
                // Solo una confirmación explícita del contrato borra las credenciales.
                return LicenseServerClient::BAD_RESPONSE;
            }

            $this->store->update([
                'token' => null, 'activation_id' => null, 'activation_secret' => null,
                'last_refresh_error' => null, 'server_denial' => null,
            ]);

            return null;
        });

        $this->memo = null;

        return $result;
    }

    /**
     * @return array<string, string|null> datos de diagnóstico sin secretos
     */
    public function diagnostics(): array
    {
        $state = $this->store->read();
        $status = $this->status(true);
        $license = $status->payload();

        return [
            'mode' => $status->isSaas() ? 'saas' : 'local',
            'state' => $status->state,
            'reason' => $status->reason,
            'domain' => $this->safe(fn () => $this->domain()),
            'installation_id' => $state['installation_id'],
            'license_id' => $license?->licenseId,
            'plan' => $license?->plan,
            'modules' => $license ? implode(', ', $license->modules) : null,
            'expires_at' => $license?->expiresAt->format(DATE_ATOM),
            'offline_until' => $license?->offlineUntil->format(DATE_ATOM),
            'last_refresh_at' => $state['last_refresh_at'],
            'last_refresh_error' => $state['last_refresh_error'],
            'trusted_keys' => $this->keyRing?->isEmpty() ? 'ninguna (actualice BytaPOS)' : 'ok',
        ];
    }

    private function evaluate(): LicenseStatus
    {
        $state = $this->store->read();
        if ($state['token'] === null) {
            return new LicenseStatus(LicenseStatus::MISSING);
        }

        $now = $this->now();
        $highWater = $this->parseTime($state['high_water_mark']);

        try {
            $evaluation = $this->verifier->verify($state['token'], (string) $state['installation_id'], $this->domain(), $now, $highWater);
        } catch (LicenseException $e) {
            return new LicenseStatus(LicenseStatus::INVALID, $e->reason());
        }

        $this->advanceHighWater($highWater, $now, ! $evaluation->isActive());

        if ($state['server_denial'] !== null) {
            return new LicenseStatus(LicenseStatus::RESTRICTED, $state['server_denial'], $evaluation);
        }

        if (! $evaluation->isActive()) {
            return new LicenseStatus(LicenseStatus::RESTRICTED, $evaluation->reason, $evaluation);
        }

        $saas = $this->mode === 'saas' && $evaluation->license->plan === self::SAAS_PLAN;

        return new LicenseStatus($saas ? LicenseStatus::SAAS : LicenseStatus::ACTIVE, null, $evaluation);
    }

    /**
     * Avanza la marca de reloj (bajo bloqueo, tomando el máximo). Se escribe como
     * máximo cada $highWaterInterval segundos, salvo al pasar a restringido: ese
     * instante se persiste siempre para que un retroceso no reactive la licencia.
     */
    private function advanceHighWater(?DateTimeImmutable $highWater, DateTimeImmutable $now, bool $force): void
    {
        if (! $this->highWaterDue($highWater, $now, $force)) {
            return;
        }

        try {
            $this->store->mutate(function (array $state) use ($now, $force) {
                if (! $this->highWaterDue($this->parseTime($state['high_water_mark']), $now, $force)) {
                    return null;
                }

                return ['high_water_mark' => $now->format(DATE_ATOM)];
            });
        } catch (RuntimeException) {
            Log::warning('No se pudo actualizar la marca de reloj de la licencia');
        }
    }

    /**
     * Precisión de segundos (la persistida). Normal: cada $highWaterInterval.
     * En estado restringido: como máximo una vez por minuto, para que un
     * retroceso del reloj no devuelva la licencia a activa.
     */
    private function highWaterDue(?DateTimeImmutable $stored, DateTimeImmutable $now, bool $force): bool
    {
        if ($stored === null) {
            return true;
        }

        $elapsed = $now->getTimestamp() - $stored->getTimestamp();

        return $elapsed >= ($force ? 60 : $this->highWaterInterval);
    }

    private function now(): DateTimeImmutable
    {
        return CarbonImmutable::now('UTC')->toDateTimeImmutable();
    }

    private function nowString(): string
    {
        return $this->now()->format(DATE_ATOM);
    }

    private function parseTime(?string $value): ?DateTimeImmutable
    {
        if ($value === null) {
            return null;
        }
        $parsed = DateTimeImmutable::createFromFormat(DATE_ATOM, $value, new DateTimeZone('UTC'));

        return $parsed === false ? null : $parsed;
    }

    private function maxTime(?string $a, string $b): string
    {
        $pa = $this->parseTime($a);
        $pb = $this->parseTime($b);

        return ($pa !== null && $pb !== null && $pa > $pb) ? (string) $a : $b;
    }

    private function safe(callable $fn): ?string
    {
        try {
            return $fn();
        } catch (\Throwable) {
            return null;
        }
    }
}
