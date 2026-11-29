<?php

return [

    'ip_blocking' => [
        'enabled' => env('IP_BLOCKING_ENABLED', true),
        'max_failed_logins' => env('IP_MAX_FAILED_LOGINS', 5),
        'max_suspicious_requests' => env('IP_MAX_SUSPICIOUS_REQUESTS', 10),
        'block_duration' => env('IP_BLOCK_DURATION', 3600), // segundos
        'auto_unblock' => env('IP_AUTO_UNBLOCK', true),
        'unblock_after' => env('IP_UNBLOCK_AFTER', 86400), // 24 horas
    ],

    'blacklisted_ips' => array_values(array_filter(array_map(
        'trim',
        explode(',', (string) env('BLACKLISTED_IPS', ''))
    ))),

    'rate_limiting' => [
        'enabled' => env('RATE_LIMITING_ENABLED', true),
        'default_limit' => env('RATE_LIMIT_DEFAULT', '60,1'),
        'api_limit' => env('RATE_LIMIT_API', '100,1'),
        'auth_limit' => env('RATE_LIMIT_AUTH', '5,1'),
        'pos_limit' => env('RATE_LIMIT_POS', '120,1'),
        // Límite general por IP (todas las páginas juntas), usado por IpBlockingMiddleware.
        'global_per_minute' => (int) env('RATE_LIMIT_GLOBAL', 600),
        // Rutas que no cuentan para el límite general (consultas automáticas).
        'global_skip_paths' => ['get-total-unread', '.well-known/*', 'up'],
    ],

    'input_validation' => [
        'enabled' => env('INPUT_VALIDATION_ENABLED', true),
        'max_file_size' => env('MAX_FILE_SIZE', 10 * 1024 * 1024), // 10MB
        'allowed_file_types' => [
            'image' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
            'document' => ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'odt', 'ods', 'rtf', 'csv', 'txt'],
            'archive' => ['zip', 'rar', '7z'],
        ],
        'blocked_extensions' => [
            'php', 'php3', 'php4', 'php5', 'phtml', 'exe', 'bat', 'cmd',
            'com', 'scr', 'vbs', 'js', 'jar', 'war', 'ear',
        ],
    ],

    'session' => [
        'secure' => env('SESSION_SECURE_COOKIE', in_array(env('APP_ENV'), ['production', 'live'], true)),
        'http_only' => env('SESSION_HTTP_ONLY', true),
        'same_site' => env('SESSION_SAME_SITE', 'lax'),
        'lifetime' => env('SESSION_LIFETIME', 120),
        'regenerate_on_login' => env('SESSION_REGENERATE_LOGIN', true),
        'invalidate_on_logout' => env('SESSION_INVALIDATE_LOGOUT', true),
    ],

    'password' => [
        'min_length' => env('PASSWORD_MIN_LENGTH', 8),
        'require_uppercase' => env('PASSWORD_REQUIRE_UPPERCASE', true),
        'require_lowercase' => env('PASSWORD_REQUIRE_LOWERCASE', true),
        'require_numbers' => env('PASSWORD_REQUIRE_NUMBERS', true),
        'require_symbols' => env('PASSWORD_REQUIRE_SYMBOLS', true),
        'expire_days' => env('PASSWORD_EXPIRE_DAYS', 90),
        'history_count' => env('PASSWORD_HISTORY_COUNT', 5),
    ],

    'audit_logging' => [
        'enabled' => env('AUDIT_LOGGING_ENABLED', true),
        'log_level' => env('AUDIT_LOG_LEVEL', 'info'),
        'log_sensitive_data' => env('AUDIT_LOG_SENSITIVE', false),
        'retention_days' => env('AUDIT_LOG_RETENTION', 365),
        'channels' => [
            'default' => env('AUDIT_LOG_CHANNEL', 'stack'),
            'security' => env('AUDIT_LOG_SECURITY_CHANNEL', 'security'),
        ],
    ],

    'csrf' => [
        'enabled' => env('CSRF_PROTECTION_ENABLED', true),
        'exclude_paths' => [
            'api/*',
            'webhook/*',
        ],
        'exclude_methods' => ['GET', 'HEAD', 'OPTIONS'],
    ],

    'security_headers' => [
        'enabled' => env('SECURITY_HEADERS_ENABLED', true),
        'X-Frame-Options' => 'SAMEORIGIN',
        'X-Content-Type-Options' => 'nosniff',
        'X-XSS-Protection' => '0',
        'X-Permitted-Cross-Domain-Policies' => 'none',
        'Referrer-Policy' => 'strict-origin-when-cross-origin',
        'Content-Security-Policy' => "default-src 'self'; script-src 'self' 'unsafe-inline' 'unsafe-eval' https:; style-src 'self' 'unsafe-inline' https:; img-src 'self' data: blob: https:; font-src 'self' data: https:; connect-src 'self' https: wss: ws:; media-src 'self' data: blob:; worker-src 'self' blob:; frame-src 'self' https:; object-src 'none'; base-uri 'self'; frame-ancestors 'self'; form-action 'self'",
        'Permissions-Policy' => 'geolocation=(), microphone=(), camera=(self)',
        'csp_enabled' => env('CSP_ENABLED', true),
        'csp_report_only' => env('CSP_REPORT_ONLY', false),
        'hsts_enabled' => env('HSTS_ENABLED', in_array(env('APP_ENV'), ['production', 'live'], true)),
        'hsts_max_age' => env('HSTS_MAX_AGE', 31536000),
    ],

    'encryption' => [
        'sensitive_fields' => [
            'credit_card', 'ssn', 'tax_id', 'bank_account',
            'api_key', 'secret', 'token',
        ],
        'algorithm' => env('ENCRYPTION_ALGORITHM', 'AES-256-CBC'),
    ],

    'geolocation' => [
        'enabled' => env('GEOLOCATION_SECURITY_ENABLED', false),
        'allowed_countries' => [
            'US', 'CA', 'MX', // América del Norte
            'ES', 'FR', 'DE', 'IT', 'GB', // Europa
            'AR', 'BR', 'CL', 'CO', 'PE', // América del Sur
        ],
        'blocked_countries' => [
        ],
    ],

];
