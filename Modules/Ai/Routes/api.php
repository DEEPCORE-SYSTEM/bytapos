<?php

Route::group([
    'middleware' => ['api', 'module.installed:Ai', 'auth:api', 'subscription.module:ai_module', 'license.module:ai', 'throttle:20,1'],
    'namespace' => '\\Modules\\Ai\\Http\\Controllers',
    'prefix' => 'ai',
], function () {
    Route::post('/support', 'AiSupportApiController@support')->name('ai.api.support');
});
