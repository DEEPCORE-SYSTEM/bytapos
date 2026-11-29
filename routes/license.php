<?php

use App\Http\Controllers\Licensing\LicenseController;
use Illuminate\Support\Facades\Route;

// Gestión de la licencia Bytahex. Exenta de EnsureValidLicense (debe funcionar sin licencia).
Route::middleware(['auth'])->prefix('bytahex/license')->name('license.')->group(function () {
    Route::get('/', [LicenseController::class, 'show'])->name('show');
    Route::post('activate', [LicenseController::class, 'activate'])->middleware('throttle:5,1')->name('activate');
    Route::post('refresh', [LicenseController::class, 'refresh'])->middleware('throttle:5,1')->name('refresh');
    Route::post('deactivate', [LicenseController::class, 'deactivate'])->middleware('throttle:3,1')->name('deactivate');
});
