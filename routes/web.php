<?php

use App\Http\Controllers\SettingController;
use App\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::group(['middleware' => ['auth:sanctum']], function () {

    Route::group(['prefix' => 'setting'], function () {
        Route::post('/create-or-update', [SettingController::class, 'createOrUpdate']);
        Route::get('/list', [SettingController::class, 'index']);
        Route::delete('/delete', [SettingController::class, 'delete']);
    });

    Route::get('/register-webhook', [WebhookController::class, 'registerWebhooks']);

});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});
