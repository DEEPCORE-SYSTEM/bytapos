<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as BaseVerifier;

class VerifyCsrfToken extends BaseVerifier
{
    protected $addHttpCookie = true;

    protected $except = [
        // API endpoints use Passport Bearer token auth, CSRF not needed
        '/api/ecom/customers',
        '/api/ecom/orders',
    ];
}
