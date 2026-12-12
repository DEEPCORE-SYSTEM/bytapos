<?php

use Illuminate\Support\Facades\Route;

// Superadmin (multiempresa) es un módulo de la licencia Bytahex: license.module:superadmin.
Route::get('/pricing', 'Modules\Superadmin\Http\Controllers\PricingController@index')->middleware('license.module:superadmin')->name('pricing');

// Instalación: accesible sin el módulo licenciado para poder actualizar o desinstalar.
// La instalación en sí verifica la licencia en InstallController@index.
Route::group(['middleware' => ['web', 'auth', 'language', 'AdminSidebarMenu', 'superadmin'], 'prefix' => 'superadmin', 'namespace' => 'Modules\Superadmin\Http\Controllers'], function () {
    Route::get('/install', 'InstallController@index');
    Route::post('/install', 'InstallController@install');
    Route::post('/install/update', 'InstallController@update');
    Route::post('/install/uninstall', 'InstallController@uninstall');
});

Route::group(['middleware' => ['web', 'auth', 'language', 'AdminSidebarMenu', 'superadmin', 'license.module:superadmin'], 'prefix' => 'superadmin', 'namespace' => 'Modules\Superadmin\Http\Controllers'], function () {
    Route::get('/', 'SuperadminController@index');
    Route::get('/stats', 'SuperadminController@stats');

    Route::patch('/{business_id}/toggle-active/{is_active}', 'BusinessController@toggleActive');

    Route::get('/users/{business_id}', 'BusinessController@usersList');
    Route::post('/update-password', 'BusinessController@updatePassword');

    Route::resource('/business', 'BusinessController')->except(['update']);
    Route::delete('/business/{id}/destroy', 'BusinessController@destroy');

    Route::resource('/packages', 'PackagesController');
    Route::delete('/packages/{id}/destroy', 'PackagesController@destroy');

    Route::get('/settings', 'SuperadminSettingsController@edit');
    Route::put('/settings', 'SuperadminSettingsController@update');
    Route::get('/edit-subscription/{id}', 'SuperadminSubscriptionsController@editSubscription');
    Route::post('/update-subscription', 'SuperadminSubscriptionsController@updateSubscription');
    Route::resource('/superadmin-subscription', 'SuperadminSubscriptionsController')->except(['destroy']);

    Route::get('/communicator', 'CommunicatorController@index');
    Route::post('/communicator/send', 'CommunicatorController@send');
    Route::get('/communicator/get-history', 'CommunicatorController@getHistory');

    Route::resource('/frontend-pages', 'PageController')->only(['index', 'create', 'store', 'edit', 'update', 'destroy']);
});

Route::group(['middleware' => ['web', 'SetSessionData', 'auth', 'language', 'timezone', 'AdminSidebarMenu', 'license.module:superadmin'],
    'namespace' => 'Modules\Superadmin\Http\Controllers'], function () {
        // Routes related to paypal checkout
        Route::get('/subscription/{package_id}/paypal-express-checkout', 'SubscriptionController@paypalExpressCheckout');

        Route::get('/subscription/post-flutterwave-payment', 'SubscriptionController@postFlutterwavePaymentCallback');

        Route::post('/subscription/pay-stack', 'SubscriptionController@getRedirectToPaystack');
        Route::get('/subscription/post-payment-pay-stack-callback', 'SubscriptionController@postPaymentPaystackCallback');

        Route::get('/subscription/{package_id}/pay', 'SubscriptionController@pay');
        Route::any('/subscription/{package_id}/confirm', 'SubscriptionController@confirm')->name('subscription-confirm');
        Route::get('/all-subscriptions', 'SubscriptionController@allSubscriptions');

        Route::get('/subscription/{package_id}/register-pay', 'SubscriptionController@registerPay')->name('register-pay');

        Route::resource('/subscription', 'SubscriptionController')->only(['index', 'show']);
    });

Route::get('/page/{slug}', 'Modules\Superadmin\Http\Controllers\PageController@showPage')->middleware('license.module:superadmin')->name('frontend-pages');
