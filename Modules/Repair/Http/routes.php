<?php

// Redirección para evitar error 404 cuando el navegador intenta cargar /repair
// Esta ruta debe estar antes de los grupos de rutas para que se evalúe primero
Route::middleware(['web'])->get('/repair', function () {
    // Si el usuario está autenticado, redirigir a la página del dashboard de repair
    if (auth()->check()) {
        return redirect()->action('\Modules\Repair\Http\Controllers\DashboardController@index');
    }

    // Si no está autenticado, redirigir al inicio
    return redirect()->to('/');
})->name('repair.redirect');

Route::middleware(['web', 'throttle:10,1', 'license.module:repair'])->group(function () {
    Route::get('/repair-status', 'Modules\Repair\Http\Controllers\CustomerRepairStatusController@index')->name('repair-status');
    Route::post('/post-repair-status', 'Modules\Repair\Http\Controllers\CustomerRepairStatusController@postRepairStatus')
        ->middleware('throttle:5,1')
        ->name('post-repair-status');
});
Route::group(['middleware' => ['web', 'authh', 'auth', 'SetSessionData', 'subscription.module:repair_module', 'license.module:repair', 'language', 'timezone', 'AdminSidebarMenu'], 'prefix' => 'repair', 'namespace' => 'Modules\Repair\Http\Controllers'], function () {
    Route::get('edit-repair/{id}/status', 'RepairController@editRepairStatus');
    Route::post('update-repair-status', 'RepairController@updateRepairStatus');
    Route::delete('delete-media/{id}', 'RepairController@deleteMedia');
    Route::get('print-label/{id}', 'RepairController@printLabel');
    Route::get('print-repair/{transaction_id}/customer-copy', 'RepairController@printCustomerCopy')->name('repair.customerCopy');
    Route::resource('/repair', 'RepairController')->only(['index', 'show']);
    Route::resource('/status', 'RepairStatusController')->only(['index', 'create', 'store', 'edit', 'update']);

    Route::resource('/repair-settings', 'RepairSettingsController', ['only' => ['index', 'store']]);

    Route::get('/install', 'InstallController@index');
    Route::post('/install', 'InstallController@install');
    Route::post('/install/uninstall', 'InstallController@uninstall');
    Route::post('/install/update', 'InstallController@update');

    Route::get('get-device-models', 'DeviceModelController@getDeviceModels');
    Route::get('models-repair-checklist', 'DeviceModelController@getRepairChecklists');
    Route::resource('device-models', 'DeviceModelController')->except(['show']);
    Route::resource('dashboard', 'DashboardController')->except(['store', 'update', 'destroy']);

    Route::post('job-sheet-post-upload-docs', 'JobSheetController@postUploadDocs');
    Route::get('job-sheet/{id}/upload-docs', 'JobSheetController@getUploadDocs');
    Route::get('job-sheet/print/{id}', 'JobSheetController@print');
    Route::delete('job-sheet/delete/{id}/image', 'JobSheetController@deleteJobSheetImage');
    Route::get('job-sheet/{id}/status', 'JobSheetController@editStatus');
    Route::put('job-sheet-update/{id}/status', 'JobSheetController@updateStatus');
    Route::get('job-sheet/add-parts/{id}', 'JobSheetController@addParts');
    Route::post('job-sheet/save-parts/{id}', 'JobSheetController@saveParts');
    Route::post('job-sheet/get-part-row', 'JobSheetController@jobsheetPartRow');
    // Accept submissions from forms opened before the canonical store URL was fixed.
    Route::post('job-sheet/store', 'JobSheetController@store')->name('job-sheet.store-legacy');
    Route::resource('job-sheet', 'JobSheetController');
});
