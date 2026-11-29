<?php

namespace App\Services\Licensing;

use DateInterval;
use DateTimeImmutable;
use JsonException;

/**
 * Verifica licencias v1. Orden de comprobación:
 *  1. tamaño y estructura del token;
 *  2. kid conocido y firma Ed25519 sobre los bytes exactos recibidos;
 *  3. recién entonces se decodifica y valida el JSON;
 *  4. vínculo con installation_id y dominio de esta instalación;
 *  5. evaluación temporal → Active o Restricted.
 *
 * Los pasos 1–4 lanzan LicenseException (licencia inválida = sin licencia).
 * El paso 5 nunca lanza: una licencia auténtica vencida sigue identificando
 * al cliente, pero queda en modo restringido.
 */
final class LicenseVerifier
{
    public function __construct(
        private readonly LicenseKeyRing $keyRing,
        private readonly int $clockSkewSeconds = 300,
    ) {
        if ($clockSkewSeconds < 0 || $clockSkewSeconds > 86400) {
            throw new \InvalidArgumentException('clockSkewSeconds fuera de rango.');
        }
    }

    /**
     * @throws LicenseException
     */
    /**
     * @param  DateTimeImmutable|null  $highWaterMark  instante más reciente observado antes por esta
     *                                                instalación (persistido); detecta retrocesos del reloj.
     */
    public function verify(
        #[\SensitiveParameter] string $token,
        #[\SensitiveParameter] string $installationId,
        #[\SensitiveParameter] string $domain,
        DateTimeImmutable $now,
        ?DateTimeImmutable $highWaterMark = null,
    ): LicenseEvaluation {
        [$kid, $payloadBytes] = $this->authenticate($token);

        try {
            $data = json_decode($payloadBytes, true, 8, JSON_THROW_ON_ERROR | JSON_BIGINT_AS_STRING);
        } catch (JsonException) {
            throw new LicenseException(LicenseException::INVALID_PAYLOAD);
        }

        $license = LicensePayload::fromArray($data);

        // Solo se acepta la serialización canónica: descarta claves duplicadas,
        // objetos en lugar de listas, espacios o campos no definidos en v1.
        if (! hash_equals($license->canonicalJson(), $payloadBytes)) {
            throw new LicenseException(LicenseException::INVALID_PAYLOAD);
        }

        if (! hash_equals($license->installationId, $installationId)) {
            throw new LicenseException(LicenseException::INSTALLATION_MISMATCH);
        }

        if (! hash_equals($license->domain, DomainNormalizer::normalize($domain))) {
            throw new LicenseException(LicenseException::DOMAIN_MISMATCH);
        }

        [$state, $reason] = $this->evaluateTime($license, $now, $highWaterMark);

        return new LicenseEvaluation($license, $kid, $state, $reason);
    }

    /**
     * @return array{0: string, 1: string} [kid, bytes del payload]
     *
     * @throws LicenseException
     */
    private function authenticate(#[\SensitiveParameter] string $token): array
    {
        if ($token === '' || strlen($token) > LicenseToken::MAX_LENGTH) {
            throw new LicenseException(LicenseException::MALFORMED);
        }

        $parts = explode('.', $token);
        if (count($parts) !== 4) {
            throw new LicenseException(LicenseException::MALFORMED);
        }

        [$prefix, $kid, $encodedPayload, $encodedSignature] = $parts;

        if ($prefix !== LicenseToken::PREFIX) {
            throw new LicenseException(LicenseException::UNSUPPORTED_VERSION);
        }

        if (preg_match(LicenseKeyRing::KID_PATTERN, $kid) !== 1) {
            throw new LicenseException(LicenseException::MALFORMED);
        }

        $publicKey = $this->keyRing->get($kid);

        $payloadBytes = Base64Url::decode($encodedPayload);
        $signature = Base64Url::decode($encodedSignature);

        if ($payloadBytes === '' || strlen($payloadBytes) > LicenseToken::MAX_PAYLOAD_BYTES
            || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            throw new LicenseException(LicenseException::MALFORMED);
        }

        if (! sodium_crypto_sign_verify_detached($signature, LicenseToken::signedMessage($kid, $payloadBytes), $publicKey)) {
            throw new LicenseException(LicenseException::BAD_SIGNATURE);
        }

        return [$kid, $payloadBytes];
    }

    /**
     * @return array{0: LicenseState, 1: string}
     */
    private function evaluateTime(LicensePayload $license, DateTimeImmutable $now, ?DateTimeImmutable $highWaterMark): array
    {
        $skew = new DateInterval('PT'.$this->clockSkewSeconds.'S');
        $tolerant = $now->add($skew);

        // Reloj atrasado respecto de la emisión o de lo ya observado: posible manipulación.
        if ($tolerant < $license->issuedAt || ($highWaterMark !== null && $tolerant < $highWaterMark)) {
            return [LicenseState::Restricted, LicenseEvaluation::REASON_CLOCK_INVALID];
        }

        // Los vencimientos se evalúan con el instante más avanzado conocido: un
        // retroceso dentro de la tolerancia no puede reactivar una licencia.
        $effective = ($highWaterMark !== null && $highWaterMark > $now) ? $highWaterMark : $now;

        if ($effective >= $license->expiresAt) {
            return [LicenseState::Restricted, LicenseEvaluation::REASON_EXPIRED];
        }

        if ($effective > $license->offlineUntil) {
            return [LicenseState::Restricted, LicenseEvaluation::REASON_OFFLINE_GRACE_EXPIRED];
        }

        return [LicenseState::Active, LicenseEvaluation::REASON_OK];
    }
}
