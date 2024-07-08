<?php

use App\Http\Controllers\DraftOrderController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/create-draft-order', [DraftOrderController::class, 'create']);

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
