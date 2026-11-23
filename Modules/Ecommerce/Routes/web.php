<?php

use Illuminate\Support\Facades\Route;

Route::group([
    'middleware' => ['module.installed:Ecommerce', 'subscription.module:ecommerce_module,business_id'],
    'namespace' => '\Modules\Ecommerce\Http\Controllers',
], function () {
    Route::get('/shop/{business_id}', 'StorefrontController@businessStore')->name('ecommerce.storefront.business');
    Route::get('/shop/{business_id}/{location_id}', 'StorefrontController@index')->name('ecommerce.storefront');
    Route::get('/shop/{business_id}/{location_id}/ingresar', 'StorefrontController@loginPage')->name('ecommerce.storefront.login');
    Route::get('/shop/{business_id}/{location_id}/registro', 'StorefrontController@registerPage')->name('ecommerce.storefront.register');
    Route::get('/shop/{business_id}/{location_id}/product/{product_id}', 'StorefrontController@show')->name('ecommerce.product.show');
    Route::get('/shop/{business_id}/{location_id}/cart', 'StorefrontController@cart')->name('ecommerce.cart');
    Route::post('/shop/{business_id}/{location_id}/cart/items', 'StorefrontController@addToCart')->middleware('throttle:60,1')->name('ecommerce.cart.add');
    Route::post('/shop/{business_id}/{location_id}/cart/items/{variation_id}', 'StorefrontController@updateCartItem')->middleware('throttle:60,1')->name('ecommerce.cart.update');
    Route::delete('/shop/{business_id}/{location_id}/cart/items/{variation_id}', 'StorefrontController@removeFromCart')->middleware('throttle:60,1')->name('ecommerce.cart.remove');
    Route::post('/shop/{business_id}/{location_id}/checkout', 'StorefrontController@checkout')
        ->middleware('customer.auth')
        ->name('ecommerce.checkout');
    Route::post('/shop/{business_id}/{location_id}/quote', 'StorefrontController@requestQuotation')
        ->middleware('throttle:10,1')
        ->name('ecommerce.quote.request');
    Route::get('/shop/{business_id}/{location_id}/soporte-ia', '\Modules\Ai\Http\Controllers\AiStorefrontController@soporteIaPage')->middleware(['module.installed:Ai', 'subscription.module:ai_module,business_id'])->name('ecommerce.storefront.soporte-ia');
    Route::get('/shop/{business_id}/{location_id}/vision-ia', '\Modules\Ai\Http\Controllers\AiStorefrontController@visionIaPage')->middleware(['module.installed:Ai', 'subscription.module:ai_module,business_id'])->name('ecommerce.storefront.vision-ia');
    Route::get('/shop/{business_id}/{location_id}/catalog', 'StorefrontController@catalog')->name('ecommerce.storefront.catalog');
    Route::get('/shop/{business_id}/{location_id}/recuperar-password', 'StorefrontController@forgotPasswordPage')->name('ecommerce.storefront.password.request');
    Route::post('/shop/{business_id}/{location_id}/recuperar-password', 'StorefrontController@sendResetLink')
        ->middleware('throttle:5,1')
        ->name('ecommerce.storefront.password.email');
    Route::get('/shop/{business_id}/{location_id}/restablecer-password/{token}', 'StorefrontController@resetPasswordPage')
        ->where('token', '[A-Za-z0-9]{64}')
        ->middleware('throttle:20,1')
        ->name('ecommerce.storefront.password.reset');
    Route::post('/shop/{business_id}/{location_id}/restablecer-password', 'StorefrontController@resetPassword')
        ->middleware('throttle:5,1')
        ->name('ecommerce.storefront.password.update');

    Route::middleware('customer.auth')->group(function () {
        Route::post('/shop/{business_id}/{location_id}/salir', 'StorefrontController@logout')->name('ecommerce.storefront.logout');
        Route::get('/shop/{business_id}/{location_id}/mi-cuenta', 'StorefrontController@account')->name('ecommerce.storefront.account');
        Route::post('/shop/{business_id}/{location_id}/mi-cuenta/actualizar', 'StorefrontController@updateAccountProfile')->name('ecommerce.storefront.account.update');
        Route::post('/shop/{business_id}/{location_id}/mi-cuenta/preferencias', 'StorefrontController@updateAccountPreferences')->middleware(['module.installed:Ai', 'subscription.module:ai_module,business_id'])->name('ecommerce.storefront.account.preferences');
        Route::delete('/shop/{business_id}/{location_id}/mi-cuenta/historial-ia', '\Modules\Ai\Http\Controllers\AiStorefrontController@deleteHistory')->middleware(['module.installed:Ai', 'subscription.module:ai_module,business_id'])->name('ecommerce.storefront.ai.history.delete');
        Route::post('/shop/{business_id}/{location_id}/quote/{quotation_id}/continue', 'StorefrontController@continueQuotation')->name('ecommerce.quote.continue');
        Route::get('/shop/{business_id}/{location_id}/order-success/{order_number}', 'StorefrontController@orderSuccess')->name('ecommerce.order.success');
        Route::post('/shop/{business_id}/{location_id}/orders/{order_number}/payment-proof', 'StorefrontController@uploadPaymentProof')
            ->middleware('throttle:5,1')
            ->name('ecommerce.order.payment-proof.store');
        Route::get('/shop/{business_id}/{location_id}/orders/{order_number}/payment-proof', 'StorefrontController@downloadPaymentProof')
            ->middleware('throttle:20,1')
            ->name('ecommerce.order.payment-proof.download');
    });

    // Throttle 5/min on login and register to prevent brute force
    Route::middleware('throttle:5,1')->group(function () {
        Route::post('/shop/{business_id}/{location_id}/ingresar', 'StorefrontController@login')->name('ecommerce.storefront.login.submit');
        Route::post('/shop/{business_id}/{location_id}/registro', 'StorefrontController@register')->name('ecommerce.storefront.register.submit');
    });

    // AI endpoints handled by AI module — 5 requests per minute per IP
    Route::middleware(['module.installed:Ai', 'subscription.module:ai_module,business_id', 'throttle:5,1'])->group(function () {
        Route::post('/shop/{business_id}/{location_id}/ai/support', '\Modules\Ai\Http\Controllers\AiStorefrontController@support')->name('ecommerce.storefront.ai.support');
        Route::post('/shop/{business_id}/{location_id}/ai/vision', '\Modules\Ai\Http\Controllers\AiStorefrontController@vision')->name('ecommerce.storefront.ai.vision');
    });
    Route::get('/shop/{business_id}/{location_id}/ai/history', '\Modules\Ai\Http\Controllers\AiStorefrontController@history')->middleware(['customer.auth', 'module.installed:Ai', 'subscription.module:ai_module,business_id', 'throttle:30,1'])->name('ecommerce.storefront.ai.history');
    Route::post('/shop/{business_id}/{location_id}/ai/new-conversation', '\Modules\Ai\Http\Controllers\AiStorefrontController@newConversation')->middleware(['customer.auth', 'module.installed:Ai', 'subscription.module:ai_module,business_id', 'throttle:10,1'])->name('ecommerce.storefront.ai.new-conversation');
});

Route::group([
    'middleware' => ['web', 'module.installed:Ecommerce', 'auth', 'SetSessionData', 'subscription.module:ecommerce_module', 'language', 'timezone', 'AdminSidebarMenu'],
    'namespace' => '\Modules\Ecommerce\Http\Controllers',
    'prefix' => 'ecommerce',
], function () {
    Route::get('/', 'EcommerceController@index')->name('ecommerce.index');
    Route::get('/settings', 'EcommerceController@settings')->name('ecommerce.settings');
    Route::post('/settings', 'EcommerceController@updateSettings')->name('ecommerce.settings.update');
    Route::get('/ai', 'EcommerceAiController@index')->middleware(['module.installed:Ai', 'subscription.module:ai_module'])->name('ecommerce.ai.index');
    Route::post('/ai', 'EcommerceAiController@update')->middleware(['module.installed:Ai', 'subscription.module:ai_module'])->name('ecommerce.ai.update');
    Route::get('/orders', 'EcommerceOrderController@index')->name('ecommerce.orders.index');
    Route::get('/orders/kanban', 'EcommerceOrderController@kanban')->name('ecommerce.orders.kanban');
    Route::post('/orders/batch-update-status', 'EcommerceOrderController@batchUpdateStatus')->name('ecommerce.orders.batch-update-status');
    Route::post('/orders/{order}/quick-update-status', 'EcommerceOrderController@quickUpdateStatus')->name('ecommerce.orders.quick-update-status');
    Route::get('/orders/{order}', 'EcommerceOrderController@show')->name('ecommerce.orders.show');
    Route::match(['put', 'patch'], '/orders/{order}', 'EcommerceOrderController@update')->name('ecommerce.orders.update');
    Route::get('/orders/{order}/payment-proof', 'EcommerceOrderController@downloadPaymentProof')->name('ecommerce.orders.payment-proof');
    Route::post('/orders/{order}/payment/approve', 'EcommerceOrderController@approvePayment')->name('ecommerce.orders.payment.approve');
    Route::post('/orders/{order}/payment/reject', 'EcommerceOrderController@rejectPayment')->name('ecommerce.orders.payment.reject');

});

Route::group([
    'middleware' => ['web', 'auth', 'SetSessionData', 'language', 'timezone', 'AdminSidebarMenu'],
    'namespace' => '\Modules\Ecommerce\Http\Controllers',
    'prefix' => 'ecommerce',
], function () {
    Route::get('/install', 'InstallController@index');
    Route::post('/install', 'InstallController@install');
    Route::post('/install/uninstall', 'InstallController@uninstall');
    Route::post('/install/update', 'InstallController@update');
});
