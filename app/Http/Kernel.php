<?php

namespace App\Http;

use Illuminate\Foundation\Http\Kernel as HttpKernel;

class Kernel extends HttpKernel
{
    protected $middleware = [
        // Primero: mide la duración completa de cada petición (monitoreo).
        \App\Http\Middleware\RecordRequestMetrics::class,
        \App\Http\Middleware\CheckForMaintenanceMode::class,
        \Illuminate\Foundation\Http\Middleware\ValidatePostSize::class,
        \App\Http\Middleware\TrimStrings::class,
        \Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull::class,
        \App\Http\Middleware\TrustProxies::class,
        \App\Http\Middleware\SecurityHeadersMiddleware::class,
        \App\Http\Middleware\IpBlockingMiddleware::class,
        \App\Http\Middleware\AuditAccessMiddleware::class,
        // Global: cubre todas las rutas (web, api, Connector, módulos).
        \App\Http\Middleware\EnsureValidLicense::class,
    ];

    protected $middlewareGroups = [
        'web' => [
            \App\Http\Middleware\EncryptCookies::class,
            \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class,
            \Illuminate\Session\Middleware\StartSession::class,
            \App\Http\Middleware\InlineFormResponse::class,
            \Illuminate\View\Middleware\ShareErrorsFromSession::class,
            \App\Http\Middleware\VerifyCsrfToken::class,
            \Illuminate\Routing\Middleware\SubstituteBindings::class,
            \App\Http\Middleware\SetSessionData::class,
            \App\Http\Middleware\EnsureAuthenticatedBusinessContext::class,
            \App\Http\Middleware\EnsurePermittedLocationContext::class,
            \App\Http\Middleware\AdminSidebarMenu::class,
        ],

        'api' => [
            'throttle:60,1',
            'bindings',
        ],
    ];

    protected $middlewareAliases = [
        'auth' => \App\Http\Middleware\Authenticate::class,
        'auth.basic' => \Illuminate\Auth\Middleware\AuthenticateWithBasicAuth::class,
        'bindings' => \Illuminate\Routing\Middleware\SubstituteBindings::class,
        'cache.headers' => \Illuminate\Http\Middleware\SetCacheHeaders::class,
        'can' => \Illuminate\Auth\Middleware\Authorize::class,
        'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
        'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        'language' => \App\Http\Middleware\Language::class,
        'timezone' => \App\Http\Middleware\Timezone::class,
        'SetSessionData' => \App\Http\Middleware\SetSessionData::class,
        'business.context' => \App\Http\Middleware\EnsureAuthenticatedBusinessContext::class,
        'location.context' => \App\Http\Middleware\EnsurePermittedLocationContext::class,
        'setData' => \App\Http\Middleware\IsInstalled::class,
        'authh' => \App\Http\Middleware\IsInstalled::class,
        'EcomApi' => \App\Http\Middleware\EcomApi::class,
        'AdminSidebarMenu' => \App\Http\Middleware\AdminSidebarMenu::class,
        'SetAuthenticatedUser' => \App\Http\Middleware\SetAuthenticatedUser::class,
        'module.installed' => \App\Http\Middleware\EnsureModuleInstalled::class,
        'subscription.active' => \App\Http\Middleware\EnsureActiveSubscription::class,
        'subscription.module' => \App\Http\Middleware\EnsureSubscriptionModule::class,
        'customer.auth' => \App\Http\Middleware\AuthenticateCustomer::class,

        'superadmin' => \App\Http\Middleware\Superadmin::class,
        'CheckUserLogin' => \App\Http\Middleware\CheckUserLogin::class,
        'license.module' => \App\Http\Middleware\EnsureLicensedModule::class,
        'monitor.token' => \App\Http\Middleware\MonitorTokenMiddleware::class,
    ];

    protected $middlewarePriority = [
        \Illuminate\Session\Middleware\StartSession::class,
        \Illuminate\View\Middleware\ShareErrorsFromSession::class,
        \App\Http\Middleware\Authenticate::class,
        \Illuminate\Session\Middleware\AuthenticateSession::class,
        \Illuminate\Routing\Middleware\SubstituteBindings::class,
        \Illuminate\Auth\Middleware\Authorize::class,
    ];
}
