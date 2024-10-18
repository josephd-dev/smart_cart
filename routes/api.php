<?php

use App\Http\Controllers\DraftOrderController;
use App\Http\Controllers\FacebookController;
use App\Http\Controllers\WebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/create-draft-order', [DraftOrderController::class, 'create']);
Route::post('/update-draft-order', [DraftOrderController::class, 'update']);
Route::get('/get-draft-order/{customerId}', [DraftOrderController::class, 'index']);

Route::get('/facebook-account/{customerFacebookAccount:shopify_id}', [FacebookController::class, 'show']);
Route::post('/facebook-account', [FacebookController::class, 'store']);
Route::post('/facebook-account-with-name', [FacebookController::class, 'authorizeWithNameAutomatically']);

Route::post('/reserve-product', [DraftOrderController::class, 'reservedProductFromFacebook']);
Route::get('/check-user-facebook-authorize/{name}', [FacebookController::class, 'checkUserIsFacebookAuthorized']);

Route::post('/webhooks', [WebhookController::class, 'processWebhook'])->name('webhook.callback');

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
