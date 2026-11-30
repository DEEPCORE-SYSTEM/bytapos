<?php

namespace Modules\WhatsApp\Providers;

use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    public function map(): void
    {
        // Webhook de Meta: sin sesión, sin CSRF y sin el grupo "api" (su límite
        // de 60/min por IP es bajo para ráfagas de Meta). La autenticidad se
        // comprueba con la firma HMAC del cuerpo original.
        Route::group([], __DIR__.'/../Routes/webhook.php');

        Route::middleware('web')->group(__DIR__.'/../Routes/web.php');
    }
}
