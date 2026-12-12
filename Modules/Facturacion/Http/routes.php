<?php

use Modules\Facturacion\Http\Controllers\ComprobanteController;
use Modules\Facturacion\Http\Controllers\FacturacionController;
use Modules\Facturacion\Http\Controllers\InstallController;

Route::get('/cpe/{token}/{type}', [ComprobanteController::class, 'publicDownload'])
    ->where('type', 'xml|cdr')
    ->middleware(['web', 'authh', 'throttle:30,1'])
    ->name('facturacion.public.download');

Route::group(['middleware' => ['web', 'authh', 'auth', 'SetSessionData', 'language', 'timezone', 'AdminSidebarMenu']], function () {
    Route::group(['prefix' => 'facturacion'], function () {

        // Instalacion del modulo
        Route::get('/install', [InstallController::class, 'index']);
        Route::post('/install', [InstallController::class, 'install'])->name('facturacion.install');
        Route::post('/install/update', [InstallController::class, 'update'])->name('facturacion.install.update');
        Route::post('/install/uninstall', [InstallController::class, 'uninstall'])->name('facturacion.install.uninstall');

        Route::middleware(['module.installed:Facturacion', 'subscription.module:facturacion_module', 'license.module:facturacion'])->group(function () {
            // Ajustes SUNAT
            Route::get('/settings', [FacturacionController::class, 'settings'])->name('facturacion.settings');
            Route::post('/settings', [FacturacionController::class, 'saveSettings'])->name('facturacion.settings.save');

            // Lista de comprobantes
            Route::get('/', [ComprobanteController::class, 'index'])->name('facturacion.index');

            // Generar y enviar comprobante desde una transaccion
            Route::post('/send/{transaction_id}', [ComprobanteController::class, 'send'])->name('facturacion.send');
            Route::post('/recover-cdr/{id}', [ComprobanteController::class, 'recoverCdr'])->name('facturacion.recover-cdr');

            // Descargar XML o CDR
            Route::get('/download/{id}/xml', [ComprobanteController::class, 'downloadXml'])->name('facturacion.download.xml');
            Route::get('/download/{id}/cdr', [ComprobanteController::class, 'downloadCdr'])->name('facturacion.download.cdr');
        });
    });
});
