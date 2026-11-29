<?php

namespace App\Services\Licensing;

use RuntimeException;

/**
 * Fallo al activar/desactivar. El código proviene del servidor (estable) o
 * de la verificación local; el mensaje es apto para mostrar al usuario.
 */
class LicenseActivationException extends RuntimeException
{
    private const MESSAGES = [
        'invalid_credentials' => 'La clave de licencia no es válida.',
        'invalid_request' => 'Datos de activación inválidos. Revise que APP_URL tenga el dominio correcto.',
        'license_suspended' => 'La licencia está suspendida. Contacte a Bytahex.',
        'license_revoked' => 'La licencia fue revocada. Contacte a Bytahex.',
        'license_expired' => 'La licencia está vencida. Contacte a Bytahex para renovarla.',
        'activation_limit_reached' => 'La licencia alcanzó su número máximo de instalaciones.',
        'domain_mismatch' => 'Esta instalación está registrada con otro dominio. Libérela antes de cambiar de dominio.',
        'installation_mismatch' => 'La instalación no coincide con la registrada.',
        'rate_limited' => 'Demasiados intentos. Espere un minuto y vuelva a intentar.',
        'network_error' => 'No se pudo conectar con el servidor de licencias. Verifique la conexión a internet.',
        'bad_response' => 'Respuesta inesperada del servidor de licencias.',
        'bad_token' => 'El servidor devolvió una licencia que no pudo verificarse. Contacte a Bytahex.',
        'signing_unavailable' => 'El servidor de licencias no está disponible. Intente más tarde.',
        'server_unavailable' => 'El servidor de licencias tuvo un error temporal. Intente más tarde.',
        'no_trusted_keys' => 'Esta versión de BytaPOS no incluye claves públicas de Bytahex. Actualice el sistema.',
        'secret_unreadable' => 'No se puede leer la credencial de activación (¿cambió APP_KEY?). Vuelva a activar con su clave de licencia.',
        'not_activated' => 'Esta instalación no está activada.',
        'forbidden' => 'Solo el administrador de la instalación puede gestionar la licencia.',
        'saas_mode' => 'Esta instalación funciona en modo SaaS y no usa licencia local.',
    ];

    public function __construct(public readonly string $reason)
    {
        parent::__construct(self::MESSAGES[$reason] ?? 'No se pudo completar la operación de licencia.');
    }
}
