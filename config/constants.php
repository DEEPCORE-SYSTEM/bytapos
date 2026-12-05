<?php

return [

    'langs' => [
        'en' => ['full_name' => 'English', 'short_name' => 'English'],
        'es' => ['full_name' => 'Spanish - Español', 'short_name' => 'Spanish'],
        'fr' => ['full_name' => 'French - Français', 'short_name' => 'French'],
        'pt' => ['full_name' => 'Portuguese - Português', 'short_name' => 'Portuguese'],
    ],
    'langs_rtl' => [],
    'non_utf8_languages' => [],

    'document_size_limit' => '5000000', // in Bytes,
    'image_size_limit' => '5000000', // in Bytes

    'product_image_max_dimension' => 1200,
    'product_image_quality' => 82,

    'asset_version' => 49,

    'disable_purchase_in_other_currency' => false,

    'iraqi_selling_price_adjustment' => false,

    'currency_precision' => 2, // Maximum 4
    'quantity_precision' => 2,  // Maximum 4

    'product_img_path' => 'img',

    'enable_sell_in_diff_currency' => false,
    'currency_exchange_rate' => 1,
    'orders_refresh_interval' => 600, // Auto refresh interval on Kitchen and Orders page in seconds,

    'default_date_format' => 'm/d/Y', // Default date format to be used if session is not set. All valid formats can be found on https://www.php.net/manual/en/function.date.php

    'new_notification_count_interval' => 60, // Interval to check for new notifications in seconds;Default is 60sec

    'administrator_usernames' => env('ADMINISTRATOR_USERNAMES'),
    'allow_registration' => env('ALLOW_REGISTRATION', true),
    'app_title' => env('APP_TITLE'),
    'mpdf_temp_path' => storage_path('app/pdf'), // Temporary path used by mpdf

    'document_upload_mimes_types' => ['application/pdf' => '.pdf',
        'text/csv' => '.csv',
        'application/zip' => '.zip',
        'application/msword' => '.doc',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document' => '.docx',
        'image/jpeg' => '.jpeg',
        'image/jpg' => '.jpg',
        'image/png' => '.png',

    ], // List of MIME type: https://developer.mozilla.org/en-US/docs/Web/HTTP/Basics_of_HTTP/MIME_types/Common_types
    'show_report_606' => false,
    'show_report_607' => false,
    'whatsapp_base_url' => 'https://wa.me',
    'enable_crm_call_log' => true,
    // Desactivado: la edición masiva no valida datos, puede dejar productos sin local y no registra historial.
    // Pendiente: replanificar antes de reactivar.
    'enable_product_bulk_edit' => false,
    // Desactivado: el atajo "Convertir a factura" no emite a SUNAT, no elige serie ni registra pago.
    // Pendiente: reemplazarlo por abrir la edición del borrador (flujo completo).
    'enable_convert_draft_to_invoice' => false,
    'enable_download_pdf' => true,         // Experimental feature
    'invoice_scheme_separator' => '-',
];
