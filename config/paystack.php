<?php


return [

    'publicKey' => getenv('PAYSTACK_PUBLIC_KEY'),

    'secretKey' => getenv('PAYSTACK_SECRET_KEY'),

    'paymentUrl' => getenv('PAYSTACK_PAYMENT_URL'),

    'merchantEmail' => getenv('MERCHANT_EMAIL'),

];
