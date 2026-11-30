<?php

return [
    'name' => 'WhatsApp',
    'module_version' => '0.1',

    // Graph API de Meta (WhatsApp Cloud API).
    'graph_base_url' => env('WHATSAPP_GRAPH_BASE_URL', 'https://graph.facebook.com'),
    'default_api_version' => env('WHATSAPP_API_VERSION', 'v24.0'),
    'http_timeout' => 15,

    // Cola para procesar mensajes entrantes. Con QUEUE_CONNECTION=sync el
    // trabajo se ejecuta después de responder a Meta (dispatchAfterResponse).
    'queue' => env('WHATSAPP_QUEUE', 'whatsapp'),

    // true: el webhook responde al cliente en la misma petición (sin cola ni
    // cron; recomendado en hosting compartido). false: usa la cola de Laravel.
    'process_inline' => (bool) env('WHATSAPP_PROCESS_INLINE', true),

    // Credenciales referenciadas por configuración segura (variables de entorno
    // del servidor). Una conexión puede usar "credentials_ref" = clave de este
    // arreglo en lugar de guardar los secretos cifrados en la base de datos.
    // Los valores nunca se muestran en pantalla.
    'credentials' => [
        'env' => [
            'access_token' => env('WHATSAPP_ACCESS_TOKEN'),
            'app_secret' => env('WHATSAPP_APP_SECRET'),
            'verify_token' => env('WHATSAPP_VERIFY_TOKEN'),
        ],
    ],

    // Idioma de los mensajes que recibe el cliente (independiente del idioma
    // del panel; los trabajos en cola no tienen sesión de usuario).
    'bot_locale' => env('WHATSAPP_BOT_LOCALE', 'es'),

    // Límites del recorrido de cotización.
    'quote' => [
        'max_options' => 6,        // más coincidencias que esto => pedir aclaración
        'max_search_terms' => 6,
        'handoff_after_misses' => 2, // sin coincidencia N veces seguidas => vendedor
    ],

    // Ventana de servicio de Meta para mensajes de texto libre.
    'service_window_hours' => 24,
];
