<?php

use Illuminate\Support\Facades\Route;
use Modules\WhatsApp\Http\Controllers\WebhookController;

// Ruta bajo "api/" para que el control global de licencia responda JSON 403
// (y no una redirección) cuando la instalación no tiene licencia.
Route::middleware(['throttle:600,1', 'bindings', 'license.module:whatsapp'])
    ->prefix('api/whatsapp/webhook')
    ->group(function () {
        Route::get('{webhookKey}', [WebhookController::class, 'verify'])
            ->where('webhookKey', '[A-Za-z0-9]{32,64}')
            ->name('whatsapp.webhook.verify');
        Route::post('{webhookKey}', [WebhookController::class, 'receive'])
            ->where('webhookKey', '[A-Za-z0-9]{32,64}')
            ->name('whatsapp.webhook.receive');
    });
