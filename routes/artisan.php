<?php

/**
 * Artisan dashboard API — authenticated users are {@see \App\Models\User} (Sanctum).
 */

use App\Http\Controllers\Api\Artisan\AuthController;
use App\Http\Controllers\Api\Artisan\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('artisan')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/spa/login', [AuthController::class, 'spaLogin']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/user', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/spa/user', [AuthController::class, 'me']);
        Route::post('/spa/logout', [AuthController::class, 'spaLogout']);

        Route::post('/products/custom', [ProductController::class, 'storeCustom']);
        Route::post('/products/custom/{id}', [ProductController::class, 'updateCustom']);
    });
});
