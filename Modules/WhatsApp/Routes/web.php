<?php

use Illuminate\Support\Facades\Route;
use Modules\WhatsApp\Http\Controllers\CatalogueController;
use Modules\WhatsApp\Http\Controllers\InboxController;
use Modules\WhatsApp\Http\Controllers\InstallController;
use Modules\WhatsApp\Http\Controllers\SettingsController;

Route::group([
    'middleware' => ['web', 'module.installed:WhatsApp', 'auth', 'SetSessionData', 'subscription.module:whatsapp_module', 'license.module:whatsapp', 'language', 'timezone', 'AdminSidebarMenu'],
    'prefix' => 'whatsapp',
], function () {
    // Administración (permiso whatsapp.configure).
    Route::get('settings', [SettingsController::class, 'index'])->name('whatsapp.settings');
    Route::post('settings', [SettingsController::class, 'save'])->name('whatsapp.settings.save');
    Route::post('settings/regenerate-webhook', [SettingsController::class, 'regenerateWebhookKey'])->name('whatsapp.settings.regenerate_webhook');

    // Atención (permiso whatsapp.attend).
    Route::get('inbox', [InboxController::class, 'index'])->name('whatsapp.inbox');
    Route::get('inbox/{conversation}', [InboxController::class, 'show'])->whereNumber('conversation')->name('whatsapp.inbox.show');
    Route::post('inbox/{conversation}/take', [InboxController::class, 'take'])->whereNumber('conversation')->name('whatsapp.inbox.take');
    Route::post('inbox/{conversation}/release', [InboxController::class, 'release'])->whereNumber('conversation')->name('whatsapp.inbox.release');
    Route::post('inbox/{conversation}/reply', [InboxController::class, 'reply'])->whereNumber('conversation')->name('whatsapp.inbox.reply');

    // Panel interno de catálogo (consulta, no se envía al cliente).
    Route::get('catalogue', [CatalogueController::class, 'index'])->name('whatsapp.catalogue');
});

Route::group([
    'middleware' => ['web', 'authh', 'auth', 'SetSessionData', 'language', 'timezone', 'AdminSidebarMenu'],
    'prefix' => 'whatsapp',
], function () {
    Route::get('install', [InstallController::class, 'index']);
    Route::post('install', [InstallController::class, 'install']);
    Route::post('install/uninstall', [InstallController::class, 'uninstall']);
    Route::post('install/update', [InstallController::class, 'update']);
});
