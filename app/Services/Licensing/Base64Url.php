<?php

namespace App\Services\Licensing;

use SodiumException;

/**
 * Base64 URL-safe sin relleno, con decodificación estricta (Sodium).
 */
final class Base64Url
{
    public static function encode(#[\SensitiveParameter] string $bytes): string
    {
        return sodium_bin2base64($bytes, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
    }

    /**
     * @throws LicenseException si el texto no es base64url canónico.
     */
    public static function decode(#[\SensitiveParameter] string $encoded, string $reason = LicenseException::MALFORMED): string
    {
        if ($encoded === '' || preg_match('/\A[A-Za-z0-9_-]+\z/', $encoded) !== 1) {
            throw new LicenseException($reason);
        }

        try {
            $bytes = sodium_base642bin($encoded, SODIUM_BASE64_VARIANT_URLSAFE_NO_PADDING);
        } catch (SodiumException) {
            throw new LicenseException($reason);
        }

        // Rechaza codificaciones no canónicas (bits sobrantes distintos de cero).
        if (! hash_equals($encoded, self::encode($bytes))) {
            throw new LicenseException($reason);
        }

        return $bytes;
    }
}
