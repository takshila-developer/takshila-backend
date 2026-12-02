<?php

/**
 * Bulk product import API for scripts/jewellery-import, guarded by PRODUCT_IMPORT_KEY.
 */

use App\Http\Controllers\Api\Artisan\TagController;
use App\Http\Controllers\Api\ProductImportController;
use Illuminate\Support\Facades\Route;

Route::prefix('import')
    ->middleware(['throttle:240,1,product-import', 'product.import'])
    ->group(function () {
        Route::post('/user', [ProductImportController::class, 'user']);
        Route::post('/tags', [TagController::class, 'store']);
        Route::post('/products/jewellery', [ProductImportController::class, 'storeJewellery']);
    });
