<?php

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

// Ruta para evitar error 404 cuando el navegador intenta cargar /productcatalogue
// Esta ruta debe estar antes de los grupos de rutas para que se evalúe primero
Route::middleware(['web'])->get('/productcatalogue', function () {
    // Devolver un 204 No Content para evitar el error 404 sin redirigir
    // El navegador dejará de intentar cargar este recurso
    return response('', 204);
})->name('productcatalogue.redirect');

Route::group(['middleware' => ['subscription.module:productcatalogue_module,business_id', 'license.module:productcatalogue'], 'namespace' => '\Modules\ProductCatalogue\Http\Controllers'], function () {
    Route::get('/catalogue/{business_id}/{location_id}', 'ProductCatalogueController@index');
    Route::get('/show-catalogue/{business_id}/{product_id}', 'ProductCatalogueController@show');
});

Route::group(['middleware' => ['web', 'authh', 'auth', 'SetSessionData', 'subscription.module:productcatalogue_module', 'license.module:productcatalogue', 'language', 'timezone', 'AdminSidebarMenu'], 'namespace' => '\Modules\ProductCatalogue\Http\Controllers', 'prefix' => 'product-catalogue'], function () {
    Route::get('catalogue-qr', 'ProductCatalogueController@generateQr')->name('catalogue-qr');

    Route::get('install', 'InstallController@index');
    Route::post('install', 'InstallController@install');
    Route::post('install/uninstall', 'InstallController@uninstall');
    Route::post('install/update', 'InstallController@update');
});
