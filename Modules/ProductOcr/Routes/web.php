<?php
use Illuminate\Support\Facades\Route;
use Modules\ProductOcr\Http\Controllers\ProductOcrController;
use Modules\ProductOcr\Http\Controllers\InstallController;

Route::group(['middleware' => ['web', 'auth', 'SetSessionData'], 'prefix' => 'product-ocr'], function () {
    Route::get('install', [InstallController::class, 'index'])->name('productocr.install.form');
    Route::post('install', [InstallController::class, 'install'])->name('productocr.install');
    Route::post('update', [InstallController::class, 'update'])->name('productocr.update');
    Route::post('uninstall', [InstallController::class, 'uninstall'])->name('productocr.uninstall');
});

Route::group(['middleware' => ['web', 'auth', 'SetSessionData', 'module.installed:ProductOcr', 'subscription.module:productocr_module', 'license.module:productocr', 'throttle:20,1'], 'prefix' => 'product-ocr'], function () {
    Route::post('analyze', [ProductOcrController::class, 'analyze'])->name('productocr.analyze');
    Route::post('clean', [ProductOcrController::class, 'clean'])->name('productocr.clean');
});
