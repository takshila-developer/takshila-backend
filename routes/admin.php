<?php

use Illuminate\Support\Facades\Route;
use App\Models\User;
use App\Models\Product;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\OrderStatusController;
use App\Http\Controllers\Admin\ProductTypeController;

Route::get('/login', [App\Http\Controllers\Admin\AuthController::class, 'showLoginForm'])->name('login.form');
Route::post('/login', [App\Http\Controllers\Admin\AuthController::class, 'login'])->name('login');


Route::middleware(['web', 'admin'])->group(function () {

    Route::post('/logout', [App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/users', [App\Http\Controllers\Admin\UserController::class, 'index']);
    Route::get('/users/{user}', [App\Http\Controllers\Admin\UserController::class, 'show'])->name('users.show')->where('user', '[0-9]+');
    Route::post('/users', [App\Http\Controllers\Admin\UserController::class, 'userToggleStatus']);
    Route::delete('/users/delete/{id}', [App\Http\Controllers\Admin\UserController::class, 'destroy']);

    // Show form to create a product
    Route::get('/products/create', [App\Http\Controllers\Admin\ProductController::class, 'create'])->name('products.create');

    // Handle form submission and store product
    Route::post('/products', [App\Http\Controllers\Admin\ProductController::class, 'store'])->name('products.store');

    // List products
    Route::get('/products', [App\Http\Controllers\Admin\ProductController::class, 'index'])->name('products.index');

    // Show a single product (optional)
    Route::get('/products/{id}', [App\Http\Controllers\Admin\ProductController::class, 'show'])->name('products.show');

    // Show edit form
    Route::get('/products/{id}/edit', [App\Http\Controllers\Admin\ProductController::class, 'edit'])->name('products.edit');

    // Update product
    Route::put('/products/{id}', [App\Http\Controllers\Admin\ProductController::class, 'update'])->name('products.update');


    Route::post('/products/toggle-active', [App\Http\Controllers\Admin\ProductController::class, 'productToggleActive']);
    Route::post('/products/toggle-community', [App\Http\Controllers\Admin\ProductController::class, 'productToggleCommunity']);
    Route::get('/products/details/{id}', [App\Http\Controllers\Admin\ProductController::class, 'productDetails']);
    Route::delete('/products/delete/{id}', [App\Http\Controllers\Admin\ProductController::class, 'destroy']);
    Route::post('/products/bulk-delete', [App\Http\Controllers\Admin\ProductController::class, 'bulkDelete'])->name('products.bulk-delete');

    Route::get('/jewelry-settings/edit-all', [App\Http\Controllers\Admin\JewelrySettingsController::class, 'editAll'])->name('jewelry_settings.edit_all');
    Route::post('/jewelry-settings/update-all', [App\Http\Controllers\Admin\JewelrySettingsController::class, 'updateAll'])->name('jewelry_settings.update_all');

    Route::get('/integrations', [App\Http\Controllers\Admin\IntegrationSettingsController::class, 'index'])->name('integrations.index');

    Route::get('/providers', fn () => redirect()->route('admin.integrations.index'))->name('providers.index');
    Route::get('/accounts', fn () => redirect()->route('admin.integrations.index'))->name('accounts.index');
    Route::get('/ai-models', fn () => redirect()->route('admin.integrations.index')->withFragment('ai-models'))->name('ai-models.index');
    Route::get('/merchants', fn () => redirect()->route('admin.integrations.index')->withFragment('merchants'))->name('merchants.index');

    Route::get('/accounts/create', [App\Http\Controllers\Admin\AccountController::class, 'create'])->name('accounts.create');
    Route::post('/accounts', [App\Http\Controllers\Admin\AccountController::class, 'store'])->name('accounts.store');
    Route::get('/accounts/{account}/edit', [App\Http\Controllers\Admin\AccountController::class, 'edit'])->name('accounts.edit');
    Route::put('/accounts/{account}', [App\Http\Controllers\Admin\AccountController::class, 'update'])->name('accounts.update');

    Route::get('/ai-models/create', [App\Http\Controllers\Admin\AiModelController::class, 'create'])->name('ai-models.create');
    Route::post('/ai-models', [App\Http\Controllers\Admin\AiModelController::class, 'store'])->name('ai-models.store');
    Route::get('/ai-models/{ai_model}/edit', [App\Http\Controllers\Admin\AiModelController::class, 'edit'])->name('ai-models.edit');
    Route::put('/ai-models/{ai_model}', [App\Http\Controllers\Admin\AiModelController::class, 'update'])->name('ai-models.update');

    Route::get('/merchants/create', [App\Http\Controllers\Admin\MerchantController::class, 'create'])->name('merchants.create');
    Route::post('/merchants', [App\Http\Controllers\Admin\MerchantController::class, 'store'])->name('merchants.store');
    Route::get('/merchants/{merchant}/edit', [App\Http\Controllers\Admin\MerchantController::class, 'edit'])->name('merchants.edit');
    Route::put('/merchants/{merchant}', [App\Http\Controllers\Admin\MerchantController::class, 'update'])->name('merchants.update');

    Route::get('/settings/prompt', [App\Http\Controllers\Admin\SettingController::class, 'index'])->name('settings.prompt');
    Route::post('/settings/prompt', [App\Http\Controllers\Admin\SettingController::class, 'updatePrompt'])->name('settings.prompt.update');

    // Product types
    Route::get('/product-types', [ProductTypeController::class, 'index'])->name('product-types.index');
    Route::post('/product-types', [ProductTypeController::class, 'store'])->name('product-types.store');
    Route::post('/product-types/{productType}', [ProductTypeController::class, 'update'])->name('product-types.update');
    Route::delete('/product-types/{productType}', [ProductTypeController::class, 'destroy'])->name('product-types.destroy');
    Route::post('/product-types/{productType}/toggle-active', [ProductTypeController::class, 'toggleActive'])->name('product-types.toggle-active');

    // API usage
    Route::get('/api-usages', [App\Http\Controllers\Admin\ApiUsageController::class, 'index'])->name('api-usages.index');
    Route::get('/api-usages/{apiUsage}', [App\Http\Controllers\Admin\ApiUsageController::class, 'show'])
        ->name('api-usages.show')
        ->whereNumber('apiUsage');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
    // More specific routes must come before general routes
    Route::get('/orders/{order}/manage', [OrderController::class, 'manage'])->name('orders.manage');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');

    // Order Status Management Routes
    Route::post('/orders/{orderId}/status', [OrderStatusController::class, 'updateStatus'])->name('orders.status.update');
    Route::post('/orders/{orderId}/processing', [OrderStatusController::class, 'markAsProcessing'])->name('orders.mark.processing');
    Route::post('/orders/{orderId}/shipped', [OrderStatusController::class, 'markAsShipped'])->name('orders.mark.shipped');
    Route::post('/orders/{orderId}/completed', [OrderStatusController::class, 'markAsCompleted'])->name('orders.mark.completed');
    Route::post('/orders/{orderId}/cancelled', [OrderStatusController::class, 'markAsCancelled'])->name('orders.mark.cancelled');
    Route::post('/orders/{orderId}/send-status-email', [OrderStatusController::class, 'sendStatusEmail'])->name('orders.send.status.email');

    // Order Submission Routes
    Route::post('/orders/{orderId}/submissions/cad', [App\Http\Controllers\Admin\OrderSubmissionController::class, 'submitCad'])->name('orders.submissions.cad');
    Route::post('/orders/{orderId}/submissions/diamond-sourced', [App\Http\Controllers\Admin\OrderSubmissionController::class, 'submitDiamondSourced'])->name('orders.submissions.diamond-sourced');
    Route::post('/orders/{orderId}/submissions/ring-status', [App\Http\Controllers\Admin\OrderSubmissionController::class, 'submitRingStatus'])->name('orders.submissions.ring-status');
    Route::post('/orders/{orderId}/submissions/certification', [App\Http\Controllers\Admin\OrderSubmissionController::class, 'submitCertification'])->name('orders.submissions.certification');
    Route::get('/orders/{orderId}/submissions/{stageType?}', [App\Http\Controllers\Admin\OrderSubmissionController::class, 'getSubmissions'])->name('orders.submissions.get');

    // Blog Routes
    Route::get('/blogs', [App\Http\Controllers\Admin\BlogController::class, 'index'])->name('blogs.index');
    Route::get('/blogs/create', [App\Http\Controllers\Admin\BlogController::class, 'create'])->name('blogs.create');
    Route::post('/blogs', [App\Http\Controllers\Admin\BlogController::class, 'store'])->name('blogs.store');
    Route::get('/blogs/{id}', [App\Http\Controllers\Admin\BlogController::class, 'show'])->name('blogs.show')->where('id', '[0-9]+');
    Route::get('/blogs/{id}/edit', [App\Http\Controllers\Admin\BlogController::class, 'edit'])->name('blogs.edit');
    Route::put('/blogs/{id}', [App\Http\Controllers\Admin\BlogController::class, 'update'])->name('blogs.update');
    Route::delete('/blogs/{id}', [App\Http\Controllers\Admin\BlogController::class, 'destroy'])->name('blogs.destroy');
    Route::post('/blogs/toggle-published', [App\Http\Controllers\Admin\BlogController::class, 'togglePublished'])->name('blogs.toggle-published');

});

