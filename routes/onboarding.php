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
    
    /**
     * Get onboarding status
     * GET /api/v1/onboarding/status
     * 
     * Returns the current onboarding status and progress
     */
    Route::get('/status', [OnboardingController::class, 'getStatus'])->name('api.onboarding.status');
    
    /**
     * Get products for onboarding selection
     * GET /api/v1/onboarding/products
     * 
     * Returns paginated list of products for user to select from
     * Query params: per_page (default: 12), page (default: 1),
     * optional product_type_id or product_type_slug (active types only) to filter by jewelry type
     */
    Route::get('/products', [OnboardingController::class, 'getProducts'])->name('api.onboarding.products');
    
    /**
     * Save product selections
     * POST /api/v1/onboarding/selections
     * 
     * Saves user's product selections with order
     * Body: { "product_ids": [1, 2, 3, ...] }
     */
    Route::post('/selections', [OnboardingController::class, 'saveSelections'])->name('api.onboarding.selections.save');
    
    /**
     * Get current product selections
     * GET /api/v1/onboarding/selections
     * 
     * Returns user's current product selections
     */
    Route::get('/selections', [OnboardingController::class, 'getSelections'])->name('api.onboarding.selections.get');
    
    /**
     * Get available tags
     * GET /api/v1/onboarding/tags
     * 
     * Returns all available tags grouped by category
     */
    Route::get('/tags', [OnboardingController::class, 'getTags'])->name('api.onboarding.tags.get');
    
    /**
     * Save tag selections
     * POST /api/v1/onboarding/tags
     * 
     * Saves user's direct tag selections
     * Body: { "tag_ids": [1, 2, 3, ...] }
     */
    Route::post('/tags', [OnboardingController::class, 'saveTagSelections'])->name('api.onboarding.tags.save');
    
    /**
     * Get selected tags
     * GET /api/v1/onboarding/selected-tags
     * 
     * Returns user's selected tags with weights
     */
    Route::get('/selected-tags', [OnboardingController::class, 'getSelectedTags'])->name('api.onboarding.selected-tags.get');
    
    /**
     * Complete onboarding
     * POST /api/v1/onboarding/complete
     * 
     * Completes onboarding process, creates user tags, and marks user as onboarded
     * Body: { "tag_ids": [1, 2, 3, ...] } (optional)
     */
    Route::post('/complete', [OnboardingController::class, 'complete'])->name('api.onboarding.complete');
    
});
