<?php

/**
 * Artisan dashboard API — authenticated users are {@see \App\Models\User} (Sanctum).
 */

use App\Http\Controllers\Api\Artisan\AuthController;
use App\Http\Controllers\Api\Artisan\CategoryController;
use App\Http\Controllers\Api\Artisan\OnboardingController as ArtisanOnboardingController;
use App\Http\Controllers\Api\Artisan\OrderController;
use App\Http\Controllers\Api\Artisan\OrderProductionStageController;
use App\Http\Controllers\Api\Artisan\OrderStatusController;
use App\Http\Controllers\Api\Artisan\OrderSubmissionController;
use App\Http\Controllers\Api\Artisan\PostController;
use App\Http\Controllers\Api\Artisan\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('artisan')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/spa/login', [AuthController::class, 'spaLogin']);

    // Applicants can complete onboarding before they have the merchant (artisan) role.
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/onboarding/status', [ArtisanOnboardingController::class, 'status']);
        Route::get('/onboarding', [ArtisanOnboardingController::class, 'show']);
        Route::put('/onboarding', [ArtisanOnboardingController::class, 'update']);
        Route::post('/onboarding/submit', [ArtisanOnboardingController::class, 'submit']);
        Route::post('/onboarding/portfolio', [ArtisanOnboardingController::class, 'uploadPortfolio']);
    });

    // Artisan portal — requires merchant role.
    Route::middleware(['auth:sanctum', 'artisan'])->group(function () {
        Route::get('/user', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/spa/user', [AuthController::class, 'me']);
        Route::post('/spa/logout', [AuthController::class, 'spaLogout']);

        Route::post('/products/custom', [ProductController::class, 'storeCustom']);
        Route::post('/products/custom/{id}', [ProductController::class, 'updateCustom']);
        Route::post('/products/jewellery', [ProductController::class, 'storeJewellery']);
        Route::post('/products/jewellery/{id}', [ProductController::class, 'updateJewellery'])->whereNumber('id');

        Route::get('/posts', [PostController::class, 'index']);
        Route::get('/posts/{id}', [PostController::class, 'show'])->whereNumber('id');
        Route::post('/posts', [PostController::class, 'store']);
        Route::post('/posts/{id}', [PostController::class, 'update'])->whereNumber('id');
        Route::delete('/posts/{id}', [PostController::class, 'destroy'])->whereNumber('id');

        Route::get('/categories', [CategoryController::class, 'index']);
        Route::get('/categories/parent-options', [CategoryController::class, 'parentOptions']);
        Route::post('/categories', [CategoryController::class, 'store']);
        Route::post('/categories/{id}', [CategoryController::class, 'update'])->whereNumber('id');
        Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])->whereNumber('id');
        Route::post('/categories/{id}/toggle-status', [CategoryController::class, 'toggleStatus'])->whereNumber('id');

        Route::get('/orders', [OrderController::class, 'index']);
        Route::get('/orders/{orderId}/items', [OrderController::class, 'items'])->whereNumber('orderId');
        Route::get('/order-items/{orderItemId}/details', [OrderController::class, 'show'])->whereNumber('orderItemId');
        Route::get('/order-items/{orderItemId}/manage', [OrderController::class, 'manage'])->whereNumber('orderItemId');

        Route::post('/order-items/{orderItemId}/status', [OrderStatusController::class, 'updateStatus'])->whereNumber('orderItemId');
        Route::post('/order-items/{orderItemId}/shipped', [OrderStatusController::class, 'markAsShipped'])->whereNumber('orderItemId');
        Route::post('/order-items/{orderItemId}/completed', [OrderStatusController::class, 'markAsCompleted'])->whereNumber('orderItemId');
        Route::post('/order-items/{orderItemId}/processing', [OrderStatusController::class, 'markAsProcessing'])->whereNumber('orderItemId');

        Route::post('/order-items/{orderItemId}/submissions/cad', [OrderSubmissionController::class, 'submitCad'])->whereNumber('orderItemId');
        Route::post('/order-items/{orderItemId}/submissions/diamond-sourced', [OrderSubmissionController::class, 'submitDiamondSourced'])->whereNumber('orderItemId');
        Route::post('/order-items/{orderItemId}/submissions/ring-status', [OrderSubmissionController::class, 'submitRingStatus'])->whereNumber('orderItemId');
        Route::post('/order-items/{orderItemId}/submissions/certification', [OrderSubmissionController::class, 'submitCertification'])->whereNumber('orderItemId');
        Route::post('/order-items/{orderItemId}/submissions/final-product', [OrderSubmissionController::class, 'submitFinalProduct'])->whereNumber('orderItemId');
        Route::post('/order-items/{orderItemId}/submissions/product-verified', [OrderSubmissionController::class, 'submitProductVerified'])->whereNumber('orderItemId');
        Route::post('/order-items/{orderItemId}/submissions/shipping', [OrderSubmissionController::class, 'submitShipping'])->whereNumber('orderItemId');
        Route::post('/order-items/{orderItemId}/submissions/delivered', [OrderSubmissionController::class, 'submitDelivered'])->whereNumber('orderItemId');
        Route::post('/order-items/{orderItemId}/submissions/production-stages/{orderStageId}', [OrderSubmissionController::class, 'submitProductionStage'])->whereNumber(['orderItemId', 'orderStageId']);
        Route::post('/order-items/{orderItemId}/production-stages', [OrderProductionStageController::class, 'store'])->whereNumber('orderItemId');
        Route::get('/order-items/{orderItemId}/submissions/{stageType?}', [OrderSubmissionController::class, 'getSubmissions'])->whereNumber('orderItemId');
    });
});
