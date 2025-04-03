<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\WebhookController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\WishlistController;
use App\Http\Controllers\DraftOrderController;

Route::get('/draft-orders/{customerId}', [DraftOrderController::class, 'index']);
Route::post('/draft-orders', [DraftOrderController::class, 'create']);
Route::post('/update-draft-order', [DraftOrderController::class, 'update']);

Route::get('/customer', [CustomerController::class, 'show']);
Route::post('/customer', [CustomerController::class, 'store']);
Route::delete('/customer', [CustomerController::class, 'destroy']);

Route::post('/customer/{facebookCustomer}/reserve-product', [DraftOrderController::class, 'reservedProductFromFacebook']);

Route::post('/customer/{facebookCustomer}/wishlist/add-product', [WishlistController::class, 'addProductFromFacebookToWishlist']);

Route::post('/webhooks', [WebhookController::class, 'processWebhook'])->name('webhook.callback');
