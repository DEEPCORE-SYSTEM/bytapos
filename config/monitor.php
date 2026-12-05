<?php

/*
|--------------------------------------------------------------------------
| Monitoreo externo (GET /api/monitor/ping y /api/monitor/status)
|--------------------------------------------------------------------------
|
| Sin MONITOR_TOKEN el endpoint responde 404: queda apagado por defecto.
| Generar uno distinto por servidor:  openssl rand -hex 32
|
*/

return [

    'token' => env('MONITOR_TOKEN'),

    // Lista separada por comas. Vacía = cualquier IP (solo se exige el token).
    'allowed_ips' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('MONITOR_ALLOWED_IPS', ''))
    ))),

    // Segundos que se reutiliza el resultado de /status para no sobrecargar.
    'status_cache_seconds' => (int) env('MONITOR_STATUS_CACHE', 30),

    // Registro de velocidad de cada petición (requiere caché Redis).
    'requests' => [
        'enabled' => (bool) env('MONITOR_REQUEST_METRICS', true),
        'slow_ms' => 2000,          // a partir de aquí la petición se considera lenta
        'hung_minutes' => 5,        // en curso más de esto = colgada
        'retention_minutes' => 120, // cuánto se guardan los contadores por minuto
    ],

    // Tareas programadas (cron): en curso más de esto = colgada.
    'tasks' => [
        'hung_minutes' => 30,
        'hung_minutes_by_task' => [
            'backup:run' => 120,
        ],
    ],

    'thresholds' => [
        'db_latency_ms' => ['warning' => 200],
        'cache_latency_ms' => ['warning' => 100],
        'disk_free_percent' => ['warning' => 15, 'critical' => 5],
        'scheduler_minutes' => ['warning' => 5, 'critical' => 30],
        'backup_hours' => ['warning' => 26, 'critical' => 50],
        'license_days' => ['warning' => 15],
        'certificate_days' => ['warning' => 30],
        'log_errors_24h' => ['warning' => 10, 'critical' => 100],
        'request_avg_ms' => ['warning' => 1000, 'critical' => 3000],
        'request_5xx_percent' => ['warning' => 2, 'critical' => 10],
        // Comprobante sin respuesta de SUNAT (pendiente/firmado/enviando) más de esto = colgado.
        'sunat_stuck_minutes' => 10,
        // Respuesta de SUNAT que tarda más de esto (segundos) = lenta.
        'sunat_seconds' => ['warning' => 15],
    ],
];
