<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DraftOrderController;
use App\Http\Controllers\FacebookReservationController;

Route::controller(DraftOrderController::class)->group(function () {
    Route::get('/draft-orders/{customerId}', 'index');
    Route::post('/draft-orders', 'create');
    Route::post('/update-draft-order', 'update');
});

Route::prefix('/customer')->controller(CustomerController::class)->group(function () {
    Route::get('', 'show');
    Route::post('', 'store');
    Route::delete('', 'destroy');
});

Route::post('/customer/{facebookCustomer}/reserve-product', [FacebookReservationController::class, 'reservedProductFromFacebook']);

Route::post('/webhooks', [WebhookController::class, 'processWebhook'])->name('webhook.callback');
