<?php

use App\Http\Controllers\DraftOrderController;
use App\Http\Controllers\FacebookController;
use App\Http\Controllers\WebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/create-draft-order', [DraftOrderController::class, 'create']);
Route::post('/update-draft-order', [DraftOrderController::class, 'update']);
Route::get('/get-draft-order/{customerId}', [DraftOrderController::class, 'index']);
Route::post('/facebook-authorization', [FacebookController::class, 'createOrUpdateFacebookDetails']);
Route::post('/reserved-products-from-facebook', [DraftOrderController::class, 'reservedProductFromFacebook']);

Route::post('/webhooks', [WebhookController::class, 'processWebhook'])->name('webhook.callback');

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
