<?php

/**
 * Artisan dashboard API — authenticated users are {@see \App\Models\User} (Sanctum).
 */

use App\Http\Controllers\Api\Artisan\AuthController;
use App\Http\Controllers\Api\Artisan\CategoryController;
use App\Http\Controllers\Api\Artisan\ImportTokenController;
use App\Http\Controllers\Api\Artisan\OnboardingController as ArtisanOnboardingController;
use App\Http\Controllers\Api\Artisan\OrderController;
use App\Http\Controllers\Api\Artisan\OrderProductionStageController;
use App\Http\Controllers\Api\Artisan\OrderStatusController;
use App\Http\Controllers\Api\Artisan\OrderSubmissionController;
use App\Http\Controllers\Api\Artisan\PostController;
use App\Http\Controllers\Api\Artisan\ProductController;
use App\Http\Controllers\Api\Artisan\TagController;
use Illuminate\Support\Facades\Route;

Route::prefix('artisan')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('throttle:10,1,artisan-login');
    Route::post('/spa/login', [AuthController::class, 'spaLogin'])
        ->middleware('throttle:10,1,artisan-login');
    Route::post('/import/token', [ImportTokenController::class, 'store'])
        ->middleware('throttle:10,1,artisan-import-token');

    // Applicants can complete onboarding before they have the merchant (artisan) role.
    Route::middleware('auth:sanctum')->group(function () {
        Route::middleware('permission:artisan_application.view,web')->group(function () {
            Route::get('/onboarding/status', [ArtisanOnboardingController::class, 'status']);
            Route::get('/onboarding', [ArtisanOnboardingController::class, 'show']);
        });

        Route::middleware('permission:artisan_application.update,web')->group(function () {
            Route::put('/onboarding', [ArtisanOnboardingController::class, 'update']);
            Route::post('/onboarding/portfolio', [ArtisanOnboardingController::class, 'uploadPortfolio']);
        });

        Route::post('/onboarding/submit', [ArtisanOnboardingController::class, 'submit'])
            ->middleware('permission:artisan_application.submit,web');
    });

    // Artisan portal — requires merchant role + granular permissions.
    Route::middleware(['auth:sanctum', 'artisan'])->group(function () {
        Route::middleware('permission:artisan.access,web')->group(function () {
            Route::get('/user', [AuthController::class, 'me']);
            Route::post('/logout', [AuthController::class, 'logout']);
            Route::get('/spa/user', [AuthController::class, 'me']);
            Route::post('/spa/logout', [AuthController::class, 'spaLogout']);
        });

        Route::get('/products', [ProductController::class, 'index'])
            ->middleware('permission:artisan.products.create|artisan.products.update,web');
        Route::get('/products/{id}', [ProductController::class, 'show'])
            ->middleware('permission:artisan.products.create|artisan.products.update,web')
            ->whereNumber('id');

        Route::middleware('permission:artisan.products.create,web')->group(function () {
            Route::get('/products/listing/form-options', [ProductController::class, 'listingFormOptions']);
            Route::post('/products/listing', [ProductController::class, 'storeListing']);
            Route::post('/products/custom', [ProductController::class, 'storeCustom']);
            Route::post('/products/jewellery', [ProductController::class, 'storeJewellery']);
        });

        Route::middleware('permission:artisan.products.update,web')->group(function () {
            Route::post('/products/listing/{id}', [ProductController::class, 'updateListing'])->whereNumber('id');
            Route::post('/products/custom/{id}', [ProductController::class, 'updateCustom']);
            Route::post('/products/jewellery/{id}', [ProductController::class, 'updateJewellery'])->whereNumber('id');
        });

        Route::middleware('permission:artisan.products.delete,web')->group(function () {
            Route::delete('/products/{id}', [ProductController::class, 'destroy'])->whereNumber('id');
            Route::post('/products/bulk-delete', [ProductController::class, 'bulkDestroy']);
        });

        Route::post('/tags', [TagController::class, 'store'])
            ->middleware('permission:artisan.products.create|artisan.products.update,web');

        Route::middleware('permission:artisan.posts.view,web')->group(function () {
            Route::get('/posts', [PostController::class, 'index']);
            Route::get('/posts/{id}', [PostController::class, 'show'])->whereNumber('id');
        });
        Route::post('/posts', [PostController::class, 'store'])
            ->middleware('permission:artisan.posts.create,web');
        Route::post('/posts/{id}', [PostController::class, 'update'])
            ->middleware('permission:artisan.posts.update,web')
            ->whereNumber('id');
        Route::delete('/posts/{id}', [PostController::class, 'destroy'])
            ->middleware('permission:artisan.posts.delete,web')
            ->whereNumber('id');

        Route::middleware('permission:artisan.categories.view,web')->group(function () {
            Route::get('/categories', [CategoryController::class, 'index']);
            Route::get('/categories/parent-options', [CategoryController::class, 'parentOptions']);
        });
        Route::post('/categories', [CategoryController::class, 'store'])
            ->middleware('permission:artisan.categories.create,web');
        Route::middleware('permission:artisan.categories.update,web')->group(function () {
            Route::post('/categories/{id}', [CategoryController::class, 'update'])->whereNumber('id');
            Route::post('/categories/{id}/toggle-status', [CategoryController::class, 'toggleStatus'])->whereNumber('id');
        });
        Route::delete('/categories/{id}', [CategoryController::class, 'destroy'])
            ->middleware('permission:artisan.categories.delete,web')
            ->whereNumber('id');

        Route::middleware('permission:artisan.orders.view,web')->group(function () {
            Route::get('/orders', [OrderController::class, 'index']);
            Route::get('/orders/{orderId}/items', [OrderController::class, 'items'])->whereNumber('orderId');
            Route::get('/order-items/{orderItemId}/details', [OrderController::class, 'show'])->whereNumber('orderItemId');
            Route::get('/order-items/{orderItemId}/manage', [OrderController::class, 'manage'])->whereNumber('orderItemId');
            Route::get('/order-items/{orderItemId}/submissions/{stageType?}', [OrderSubmissionController::class, 'getSubmissions'])->whereNumber('orderItemId');
        });

        Route::middleware('permission:artisan.orders.update,web')->group(function () {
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
            Route::post('/order-items/{orderItemId}/production-hub/complete', [OrderProductionStageController::class, 'completeHub'])->whereNumber('orderItemId');
        });
    });
});
