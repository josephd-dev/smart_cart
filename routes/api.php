<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\WaitListController;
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

Route::prefix('/customer/{facebookCustomer}')->controller(FacebookReservationController::class)->group(function () {
    Route::post('/reserve-product', 'reservedProductFromFacebook');
});

Route::prefix('/waitlists')->controller(WaitListController::class)->group(function () {
    Route::get('/{customerId}', 'index');
    Route::post('/{customer}/products', 'addProductFromFacebookToWishlist');
    Route::post('/reserve-product', 'reserveProductFromWaitList');
});

Route::post('/webhooks', [WebhookController::class, 'processWebhook'])->name('webhook.callback');
