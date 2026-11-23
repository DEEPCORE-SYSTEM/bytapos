<?php

return [
    'consumer_key' => env('PESAPAL_CONSUMER_KEY'),

    'consumer_secret' => env('PESAPAL_CONSUMER_SECRET'),

    'currency' => env('PESAPAL_CURRENCY', 'KES'),

    'ipn' => 'PesaPalController@pesaPalPaymentConfirmation',

    'live' => env('PESAPAL_LIVE', true),

    'callback_route' => 'subscription-confirm',
];
