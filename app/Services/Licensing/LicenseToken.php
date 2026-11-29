<?php

namespace App\Services\Licensing;

/**
 * Formato de transporte v1 (compacto, una sola línea):
 *
 *   BYTA1.<kid>.<base64url(payload)>.<base64url(firma)>
 *
 * La firma Ed25519 cubre exactamente:
 *
 *   "BYTAHEX-LICENSE-v1" 0x00 <kid> 0x00 <bytes del payload>
 *
 * El "kid" queda dentro de lo firmado para impedir que se cambie por otro.
 */
final class LicenseToken
{
    public const PREFIX = 'BYTA1';
    public const MAX_LENGTH = 8192;
    public const MAX_PAYLOAD_BYTES = 4096;

    private const CONTEXT = 'BYTAHEX-LICENSE-v1';

    public static function signedMessage(string $kid, string $payloadBytes): string
    {
        return self::CONTEXT."\0".$kid."\0".$payloadBytes;
    }
}
