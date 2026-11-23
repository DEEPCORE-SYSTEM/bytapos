<?php

return [


    'mailgun' => [
        'domain' => env('MAILGUN_DOMAIN'),
        'secret' => env('MAILGUN_SECRET'),
        'endpoint' => env('MAILGUN_ENDPOINT', 'api.mailgun.net'),
    ],

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'sparkpost' => [
        'secret' => env('SPARKPOST_SECRET'),
    ],

    'apisperu' => [
        'base_url' => env('APISPERU_BASE_URL', 'https://dniruc.apisperu.com'),
        'token' => env('APISPERU_TOKEN'),
        'timeout' => (int) env('APISPERU_TIMEOUT', 30),
    ],

    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'base_url' => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
    ],

    'whatsapp' => [
        'enabled' => (bool) env('WHATSAPP_CLOUD_ENABLED', false),
        'access_token' => env('WHATSAPP_CLOUD_ACCESS_TOKEN'),
        'phone_number_id' => env('WHATSAPP_CLOUD_PHONE_NUMBER_ID'),
        'api_version' => env('WHATSAPP_CLOUD_API_VERSION', 'v23.0'),
        'default_country_code' => env('WHATSAPP_DEFAULT_COUNTRY_CODE', '51'),
        // An approved template with one body variable ({{1}}) for automatic alerts.
        'template_name' => env('WHATSAPP_CLOUD_TEMPLATE_NAME'),
        'template_language' => env('WHATSAPP_CLOUD_TEMPLATE_LANGUAGE', 'es_PE'),
        'template_body_variables' => (int) env('WHATSAPP_CLOUD_TEMPLATE_BODY_VARIABLES', 1),
    ],

];
