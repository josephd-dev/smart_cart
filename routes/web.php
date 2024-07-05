<?php

use App\Http\Controllers\SettingController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\ActivityLogController;

Route::get('/', function () {
    return view('welcome');
});

Route::group(['middleware' => ['auth:sanctum']], function () {

    Route::group(['prefix' => 'setting'], function () {
        Route::post('/create-or-update', [SettingController::class, 'createOrUpdate']);
        Route::get('/list', [SettingController::class, 'index']);
        Route::delete('/{group}/delete', [SettingController::class, 'delete']);
    });
    
    Route::group(['prefix' => 'activity-log'], function () {
         Route::get('/list', [ActivityLogController::class, 'index'])->name('activity-log.index');
    });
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
