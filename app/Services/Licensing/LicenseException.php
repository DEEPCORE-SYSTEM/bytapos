<?php

namespace App\Services\Licensing;

use RuntimeException;

/**
 * Error de licencia con código estable. Los mensajes son genéricos a
 * propósito: nunca incluyen la licencia, claves ni datos de la instalación.
 */
class LicenseException extends RuntimeException
{
    public const MALFORMED = 'malformed';
    public const UNSUPPORTED_VERSION = 'unsupported_version';
    public const UNKNOWN_KEY = 'unknown_key';
    public const BAD_SIGNATURE = 'bad_signature';
    public const INVALID_PAYLOAD = 'invalid_payload';
    public const INSTALLATION_MISMATCH = 'installation_mismatch';
    public const DOMAIN_MISMATCH = 'domain_mismatch';
    public const INVALID_DOMAIN = 'invalid_domain';
    public const INVALID_KEY = 'invalid_key';

    private const MESSAGES = [
        self::MALFORMED => 'La licencia tiene un formato inválido.',
        self::UNSUPPORTED_VERSION => 'La versión de la licencia no es compatible.',
        self::UNKNOWN_KEY => 'La licencia fue firmada con una clave no reconocida.',
        self::BAD_SIGNATURE => 'La firma de la licencia no es válida.',
        self::INVALID_PAYLOAD => 'El contenido de la licencia no es válido.',
        self::INSTALLATION_MISMATCH => 'La licencia no corresponde a esta instalación.',
        self::DOMAIN_MISMATCH => 'La licencia no corresponde a este dominio.',
        self::INVALID_DOMAIN => 'El dominio no es válido.',
        self::INVALID_KEY => 'La clave criptográfica configurada no es válida.',
    ];

    public function __construct(private readonly string $reason)
    {
        parent::__construct(self::MESSAGES[$reason] ?? 'Error de licencia.');
    }

    public function reason(): string
    {
        return $this->reason;
    }
}
