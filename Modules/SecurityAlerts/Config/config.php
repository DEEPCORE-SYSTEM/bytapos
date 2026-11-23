<?php

return [
    'name' => 'SecurityAlerts', 'module_version' => '1.1',
    'webhook_verify_token' => env('SECURITY_ALERTS_WEBHOOK_VERIFY_TOKEN'),
    'meta_app_secret' => env('SECURITY_ALERTS_META_APP_SECRET'),
];
