<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class SecurityHeadersMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        if (! config('security.security_headers.enabled', true)) {
            return $response;
        }

        foreach ([
            'X-Frame-Options',
            'X-Content-Type-Options',
            'X-XSS-Protection',
            'X-Permitted-Cross-Domain-Policies',
            'Referrer-Policy',
            'Permissions-Policy',
        ] as $header) {
            $value = config("security.security_headers.{$header}");

            if (is_string($value) && $value !== '') {
                $response->headers->set($header, $value);
            }
        }

        $contentSecurityPolicy = (string) config('security.security_headers.Content-Security-Policy', '');
        if (config('security.security_headers.csp_enabled', true) && $contentSecurityPolicy !== '') {
            $header = config('security.security_headers.csp_report_only', false)
                ? 'Content-Security-Policy-Report-Only'
                : 'Content-Security-Policy';

            $response->headers->set($header, $contentSecurityPolicy);
        }

        if ($request->isSecure() && config('security.security_headers.hsts_enabled', false)) {
            $maxAge = max(0, (int) config('security.security_headers.hsts_max_age', 31536000));
            $response->headers->set('Strict-Transport-Security', "max-age={$maxAge}; includeSubDomains");
        }

        $routeName = $request->route()?->getName();
        $publicDocumentRoutes = [
            'show_invoice',
            'show_quote',
            'invoice_payment',
            'facturacion.public.download',
        ];

        if (in_array($routeName, $publicDocumentRoutes, true)) {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Referrer-Policy', 'no-referrer');
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow, noarchive');
        }

        if (in_array($routeName, [
            'ecommerce.cart',
            'ecommerce.storefront.login',
            'ecommerce.storefront.register',
            'ecommerce.storefront.password.request',
            'ecommerce.storefront.password.reset',
        ], true)) {
            $response->headers->set('Cache-Control', 'private, no-store, max-age=0');
        }

        return $response;
    }
}
