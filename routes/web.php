<?php

use App\Models\ActivityLog;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\WaitListController;
use App\Http\Controllers\ActivityLogController;

Route::get('/', function () {
    return view('welcome');
});

Route::view('/facebook-login', 'facebookLogin');

Route::group(['middleware' => ['auth:sanctum']], function () {

    Route::group(['prefix' => 'setting'], function () {
        Route::post('/', [SettingController::class, 'createOrUpdate']);
        Route::get('/list', [SettingController::class, 'index']);
        Route::delete('/delete', [SettingController::class, 'delete']);
    });

    Route::group(['prefix' => 'activity-log'], function () {
        Route::get('/list', [ActivityLogController::class, 'index'])->name('activity-log.index');
    });

    Route::prefix('/waitlists')->controller(WaitListController::class)->group(function () {
        Route::get('', 'getAllWaitlists')->name('waitlists.index');
        Route::delete('/{waitlist}', 'destroy')->name('waitlists.destroy');
        Route::post('/{waitlist}/reserve', 'reserve')->name('waitlists.reserve');
    });

});
Route::get('/register-webhook', [WebhookController::class, 'registerWebhooks']);

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        $activityLogs = ActivityLog::where('created_at', '>=', now()->subDays(30))->latest()->paginate(10);
        $storeName = config('services.shopify.store_name');

        return view('dashboard', compact('activityLogs', 'storeName'));
    })->name('dashboard');
});
