<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\OnboardingController;

/**
 * Onboarding API Routes
 *
 * All routes require authentication via Sanctum
 * Base path: /api/v1/onboarding
 */

Route::middleware('auth:sanctum')->prefix('onboarding')->group(function () {

    Route::middleware('permission:onboarding.view,web')->group(function () {
        /**
         * Get onboarding status
         * GET /api/v1/onboarding/status
         */
        Route::get('/status', [OnboardingController::class, 'getStatus'])->name('api.onboarding.status');

        /**
         * Get products for onboarding selection
         * GET /api/v1/onboarding/products
         */
        Route::get('/products', [OnboardingController::class, 'getProducts'])->name('api.onboarding.products');

        /**
         * Get current product selections
         * GET /api/v1/onboarding/selections
         */
        Route::get('/selections', [OnboardingController::class, 'getSelections'])->name('api.onboarding.selections.get');

        /**
         * Get available tags
         * GET /api/v1/onboarding/tags
         */
        Route::get('/tags', [OnboardingController::class, 'getTags'])->name('api.onboarding.tags.get');

        /**
         * Get selected tags
         * GET /api/v1/onboarding/selected-tags
         */
        Route::get('/selected-tags', [OnboardingController::class, 'getSelectedTags'])->name('api.onboarding.selected-tags.get');
    });

    Route::middleware('permission:onboarding.update,web')->group(function () {
        /**
         * Save product selections
         * POST /api/v1/onboarding/selections
         */
        Route::post('/selections', [OnboardingController::class, 'saveSelections'])->name('api.onboarding.selections.save');

        /**
         * Save tag selections
         * POST /api/v1/onboarding/tags
         */
        Route::post('/tags', [OnboardingController::class, 'saveTagSelections'])->name('api.onboarding.tags.save');

        /**
         * Complete onboarding
         * POST /api/v1/onboarding/complete
         */
        Route::post('/complete', [OnboardingController::class, 'complete'])->name('api.onboarding.complete');
    });

});
