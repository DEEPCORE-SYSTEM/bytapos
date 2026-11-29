<?php

Route::group([
    'middleware' => ['web', 'module.installed:Ai', 'auth', 'SetSessionData', 'subscription.module:ai_module', 'license.module:ai', 'language', 'timezone', 'AdminSidebarMenu'],
    'namespace' => '\\Modules\\Ai\\Http\\Controllers',
    'prefix' => 'ai',
], function () {
    Route::get('/', 'AiController@index')->name('ai.index');
    Route::get('/commercial', 'AiController@commercial')->name('ai.commercial');
    Route::get('/lab', 'AiLabController@index')->name('ai.lab.index');
    Route::post('/lab/support', 'AiLabController@support')->name('ai.lab.support');
    Route::post('/lab/vision', 'AiLabController@vision')->name('ai.lab.vision');
    Route::get('/settings', 'AiController@settings')->name('ai.settings');
    Route::post('/settings', 'AiController@updateSettings')->name('ai.settings.update');
    Route::post('/settings/provider-models', 'AiController@providerModels')->name('ai.settings.provider_models');
    Route::get('/documents', 'AiController@documents')->name('ai.documents.index');
    Route::post('/documents', 'AiController@storeDocument')->name('ai.documents.store');
    Route::get('/datasets', 'AiController@datasets')->name('ai.datasets.index');
    Route::post('/datasets', 'AiController@storeDataset')->name('ai.datasets.store');
    Route::get('/runs', 'AiController@runs')->name('ai.runs.index');
    Route::post('/runs', 'AiController@storeRun')->name('ai.runs.store');
    Route::post('/runs/{run}/sync', 'AiController@syncRun')->name('ai.runs.sync');
    Route::post('/repair/job-sheets/{jobSheet}/analyze', 'RepairVisionController@store')->name('ai.repair.job_sheets.analyze');
});

Route::group([
    'middleware' => ['web', 'auth', 'SetSessionData', 'language', 'timezone', 'AdminSidebarMenu'],
    'namespace' => '\\Modules\\Ai\\Http\\Controllers',
    'prefix' => 'ai',
], function () {
    Route::get('/install', 'InstallController@index');
    Route::post('/install', 'InstallController@install');
    Route::post('/install/uninstall', 'InstallController@uninstall');
    Route::post('/install/update', 'InstallController@update');
});
