<?php

use Illuminate\Support\Facades\Route;
use Modules\Ecommerce\Http\Middleware\AuthenticateStorefrontCustomer;

/*
| Tienda única de empresa: las URLs públicas ya no llevan sucursal.
| El catálogo reúne los productos de todas las sucursales habilitadas y cada
| pedido descuenta inventario de la sucursal desde la que se despacha.
*/
Route::group([
    'middleware' => ['module.installed:Ecommerce', 'subscription.module:ecommerce_module,business_id', 'license.module:ecommerce'],
    'namespace' => '\Modules\Ecommerce\Http\Controllers',
], function () {
    Route::get('/shop/{business_id}', 'StorefrontController@landing')->name('ecommerce.storefront');
    Route::get('/shop/{business_id}/ingresar', 'StorefrontController@loginPage')->name('ecommerce.storefront.login');
    Route::get('/shop/{business_id}/registro', 'StorefrontController@registerPage')->name('ecommerce.storefront.register');
    Route::get('/shop/{business_id}/product/{product_id}', 'StorefrontController@show')->name('ecommerce.product.show');
    Route::get('/shop/{business_id}/cart', 'StorefrontController@cart')->name('ecommerce.cart');
    Route::post('/shop/{business_id}/cart/items', 'StorefrontController@addToCart')->middleware('throttle:shop-cart')->name('ecommerce.cart.add');
    Route::post('/shop/{business_id}/cart/items/{variation_id}', 'StorefrontController@updateCartItem')->middleware('throttle:shop-cart')->name('ecommerce.cart.update');
    Route::delete('/shop/{business_id}/cart/items/{variation_id}', 'StorefrontController@removeFromCart')->middleware('throttle:shop-cart')->name('ecommerce.cart.remove');
    Route::post('/shop/{business_id}/checkout', 'StorefrontController@checkout')
        ->middleware(AuthenticateStorefrontCustomer::class)
        ->name('ecommerce.checkout');
    Route::post('/shop/{business_id}/quote', 'StorefrontController@requestQuotation')
        ->middleware('throttle:shop-quote')
        ->name('ecommerce.quote.request');
    Route::get('/shop/{business_id}/catalog', 'StorefrontController@catalog')->name('ecommerce.storefront.catalog');
    Route::get('/shop/{business_id}/recuperar-password', 'StorefrontController@forgotPasswordPage')->name('ecommerce.storefront.password.request');
    Route::post('/shop/{business_id}/recuperar-password', 'StorefrontController@sendResetLink')
        ->middleware('throttle:shop-auth')
        ->name('ecommerce.storefront.password.email');
    Route::get('/shop/{business_id}/restablecer-password/{token}', 'StorefrontController@resetPasswordPage')
        ->where('token', '[A-Za-z0-9]{64}')
        ->middleware('throttle:shop-auth')
        ->name('ecommerce.storefront.password.reset');
    Route::post('/shop/{business_id}/restablecer-password', 'StorefrontController@resetPassword')
        ->middleware('throttle:shop-auth')
        ->name('ecommerce.storefront.password.update');

    Route::middleware(AuthenticateStorefrontCustomer::class)->group(function () {
        Route::post('/shop/{business_id}/salir', 'StorefrontController@logout')->name('ecommerce.storefront.logout');
        Route::get('/shop/{business_id}/mi-cuenta', 'StorefrontController@account')->name('ecommerce.storefront.account');
        Route::post('/shop/{business_id}/mi-cuenta/actualizar', 'StorefrontController@updateAccountProfile')->name('ecommerce.storefront.account.update');
        Route::post('/shop/{business_id}/mi-cuenta/preferencias', 'StorefrontController@updateAccountPreferences')->middleware(['module.installed:Ai', 'subscription.module:ai_module,business_id', 'license.module:ai'])->name('ecommerce.storefront.account.preferences');
        Route::post('/shop/{business_id}/quote/{quotation_id}/continue', 'StorefrontController@continueQuotation')->name('ecommerce.quote.continue');
        Route::get('/shop/{business_id}/order-success/{order_number}', 'StorefrontController@orderSuccess')->name('ecommerce.order.success');
        Route::post('/shop/{business_id}/orders/{order_number}/payment-proof', 'StorefrontController@uploadPaymentProof')
            ->middleware('throttle:shop-account')
            ->name('ecommerce.order.payment-proof.store');
        Route::get('/shop/{business_id}/orders/{order_number}/payment-proof', 'StorefrontController@downloadPaymentProof')
            ->middleware('throttle:shop-account')
            ->name('ecommerce.order.payment-proof.download');
    });

    // Login y registro: límite alto de respaldo. Las contraseñas incorrectas se
    // limitan aparte (10 fallos por minuto por correo + IP) en StorefrontController::login.
    Route::middleware('throttle:shop-auth')->group(function () {
        Route::post('/shop/{business_id}/ingresar', 'StorefrontController@login')->name('ecommerce.storefront.login.submit');
        Route::post('/shop/{business_id}/registro', 'StorefrontController@register')->name('ecommerce.storefront.register.submit');
    });

    // Las rutas de "Soporte IA" y "Visión IA" (módulo Ai) se retiraron de la tienda:
    // dependían de una sucursal en la URL y el módulo Ai no se usa.
});

Route::group([
    'middleware' => ['web', 'module.installed:Ecommerce', 'auth', 'SetSessionData', 'subscription.module:ecommerce_module', 'license.module:ecommerce', 'language', 'timezone', 'AdminSidebarMenu'],
    'namespace' => '\Modules\Ecommerce\Http\Controllers',
    'prefix' => 'ecommerce',
], function () {
    Route::get('/', 'EcommerceController@index')->name('ecommerce.index');
    Route::get('/settings', 'EcommerceController@settings')->name('ecommerce.settings');
    Route::post('/settings', 'EcommerceController@updateSettings')->name('ecommerce.settings.update');
    Route::get('/ai', 'EcommerceAiController@index')->middleware(['module.installed:Ai', 'subscription.module:ai_module', 'license.module:ai'])->name('ecommerce.ai.index');
    Route::post('/ai', 'EcommerceAiController@update')->middleware(['module.installed:Ai', 'subscription.module:ai_module', 'license.module:ai'])->name('ecommerce.ai.update');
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
