<?php

use Illuminate\Support\Facades\Route;
use App\Models\User;
use App\Models\Product;
use Illuminate\Http\Request;
use Yajra\DataTables\Facades\DataTables;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\OrderStatusController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ArtisanApplicationController;
use App\Http\Controllers\Admin\JobApplicationController;
use App\Http\Controllers\Admin\JobPostingController;

Route::get('/login', [App\Http\Controllers\Admin\AuthController::class, 'showLoginForm'])->name('login.form');
Route::post('/login', [App\Http\Controllers\Admin\AuthController::class, 'login'])->name('login');


Route::middleware(['web', 'admin'])->group(function () {

    Route::post('/logout', [App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');

    Route::get('/users', [App\Http\Controllers\Admin\UserController::class, 'index']);
    Route::get('/users/{user}', [App\Http\Controllers\Admin\UserController::class, 'show'])->name('users.show')->where('user', '[0-9]+');
    Route::post('/users', [App\Http\Controllers\Admin\UserController::class, 'userToggleStatus']);
    Route::delete('/users/delete/{id}', [App\Http\Controllers\Admin\UserController::class, 'destroy']);

    Route::get('/artisan-applications', [ArtisanApplicationController::class, 'index'])->name('artisan-applications.index');
    Route::get('/artisan-applications/{artisanApplication}', [ArtisanApplicationController::class, 'show'])->name('artisan-applications.show')->whereNumber('artisanApplication');
    Route::post('/artisan-applications/{artisanApplication}/under-review', [ArtisanApplicationController::class, 'markUnderReview'])->name('artisan-applications.under-review')->whereNumber('artisanApplication');
    Route::post('/artisan-applications/{artisanApplication}/approve', [ArtisanApplicationController::class, 'approve'])->name('artisan-applications.approve')->whereNumber('artisanApplication');
    Route::post('/artisan-applications/{artisanApplication}/reject', [ArtisanApplicationController::class, 'reject'])->name('artisan-applications.reject')->whereNumber('artisanApplication');
    Route::post('/artisan-applications/{artisanApplication}/notes', [ArtisanApplicationController::class, 'updateNotes'])->name('artisan-applications.notes')->whereNumber('artisanApplication');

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

    // Categories
    Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
    Route::get('/categories/parent-options', [CategoryController::class, 'parentOptions'])->name('categories.parent-options');
    Route::post('/categories', [CategoryController::class, 'store'])->name('categories.store');
    Route::post('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])->name('categories.destroy');
    Route::post('/categories/{category}/toggle-active', [CategoryController::class, 'toggleActive'])->name('categories.toggle-active');

    // API usage
    Route::get('/api-usages', [App\Http\Controllers\Admin\ApiUsageController::class, 'index'])->name('api-usages.index');
    Route::get('/api-usages/{apiUsage}', [App\Http\Controllers\Admin\ApiUsageController::class, 'show'])
        ->name('api-usages.show')
        ->whereNumber('apiUsage');

    // API logs dashboard
    Route::get('/api-logs/dashboard', [App\Http\Controllers\Admin\ApiLogController::class, 'dashboard'])->name('api-logs.dashboard');
    Route::get('/api-logs/logs', [App\Http\Controllers\Admin\ApiLogController::class, 'logs'])->name('api-logs.logs');
    Route::get('/api-logs', [App\Http\Controllers\Admin\ApiLogController::class, 'index'])->name('api-logs.index');
    Route::get('/api-logs/{apiLog}', [App\Http\Controllers\Admin\ApiLogController::class, 'show'])
        ->name('api-logs.show')
        ->whereNumber('apiLog');

    Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
    Route::delete('/orders/{order}', [OrderController::class, 'destroy'])->name('orders.destroy');
    // More specific routes must come before general routes
    Route::get('/orders/{order}/items', [OrderController::class, 'items'])->name('orders.items');
    Route::get('/order-items/{orderItem}/details', [OrderController::class, 'showItem'])->name('order-items.show');
    Route::get('/order-items/{orderItem}/manage', [OrderController::class, 'manage'])->name('order-items.manage');
    Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');

    // Order Status Management Routes
    Route::post('/order-items/{orderItemId}/status', [OrderStatusController::class, 'updateStatus'])->name('order-items.status.update');
    Route::post('/order-items/{orderItemId}/processing', [OrderStatusController::class, 'markAsProcessing'])->name('order-items.mark.processing');
    Route::post('/order-items/{orderItemId}/shipped', [OrderStatusController::class, 'markAsShipped'])->name('order-items.mark.shipped');
    Route::post('/order-items/{orderItemId}/completed', [OrderStatusController::class, 'markAsCompleted'])->name('order-items.mark.completed');
    Route::post('/order-items/{orderItemId}/cancelled', [OrderStatusController::class, 'markAsCancelled'])->name('order-items.mark.cancelled');
    Route::post('/order-items/{orderItemId}/send-status-email', [OrderStatusController::class, 'sendStatusEmail'])->name('order-items.send.status.email');

    // Order Submission Routes
    Route::post('/order-items/{orderItemId}/submissions/cad', [App\Http\Controllers\Admin\OrderSubmissionController::class, 'submitCad'])->name('order-items.submissions.cad');
    Route::post('/order-items/{orderItemId}/submissions/diamond-sourced', [App\Http\Controllers\Admin\OrderSubmissionController::class, 'submitDiamondSourced'])->name('order-items.submissions.diamond-sourced');
    Route::post('/order-items/{orderItemId}/submissions/ring-status', [App\Http\Controllers\Admin\OrderSubmissionController::class, 'submitRingStatus'])->name('order-items.submissions.ring-status');
    Route::post('/order-items/{orderItemId}/submissions/certification', [App\Http\Controllers\Admin\OrderSubmissionController::class, 'submitCertification'])->name('order-items.submissions.certification');
    Route::post('/order-items/{orderItemId}/submissions/final-product', [App\Http\Controllers\Admin\OrderSubmissionController::class, 'submitFinalProduct'])->name('order-items.submissions.final-product');
    Route::post('/order-items/{orderItemId}/submissions/product-verified', [App\Http\Controllers\Admin\OrderSubmissionController::class, 'submitProductVerified'])->name('order-items.submissions.product-verified');
    Route::post('/order-items/{orderItemId}/submissions/shipping', [App\Http\Controllers\Admin\OrderSubmissionController::class, 'submitShipping'])->name('order-items.submissions.shipping');
    Route::post('/order-items/{orderItemId}/submissions/delivered', [App\Http\Controllers\Admin\OrderSubmissionController::class, 'submitDelivered'])->name('order-items.submissions.delivered');
    Route::post('/order-items/{orderItemId}/submissions/production-stages/{orderStageId}', [App\Http\Controllers\Admin\OrderSubmissionController::class, 'submitProductionStage'])->whereNumber(['orderItemId', 'orderStageId']);
    Route::post('/order-items/{orderItemId}/production-stages', [App\Http\Controllers\Admin\OrderProductionStageController::class, 'store'])->whereNumber('orderItemId');
    Route::get('/order-items/{orderItemId}/submissions/{stageType?}', [App\Http\Controllers\Admin\OrderSubmissionController::class, 'getSubmissions'])->name('order-items.submissions.get');

    // Blog Routes
    Route::get('/blogs', [App\Http\Controllers\Admin\BlogController::class, 'index'])->name('blogs.index');
    Route::get('/blogs/create', [App\Http\Controllers\Admin\BlogController::class, 'create'])->name('blogs.create');
    Route::post('/blogs', [App\Http\Controllers\Admin\BlogController::class, 'store'])->name('blogs.store');
    Route::get('/blogs/{id}', [App\Http\Controllers\Admin\BlogController::class, 'show'])->name('blogs.show')->where('id', '[0-9]+');
    Route::get('/blogs/{id}/edit', [App\Http\Controllers\Admin\BlogController::class, 'edit'])->name('blogs.edit');
    Route::put('/blogs/{id}', [App\Http\Controllers\Admin\BlogController::class, 'update'])->name('blogs.update');
    Route::delete('/blogs/{id}', [App\Http\Controllers\Admin\BlogController::class, 'destroy'])->name('blogs.destroy');
    Route::post('/blogs/toggle-published', [App\Http\Controllers\Admin\BlogController::class, 'togglePublished'])->name('blogs.toggle-published');

    Route::prefix('careers')->name('careers.')->group(function () {
        Route::get('/jobs', [JobPostingController::class, 'index'])->name('jobs.index');
        Route::get('/jobs/create', [JobPostingController::class, 'create'])->name('jobs.create');
        Route::post('/jobs', [JobPostingController::class, 'store'])->name('jobs.store');
        Route::get('/jobs/{id}', [JobPostingController::class, 'show'])->name('jobs.show')->whereNumber('id');
        Route::get('/jobs/{id}/edit', [JobPostingController::class, 'edit'])->name('jobs.edit')->whereNumber('id');
        Route::put('/jobs/{id}', [JobPostingController::class, 'update'])->name('jobs.update')->whereNumber('id');
        Route::delete('/jobs/{id}', [JobPostingController::class, 'destroy'])->name('jobs.destroy')->whereNumber('id');
        Route::post('/jobs/toggle-published', [JobPostingController::class, 'togglePublished'])->name('jobs.toggle-published');

        Route::get('/applications', [JobApplicationController::class, 'index'])->name('applications.index');
        Route::get('/applications/{application}', [JobApplicationController::class, 'show'])->name('applications.show')->whereNumber('application');
        Route::post('/applications/{application}/under-review', [JobApplicationController::class, 'markUnderReview'])->name('applications.under-review')->whereNumber('application');
        Route::post('/applications/{application}/shortlist', [JobApplicationController::class, 'shortlist'])->name('applications.shortlist')->whereNumber('application');
        Route::post('/applications/{application}/hire', [JobApplicationController::class, 'hire'])->name('applications.hire')->whereNumber('application');
        Route::post('/applications/{application}/reject', [JobApplicationController::class, 'reject'])->name('applications.reject')->whereNumber('application');
        Route::post('/applications/{application}/notes', [JobApplicationController::class, 'updateNotes'])->name('applications.notes')->whereNumber('application');
    });

});

