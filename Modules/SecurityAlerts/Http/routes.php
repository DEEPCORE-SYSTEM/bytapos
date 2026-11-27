<?php

use Illuminate\Support\Facades\Route;
use Modules\SecurityAlerts\Http\Controllers\InstallController;
use Modules\SecurityAlerts\Http\Controllers\SettingsController;
use Modules\SecurityAlerts\Http\Controllers\WebhookController;

Route::get('security-alerts/webhook', [WebhookController::class, 'verify'])->middleware('throttle:60,1')->name('securityalerts.webhook.verify');
Route::post('security-alerts/webhook', [WebhookController::class, 'receive'])->middleware('throttle:300,1')->name('securityalerts.webhook.receive');

Route::group(['middleware' => ['web', 'authh', 'auth', 'SetSessionData', 'language', 'timezone', 'AdminSidebarMenu'], 'prefix' => 'security-alerts'], function () {
    Route::get('install', [InstallController::class, 'index'])
        ->name('securityalerts.install.form');

    Route::post('install', [InstallController::class, 'install'])
        ->name('securityalerts.install');

    Route::post('install/update', [InstallController::class, 'update'])->name('securityalerts.install.update');
    Route::post('install/uninstall', [InstallController::class, 'uninstall'])->name('securityalerts.install.uninstall');
    Route::middleware(['module.installed:SecurityAlerts', 'subscription.module:securityalerts_module'])->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('securityalerts.index');
        Route::post('/', [SettingsController::class, 'save'])->name('securityalerts.save');
    });
});
