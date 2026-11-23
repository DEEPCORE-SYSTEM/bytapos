<?php

use Illuminate\Support\Facades\Route;


Route::get('/install-start', 'Install\InstallController@index')->name('install.index');
Route::get('/install/check-server', 'Install\InstallController@checkServer')->name('install.checkServer');
Route::get('/install/details', 'Install\InstallController@details')->name('install.details');
Route::post('/install/post-details', 'Install\InstallController@postDetails')->middleware('throttle:5,1')->name('install.postDetails');
Route::post('/install/install-alternate', 'Install\InstallController@installAlternate')->middleware('throttle:5,1')->name('install.installAlternate');
Route::get('/install/success', 'Install\InstallController@success')->name('install.success');

Route::middleware(['auth', 'superadmin'])->group(function () {
    Route::get('/install/update', 'Install\InstallController@updateConfirmation')->name('install.updateConfirmation');
    Route::post('/install/update', 'Install\InstallController@update')->name('install.update');
});
