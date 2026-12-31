<?php

use App\Http\Controllers\Api\MobileAuthController;
use App\Http\Controllers\Api\MobileShopController;
use Illuminate\Support\Facades\Route;

Route::prefix('mobile')->group(function () {
    Route::get('products/{slug}', [MobileShopController::class, 'product']);
    Route::middleware('throttle:10,1')->group(function () {
        Route::post('register', [MobileAuthController::class, 'register']);
        Route::post('login', [MobileAuthController::class, 'login']);
        Route::post('auth/google', [MobileAuthController::class, 'google']);
    });
    Route::middleware(['auth:sanctum', 'throttle:60,1'])->group(function () {
        Route::get('me', [MobileAuthController::class, 'me']);
        Route::post('logout', [MobileAuthController::class, 'logout']);
        Route::get('orders', [MobileShopController::class, 'orders']);
        Route::get('orders/{number}/tracking', [MobileShopController::class, 'tracking']);
    });
});
