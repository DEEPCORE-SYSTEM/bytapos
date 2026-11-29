<?php

namespace App\Services\Licensing;

/**
 * Normaliza dominios para vincular licencias (ver formato-licencia-v1.md §4):
 *  - rechaza caracteres de control, credenciales y entradas ambiguas;
 *  - acepta URL (esquema solo al inicio) o host; descarta puerto y ruta;
 *  - aplica UTS#46 (minúsculas, IDN→punycode, valida A-labels "xn--");
 *  - admite un único punto de raíz final;
 *  - elimina todos los "www." iniciales (idempotente);
 *  - acepta IPv4, IPv6 (forma comprimida, sin corchetes) y "localhost".
 *
 * Garantía: normalize(normalize(x)) === normalize(x).
 */
final class DomainNormalizer
{
    private const MAX_INPUT_LENGTH = 2048;
    private const IDNA_FLAGS = IDNA_NONTRANSITIONAL_TO_ASCII | IDNA_USE_STD3_RULES | IDNA_CHECK_BIDI | IDNA_CHECK_CONTEXTJ;

    /**
     * @throws LicenseException
     */
    public static function normalize(#[\SensitiveParameter] string $input): string
    {
        if ($input === '' || strlen($input) > self::MAX_INPUT_LENGTH || preg_match('/[\x00-\x1F\x7F]/', $input) === 1) {
            throw new LicenseException(LicenseException::INVALID_DOMAIN);
        }

        $value = trim($input, ' ');
        if ($value === '' || str_contains($value, ' ') || str_contains($value, '\\')) {
            throw new LicenseException(LicenseException::INVALID_DOMAIN);
        }

        // IPv6 desnuda (forma canónica que se firma en la licencia).
        if (filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) !== false) {
            return self::canonicalIpv6($value);
        }

        if (preg_match('#\A[A-Za-z][A-Za-z0-9+.-]*://#', $value) !== 1) {
            $value = 'http://'.$value;
        }

        $parts = parse_url($value);
        if ($parts === false || ! isset($parts['host']) || $parts['host'] === ''
            || isset($parts['user']) || isset($parts['pass'])) {
            throw new LicenseException(LicenseException::INVALID_DOMAIN);
        }

        $host = $parts['host'];

        if (str_starts_with($host, '[') || str_ends_with($host, ']')) {
            if (! str_starts_with($host, '[') || ! str_ends_with($host, ']')) {
                throw new LicenseException(LicenseException::INVALID_DOMAIN);
            }
            $ip = substr($host, 1, -1);
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6) === false) {
                throw new LicenseException(LicenseException::INVALID_DOMAIN);
            }

            return self::canonicalIpv6($ip);
        }

        // UTS#46 antes de tratar el punto final: mapea "。" a "." y valida "xn--".
        $info = [];
        $ascii = idn_to_ascii($host, self::IDNA_FLAGS, INTL_IDNA_VARIANT_UTS46, $info);
        if ($ascii === false || ($info['errors'] ?? 0) !== 0) {
            throw new LicenseException(LicenseException::INVALID_DOMAIN);
        }
        $host = strtolower($ascii);

        if (str_ends_with($host, '.')) {
            $host = substr($host, 0, -1);
        }

        if (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) !== false) {
            return $host;
        }

        while (str_starts_with($host, 'www.')) {
            $host = substr($host, 4);
        }

        if (! self::isValidHostname($host)) {
            throw new LicenseException(LicenseException::INVALID_DOMAIN);
        }

        return $host;
    }

    public static function equals(string $a, string $b): bool
    {
        return hash_equals(self::normalize($a), self::normalize($b));
    }

    private static function canonicalIpv6(string $ip): string
    {
        $packed = inet_pton($ip);
        if ($packed === false) {
            throw new LicenseException(LicenseException::INVALID_DOMAIN);
        }

        return inet_ntop($packed);
    }

    private static function isValidHostname(string $host): bool
    {
        if ($host === '' || strlen($host) > 253) {
            return false;
        }

        $labels = explode('.', $host);
        foreach ($labels as $label) {
            if (preg_match('/\A[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\z/', $label) !== 1) {
                return false;
            }
        }

        // Una etiqueta final totalmente numérica sería una IPv4 mal formada.
        return ! ctype_digit(end($labels));
    }
}
