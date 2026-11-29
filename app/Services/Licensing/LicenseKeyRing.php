<?php

namespace App\Services\Licensing;

/**
 * Conjunto de claves públicas Ed25519 confiables, indexadas por "kid".
 * Para rotar: agregar la clave nueva, emitir con ella y, cuando ya no
 * queden licencias firmadas con la anterior, retirarla en una actualización.
 * La clave privada NUNCA debe estar en BytaPOS.
 */
final class LicenseKeyRing
{
    // Debe iniciar con letra: evita que PHP convierta claves numéricas a int.
    public const KID_PATTERN = '/\A[A-Za-z][A-Za-z0-9_-]{0,31}\z/';

    /** @var array<string, string> kid => clave pública binaria (32 bytes) */
    private array $keys = [];

    /**
     * @param  array<string, string>  $publicKeys  kid => clave pública en base64url
     *
     * @throws LicenseException
     */
    public function __construct(array $publicKeys)
    {
        foreach ($publicKeys as $kid => $encoded) {
            if (! is_string($kid) || preg_match(self::KID_PATTERN, $kid) !== 1 || ! is_string($encoded)) {
                throw new LicenseException(LicenseException::INVALID_KEY);
            }

            $key = Base64Url::decode($encoded, LicenseException::INVALID_KEY);
            if (strlen($key) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES) {
                throw new LicenseException(LicenseException::INVALID_KEY);
            }

            $this->keys[$kid] = $key;
        }
    }

    public function has(string $kid): bool
    {
        return isset($this->keys[$kid]);
    }

    /**
     * @throws LicenseException
     */
    public function get(string $kid): string
    {
        if (! isset($this->keys[$kid])) {
            throw new LicenseException(LicenseException::UNKNOWN_KEY);
        }

        return $this->keys[$kid];
    }

    public function isEmpty(): bool
    {
        return $this->keys === [];
    }
}
