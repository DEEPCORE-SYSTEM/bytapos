<?php

return [

    /*
    | local: instalación en servidor del cliente → requiere licencia Bytahex.
    | saas:  infraestructura Bytahex → además requiere una licencia firmada con
    |        plan "saas" (emitida por Bytahex para sus propios servidores). Sin
    |        ella se comporta como local. El acceso por negocio lo controlan
    |        Superadmin y las suscripciones.
    */
    'mode' => env('BYTAHEX_LICENSE_MODE', 'local') === 'saas' ? 'saas' : 'local',

    // Servidor de licencias Bytahex (solo HTTPS).
    'server_url' => env('BYTAHEX_LICENSE_SERVER', 'https://licence.bytahex.com'),
    'http_timeout' => 10,

    // Estado local (token, installation_id, secreto cifrado). Archivo 0600.
    'state_path' => storage_path('app/private/licensing/state.json'),

    // Escribir la marca de reloj como máximo cada N segundos (detección de retroceso).
    'high_water_interval' => 3600,

    /*
    | Rutas GET/HEAD con efectos (crean o modifican datos): en modo restringido
    | se bloquean como si fueran escrituras. Patrones de Request::is().
    */
    'restricted_unsafe_get' => [
        'sells/duplicate/*',
        'connector/regenerate',
        'connector/regenerate/*',
        // Superadmin: confirmaciones de pago por GET que registran suscripciones.
        'subscription/*/confirm',
        'subscription/*/paypal-express-checkout',
        'subscription/post-flutterwave-payment',
        'subscription/post-payment-pay-stack-callback',
    ],

    // Tolerancia de reloj (segundos) frente a la fecha de emisión.
    'clock_skew_seconds' => 300,

    /*
    | Claves públicas Ed25519 confiables (kid => base64url, 32 bytes).
    | Se distribuyen con el código, no por .env. Para rotar, agregar la nueva
    | y retirar la anterior cuando ya no existan licencias firmadas con ella.
    | Las claves PRIVADAS viven solo en el servidor de licencias.
    */
    'public_keys' => [
         'bx-2026-01' => 'fMAFscpdBBXiq2B56urI8oZFbNt4870-79Pk3b5QxjE',
    ],

    /*
    | Claves públicas SOLO para desarrollo: se aceptan únicamente con APP_ENV=local o testing.
    | Su clave privada vive únicamente en el servidor de licencias local del
    | equipo de desarrollo; no sirven para firmar licencias a terceros.
    | Se leen del .env (BYTAHEX_DEV_PUBLIC_KEY) para que nunca viajen con el código:
    | en producción esa variable no existe y la lista queda vacía.
    */
    'dev_public_keys' => array_filter([
        'bx-dev-01' => env('BYTAHEX_DEV_PUBLIC_KEY'),
    ]),

];
