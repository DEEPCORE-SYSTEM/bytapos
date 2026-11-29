<?php

namespace App\Services\Licensing;

/**
 * Firma licencias. Pensado para el servidor de licencias Bytahex y para
 * pruebas: BytaPOS en producción nunca dispone de una clave privada.
 */
final class LicenseSigner
{
    /**
     * @param  string  $secretKey  clave privada Ed25519 binaria (64 bytes)
     * @param  string  $expectedPublicKey  clave pública binaria publicada para este kid (obligatoria)
     *
     * @throws LicenseException
     */
    public function __construct(
        private readonly string $kid,
        #[\SensitiveParameter] private readonly string $secretKey,
        string $expectedPublicKey,
    ) {
        if (preg_match(LicenseKeyRing::KID_PATTERN, $kid) !== 1
            || strlen($secretKey) !== SODIUM_CRYPTO_SIGN_SECRETKEYBYTES) {
            throw new LicenseException(LicenseException::INVALID_KEY);
        }

        // La clave secreta de libsodium = semilla (32) || pública (32).
        // Se regenera desde la semilla para detectar mezclas o corrupción.
        $derived = sodium_crypto_sign_seed_keypair(substr($secretKey, 0, SODIUM_CRYPTO_SIGN_SEEDBYTES));
        $coherent = hash_equals(sodium_crypto_sign_secretkey($derived), $secretKey);
        $publicKey = sodium_crypto_sign_publickey($derived);
        sodium_memzero($derived);

        if (! $coherent || ! hash_equals($expectedPublicKey, $publicKey)) {
            throw new LicenseException(LicenseException::INVALID_KEY);
        }
    }

    /**
     * Valida el payload, lo serializa UNA sola vez y firma esos bytes exactos.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws LicenseException
     */
    public function sign(#[\SensitiveParameter] array $payload): string
    {
        // Valida antes de firmar: nunca se emite una licencia que BytaPOS rechazaría.
        $bytes = LicensePayload::fromArray($payload)->canonicalJson();
        if (strlen($bytes) > LicenseToken::MAX_PAYLOAD_BYTES) {
            throw new LicenseException(LicenseException::INVALID_PAYLOAD);
        }

        $signature = sodium_crypto_sign_detached(LicenseToken::signedMessage($this->kid, $bytes), $this->secretKey);

        return implode('.', [LicenseToken::PREFIX, $this->kid, Base64Url::encode($bytes), Base64Url::encode($signature)]);
    }

    /**
     * @return array{kid: string, public_key: string, secret_key: string} claves en base64url
     */
    public static function generateKeyPair(string $kid): array
    {
        if (preg_match(LicenseKeyRing::KID_PATTERN, $kid) !== 1) {
            throw new LicenseException(LicenseException::INVALID_KEY);
        }

        $pair = sodium_crypto_sign_keypair();
        $result = [
            'kid' => $kid,
            'public_key' => Base64Url::encode(sodium_crypto_sign_publickey($pair)),
            'secret_key' => Base64Url::encode(sodium_crypto_sign_secretkey($pair)),
        ];
        sodium_memzero($pair);

        return $result;
    }
}
