<?php

use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\StorefrontController;
use Illuminate\Support\Facades\Route;

Route::get('/storefront', StorefrontController::class);
Route::get('/products/{slug}', [StorefrontController::class, 'show']);
Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:10,1');
