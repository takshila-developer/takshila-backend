<?php

use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\ArtisanApplicationController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\CmsSectionController;
use App\Http\Controllers\Admin\OrderController;
use App\Http\Controllers\Admin\OrderStatusController;
use App\Http\Controllers\Admin\RoleController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\JobApplicationController;
use App\Http\Controllers\Admin\JobPostingController;

Route::get('/login', [App\Http\Controllers\Admin\AuthController::class, 'showLoginForm'])->name('login.form');
Route::post('/login', [App\Http\Controllers\Admin\AuthController::class, 'login'])
    ->middleware('throttle:5,1,portal-login')
    ->name('login');

Route::middleware(['web', 'admin'])->group(function () {

    Route::post('/logout', [App\Http\Controllers\Admin\AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [App\Http\Controllers\Admin\DashboardController::class, 'index'])
        ->middleware('permission:dashboard.view,admin')
        ->name('dashboard');

    Route::middleware('permission:users.create,admin')->group(function () {
        Route::get('/users/create', [App\Http\Controllers\Admin\UserController::class, 'create'])->name('users.create');
        Route::post('/users', [App\Http\Controllers\Admin\UserController::class, 'store'])->name('users.store');
    });
    Route::middleware('permission:users.view,admin')->group(function () {
        Route::get('/users', [App\Http\Controllers\Admin\UserController::class, 'index'])->name('users.index');
        Route::get('/users/{user}', [App\Http\Controllers\Admin\UserController::class, 'show'])->name('users.show')->whereNumber('user');
    });
    Route::middleware('permission:users.update,admin')->group(function () {
        Route::get('/users/{user}/edit', [App\Http\Controllers\Admin\UserController::class, 'edit'])->name('users.edit')->whereNumber('user');
        Route::put('/users/{user}', [App\Http\Controllers\Admin\UserController::class, 'update'])->name('users.update')->whereNumber('user');
        Route::post('/users/toggle-status', [App\Http\Controllers\Admin\UserController::class, 'userToggleStatus'])->name('users.toggle-status');
    });
    Route::delete('/users/{user}', [App\Http\Controllers\Admin\UserController::class, 'destroy'])
        ->middleware('permission:users.delete,admin')
        ->name('users.destroy')
        ->whereNumber('user');

    Route::middleware('permission:artisan_applications.view,admin')->group(function () {
        Route::get('/artisan-applications', [ArtisanApplicationController::class, 'index'])->name('artisan-applications.index');
        Route::get('/artisan-applications/{artisanApplication}', [ArtisanApplicationController::class, 'show'])->name('artisan-applications.show')->whereNumber('artisanApplication');
    });
    Route::middleware('permission:artisan_applications.update,admin')->group(function () {
        Route::post('/artisan-applications/{artisanApplication}/under-review', [ArtisanApplicationController::class, 'markUnderReview'])->name('artisan-applications.under-review')->whereNumber('artisanApplication');
        Route::post('/artisan-applications/{artisanApplication}/approve', [ArtisanApplicationController::class, 'approve'])->name('artisan-applications.approve')->whereNumber('artisanApplication');
        Route::post('/artisan-applications/{artisanApplication}/reject', [ArtisanApplicationController::class, 'reject'])->name('artisan-applications.reject')->whereNumber('artisanApplication');
        Route::post('/artisan-applications/{artisanApplication}/notes', [ArtisanApplicationController::class, 'updateNotes'])->name('artisan-applications.notes')->whereNumber('artisanApplication');
    });

    Route::middleware('permission:products.create,admin')->group(function () {
        Route::get('/products/create', [App\Http\Controllers\Admin\ProductController::class, 'create'])->name('products.create');
        Route::post('/products', [App\Http\Controllers\Admin\ProductController::class, 'store'])->name('products.store');
    });
    Route::middleware('permission:products.view,admin')->group(function () {
        Route::get('/products', [App\Http\Controllers\Admin\ProductController::class, 'index'])->name('products.index');
        Route::get('/products/details/{id}', [App\Http\Controllers\Admin\ProductController::class, 'productDetails']);
        Route::get('/products/{id}', [App\Http\Controllers\Admin\ProductController::class, 'show'])->name('products.show');
    });
    Route::middleware('permission:products.update,admin')->group(function () {
        Route::get('/products/{id}/edit', [App\Http\Controllers\Admin\ProductController::class, 'edit'])->name('products.edit');
        Route::put('/products/{id}', [App\Http\Controllers\Admin\ProductController::class, 'update'])->name('products.update');
        Route::post('/products/toggle-active', [App\Http\Controllers\Admin\ProductController::class, 'productToggleActive']);
        Route::post('/products/toggle-community', [App\Http\Controllers\Admin\ProductController::class, 'productToggleCommunity']);
        Route::post('/products/bulk-remove-community', [App\Http\Controllers\Admin\ProductController::class, 'bulkRemoveFromCommunity'])->name('products.bulk-remove-community');
        Route::post('/products/{id}/tags', [App\Http\Controllers\Admin\ProductController::class, 'syncTags'])->name('products.tags.sync');
    });
    Route::middleware('permission:products.delete,admin')->group(function () {
        Route::delete('/products/delete/{id}', [App\Http\Controllers\Admin\ProductController::class, 'destroy']);
        Route::post('/products/bulk-delete', [App\Http\Controllers\Admin\ProductController::class, 'bulkDelete'])->name('products.bulk-delete');
    });

    Route::get('/pricing-settings', [App\Http\Controllers\Admin\JewelrySettingsController::class, 'editAll'])
        ->middleware('permission:jewelry_settings.view,admin')
        ->name('jewelry_settings.edit_all');
    Route::get('/pricing-calculator', [App\Http\Controllers\Admin\JewelrySettingsController::class, 'calculator'])
        ->middleware('permission:jewelry_settings.view,admin')
        ->name('jewelry_settings.calculator');
    Route::post('/pricing-calculator', [App\Http\Controllers\Admin\JewelrySettingsController::class, 'calculate'])
        ->middleware('permission:jewelry_settings.view,admin')
        ->name('jewelry_settings.calculate');
    Route::post('/pricing-settings', [App\Http\Controllers\Admin\JewelrySettingsController::class, 'updateAll'])
        ->middleware('permission:jewelry_settings.update,admin')
        ->name('jewelry_settings.update_all');
    Route::get('/jewelry-settings/edit-all', function () {
        return redirect()->route('admin.jewelry_settings.edit_all');
    })->middleware('permission:jewelry_settings.view,admin');

    Route::middleware('permission:integrations.view,admin')->group(function () {
        Route::get('/integrations', [App\Http\Controllers\Admin\IntegrationSettingsController::class, 'index'])->name('integrations.index');
        Route::get('/providers', fn () => redirect()->route('admin.integrations.index'))->name('providers.index');
        Route::get('/accounts', fn () => redirect()->route('admin.integrations.index'))->name('accounts.index');
        Route::get('/ai-models', fn () => redirect()->route('admin.integrations.index')->withFragment('ai-models'))->name('ai-models.index');
        Route::get('/merchants', fn () => redirect()->route('admin.integrations.index')->withFragment('merchants'))->name('merchants.index');
        Route::get('/accounts/{account}/edit', [App\Http\Controllers\Admin\AccountController::class, 'edit'])->name('accounts.edit');
        Route::get('/ai-models/{ai_model}/edit', [App\Http\Controllers\Admin\AiModelController::class, 'edit'])->name('ai-models.edit');
        Route::get('/merchants/{merchant}/edit', [App\Http\Controllers\Admin\MerchantController::class, 'edit'])->name('merchants.edit');
    });
    Route::middleware('permission:integrations.create,admin')->group(function () {
        Route::get('/accounts/create', [App\Http\Controllers\Admin\AccountController::class, 'create'])->name('accounts.create');
        Route::post('/accounts', [App\Http\Controllers\Admin\AccountController::class, 'store'])->name('accounts.store');
        Route::get('/ai-models/create', [App\Http\Controllers\Admin\AiModelController::class, 'create'])->name('ai-models.create');
        Route::post('/ai-models', [App\Http\Controllers\Admin\AiModelController::class, 'store'])->name('ai-models.store');
        Route::get('/merchants/create', [App\Http\Controllers\Admin\MerchantController::class, 'create'])->name('merchants.create');
        Route::post('/merchants', [App\Http\Controllers\Admin\MerchantController::class, 'store'])->name('merchants.store');
    });
    Route::middleware('permission:integrations.update,admin')->group(function () {
        Route::put('/accounts/{account}', [App\Http\Controllers\Admin\AccountController::class, 'update'])->name('accounts.update');
        Route::put('/ai-models/{ai_model}', [App\Http\Controllers\Admin\AiModelController::class, 'update'])->name('ai-models.update');
        Route::put('/merchants/{merchant}', [App\Http\Controllers\Admin\MerchantController::class, 'update'])->name('merchants.update');
    });

    Route::get('/settings/prompt', [App\Http\Controllers\Admin\SettingController::class, 'index'])
        ->middleware('permission:settings.view,admin')
        ->name('settings.prompt');
    Route::post('/settings/prompt', [App\Http\Controllers\Admin\SettingController::class, 'updatePrompt'])
        ->middleware('permission:settings.update,admin')
        ->name('settings.prompt.update');

    Route::middleware('permission:cms.view,admin')->group(function () {
        Route::get('/cms', [CmsSectionController::class, 'index'])->name('cms.index');
    });
    Route::middleware('permission:cms.update,admin')->group(function () {
        Route::put('/cms/{cmsSection}', [CmsSectionController::class, 'update'])->name('cms.update');
        Route::post('/cms/upload-image', [CmsSectionController::class, 'uploadImage'])->name('cms.upload-image');
        Route::post('/cms/resolve-product', [CmsSectionController::class, 'resolveProduct'])->name('cms.resolve-product');
        Route::post('/cms/engagement-products', [CmsSectionController::class, 'engagementProducts'])->name('cms.engagement-products');
    });

    Route::middleware('permission:categories.view,admin')->group(function () {
        Route::get('/categories', [CategoryController::class, 'index'])->name('categories.index');
        Route::get('/categories/parent-options', [CategoryController::class, 'parentOptions'])->name('categories.parent-options');
    });
    Route::post('/categories', [CategoryController::class, 'store'])
        ->middleware('permission:categories.create,admin')
        ->name('categories.store');
    Route::middleware('permission:categories.update,admin')->group(function () {
        Route::post('/categories/{category}', [CategoryController::class, 'update'])->name('categories.update');
        Route::post('/categories/{category}/toggle-active', [CategoryController::class, 'toggleActive'])->name('categories.toggle-active');
    });
    Route::delete('/categories/{category}', [CategoryController::class, 'destroy'])
        ->middleware('permission:categories.delete,admin')
        ->name('categories.destroy');

    Route::middleware('permission:tags.view,admin')->group(function () {
        Route::get('/tags', [App\Http\Controllers\Admin\TagController::class, 'index'])->name('tags.index');
    });
    Route::post('/tags', [App\Http\Controllers\Admin\TagController::class, 'store'])
        ->middleware('permission:tags.create,admin')
        ->name('tags.store');
    Route::middleware('permission:tags.update,admin')->group(function () {
        Route::put('/tags/{tag}', [App\Http\Controllers\Admin\TagController::class, 'update'])->name('tags.update');
        Route::post('/tags/{tag}/toggle-active', [App\Http\Controllers\Admin\TagController::class, 'toggleActive'])->name('tags.toggle-active');
    });
    Route::delete('/tags/{tag}', [App\Http\Controllers\Admin\TagController::class, 'destroy'])
        ->middleware('permission:tags.delete,admin')
        ->name('tags.destroy');

    Route::middleware('permission:api_usages.view,admin')->group(function () {
        Route::get('/api-usages', [App\Http\Controllers\Admin\ApiUsageController::class, 'index'])->name('api-usages.index');
        Route::get('/api-usages/{apiUsage}', [App\Http\Controllers\Admin\ApiUsageController::class, 'show'])
            ->name('api-usages.show')
            ->whereNumber('apiUsage');
    });

    Route::middleware('permission:api_logs.view,admin')->group(function () {
        Route::get('/api-logs/dashboard', [App\Http\Controllers\Admin\ApiLogController::class, 'dashboard'])->name('api-logs.dashboard');
        Route::get('/api-logs/logs', [App\Http\Controllers\Admin\ApiLogController::class, 'logs'])->name('api-logs.logs');
        Route::get('/api-logs', [App\Http\Controllers\Admin\ApiLogController::class, 'index'])->name('api-logs.index');
        Route::get('/api-logs/{apiLog}', [App\Http\Controllers\Admin\ApiLogController::class, 'show'])
            ->name('api-logs.show')
            ->whereNumber('apiLog');
    });

    Route::middleware('permission:orders.view,admin')->group(function () {
        Route::get('/orders', [OrderController::class, 'index'])->name('orders.index');
        Route::get('/orders/{order}/items', [OrderController::class, 'items'])->name('orders.items');
        Route::get('/order-items/{orderItem}/details', [OrderController::class, 'showItem'])->name('order-items.show');
        Route::get('/order-items/{orderItem}/manage', [OrderController::class, 'manage'])->name('order-items.manage');
        Route::get('/orders/{order}', [OrderController::class, 'show'])->name('orders.show');
        Route::get('/order-items/{orderItemId}/submissions/{stageType?}', [App\Http\Controllers\Admin\OrderSubmissionController::class, 'getSubmissions'])->name('order-items.submissions.get');
    });
    Route::delete('/orders/{order}', [OrderController::class, 'destroy'])
        ->middleware('permission:orders.delete,admin')
        ->name('orders.destroy');
    Route::middleware('permission:orders.update,admin')->group(function () {
        Route::post('/order-items/{orderItemId}/status', [OrderStatusController::class, 'updateStatus'])->name('order-items.status.update');
        Route::post('/order-items/{orderItemId}/processing', [OrderStatusController::class, 'markAsProcessing'])->name('order-items.mark.processing');
        Route::post('/order-items/{orderItemId}/shipped', [OrderStatusController::class, 'markAsShipped'])->name('order-items.mark.shipped');
        Route::post('/order-items/{orderItemId}/completed', [OrderStatusController::class, 'markAsCompleted'])->name('order-items.mark.completed');
        Route::post('/order-items/{orderItemId}/cancelled', [OrderStatusController::class, 'markAsCancelled'])->name('order-items.mark.cancelled');
        Route::post('/order-items/{orderItemId}/send-status-email', [OrderStatusController::class, 'sendStatusEmail'])->name('order-items.send.status.email');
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
        Route::post('/order-items/{orderItemId}/production-hub/complete', [App\Http\Controllers\Admin\OrderProductionStageController::class, 'completeHub'])->whereNumber('orderItemId');
    });

    // Inline image uploads for the blog rich-text editor (used by both create & edit forms).
    Route::post('/blogs/upload-image', [App\Http\Controllers\Admin\BlogController::class, 'uploadImage'])
        ->middleware('permission:blogs.create|blogs.update,admin')
        ->name('blogs.upload-image');
    // Pinged by the blog editor while someone is writing, so the idle timeout does not sign them out mid-article.
    Route::get('/blogs/keep-alive', fn () => response()->noContent())
        ->middleware('permission:blogs.create|blogs.update,admin')
        ->name('blogs.keep-alive');

    Route::get('/blog-topics', [App\Http\Controllers\Admin\BlogTopicController::class, 'index'])
        ->middleware('permission:blogs.view,admin')
        ->name('blog-topics.index');
    Route::get('/blog-topics/create', [App\Http\Controllers\Admin\BlogTopicController::class, 'create'])
        ->middleware('permission:blogs.create,admin')
        ->name('blog-topics.create');
    Route::post('/blog-topics', [App\Http\Controllers\Admin\BlogTopicController::class, 'store'])
        ->middleware('permission:blogs.create,admin')
        ->name('blog-topics.store');
    Route::get('/blog-topics/{blogTopic}/edit', [App\Http\Controllers\Admin\BlogTopicController::class, 'edit'])
        ->middleware('permission:blogs.update,admin')
        ->name('blog-topics.edit');
    Route::put('/blog-topics/{blogTopic}', [App\Http\Controllers\Admin\BlogTopicController::class, 'update'])
        ->middleware('permission:blogs.update,admin')
        ->name('blog-topics.update');
    Route::delete('/blog-topics/{blogTopic}', [App\Http\Controllers\Admin\BlogTopicController::class, 'destroy'])
        ->middleware('permission:blogs.delete,admin')
        ->name('blog-topics.destroy');

    Route::get('/blog-topics', [App\Http\Controllers\Admin\BlogTopicController::class, 'index'])
        ->middleware('permission:blogs.view,admin')
        ->name('blog-topics.index');
    Route::get('/blog-topics/create', [App\Http\Controllers\Admin\BlogTopicController::class, 'create'])
        ->middleware('permission:blogs.create,admin')
        ->name('blog-topics.create');
    Route::post('/blog-topics', [App\Http\Controllers\Admin\BlogTopicController::class, 'store'])
        ->middleware('permission:blogs.create,admin')
        ->name('blog-topics.store');
    Route::get('/blog-topics/{blogTopic}/edit', [App\Http\Controllers\Admin\BlogTopicController::class, 'edit'])
        ->middleware('permission:blogs.update,admin')
        ->name('blog-topics.edit');
    Route::put('/blog-topics/{blogTopic}', [App\Http\Controllers\Admin\BlogTopicController::class, 'update'])
        ->middleware('permission:blogs.update,admin')
        ->name('blog-topics.update');
    Route::delete('/blog-topics/{blogTopic}', [App\Http\Controllers\Admin\BlogTopicController::class, 'destroy'])
        ->middleware('permission:blogs.delete,admin')
        ->name('blog-topics.destroy');

    Route::middleware('permission:blogs.create,admin')->group(function () {
        Route::get('/blogs/create', [App\Http\Controllers\Admin\BlogController::class, 'create'])->name('blogs.create');
        Route::post('/blogs', [App\Http\Controllers\Admin\BlogController::class, 'store'])->name('blogs.store');
    });
    Route::middleware('permission:blogs.view,admin')->group(function () {
        Route::get('/blogs', [App\Http\Controllers\Admin\BlogController::class, 'index'])->name('blogs.index');
        Route::get('/blogs/{id}', [App\Http\Controllers\Admin\BlogController::class, 'show'])->name('blogs.show')->where('id', '[0-9]+');
    });
    Route::middleware('permission:blogs.update,admin')->group(function () {
        Route::post('/blogs/faqs', [App\Http\Controllers\Admin\BlogController::class, 'updateFaqs'])->name('blogs.faqs.update');
        Route::get('/blogs/{id}/edit', [App\Http\Controllers\Admin\BlogController::class, 'edit'])->name('blogs.edit');
        Route::put('/blogs/{id}', [App\Http\Controllers\Admin\BlogController::class, 'update'])->name('blogs.update');
        Route::post('/blogs/toggle-published', [App\Http\Controllers\Admin\BlogController::class, 'togglePublished'])->name('blogs.toggle-published');
    });
    Route::delete('/blogs/{id}', [App\Http\Controllers\Admin\BlogController::class, 'destroy'])
        ->middleware('permission:blogs.delete,admin')
        ->name('blogs.destroy');

    Route::middleware('permission:discounts.create,admin')->group(function () {
        Route::get('/discounts/create', [App\Http\Controllers\Admin\DiscountController::class, 'create'])->name('discounts.create');
        Route::post('/discounts', [App\Http\Controllers\Admin\DiscountController::class, 'store'])->name('discounts.store');
    });
    Route::middleware('permission:discounts.view,admin')->group(function () {
        Route::get('/discounts', [App\Http\Controllers\Admin\DiscountController::class, 'index'])->name('discounts.index');
        Route::get('/discounts/{id}', [App\Http\Controllers\Admin\DiscountController::class, 'show'])->name('discounts.show')->where('id', '[0-9]+');
    });
    Route::middleware('permission:discounts.update,admin')->group(function () {
        Route::get('/discounts/{id}/edit', [App\Http\Controllers\Admin\DiscountController::class, 'edit'])->name('discounts.edit')->where('id', '[0-9]+');
        Route::put('/discounts/{id}', [App\Http\Controllers\Admin\DiscountController::class, 'update'])->name('discounts.update')->where('id', '[0-9]+');
    });
    Route::delete('/discounts/{id}', [App\Http\Controllers\Admin\DiscountController::class, 'destroy'])
        ->middleware('permission:discounts.delete,admin')
        ->name('discounts.destroy')
        ->where('id', '[0-9]+');

    Route::middleware('permission:affiliates.create,admin')->group(function () {
        Route::get('/affiliates/create', [App\Http\Controllers\Admin\AffiliateAccountController::class, 'create'])->name('affiliates.create');
        Route::post('/affiliates', [App\Http\Controllers\Admin\AffiliateAccountController::class, 'store'])->name('affiliates.store');
    });
    Route::middleware('permission:affiliates.view,admin')->group(function () {
        Route::get('/affiliates', [App\Http\Controllers\Admin\AffiliateAccountController::class, 'index'])->name('affiliates.index');
        Route::get('/affiliates/{id}', [App\Http\Controllers\Admin\AffiliateAccountController::class, 'show'])->name('affiliates.show')->where('id', '[0-9]+');
    });
    Route::middleware('permission:affiliates.update,admin')->group(function () {
        Route::get('/affiliates/{id}/edit', [App\Http\Controllers\Admin\AffiliateAccountController::class, 'edit'])->name('affiliates.edit')->where('id', '[0-9]+');
        Route::put('/affiliates/{id}', [App\Http\Controllers\Admin\AffiliateAccountController::class, 'update'])->name('affiliates.update')->where('id', '[0-9]+');
    });
    Route::delete('/affiliates/{id}', [App\Http\Controllers\Admin\AffiliateAccountController::class, 'destroy'])
        ->middleware('permission:affiliates.delete,admin')
        ->name('affiliates.destroy')
        ->where('id', '[0-9]+');

    Route::middleware('permission:admins.create,admin')->group(function () {
        Route::get('/admins/create', [AdminUserController::class, 'create'])->name('admins.create');
        Route::post('/admins', [AdminUserController::class, 'store'])->name('admins.store');
    });
    Route::get('/admins', [AdminUserController::class, 'index'])
        ->middleware('permission:admins.view,admin')
        ->name('admins.index');
    Route::middleware('permission:admins.update,admin')->group(function () {
        Route::get('/admins/{admin}/edit', [AdminUserController::class, 'edit'])->name('admins.edit');
        Route::put('/admins/{admin}', [AdminUserController::class, 'update'])->name('admins.update');
    });

    Route::middleware('permission:roles.create,admin')->group(function () {
        Route::get('/roles/create', [RoleController::class, 'create'])->name('roles.create');
        Route::post('/roles', [RoleController::class, 'store'])->name('roles.store');
    });
    Route::get('/roles', [RoleController::class, 'index'])
        ->middleware('permission:roles.view,admin')
        ->name('roles.index');
    Route::middleware('permission:roles.update,admin')->group(function () {
        Route::get('/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
        Route::put('/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    });
    Route::delete('/roles/{role}', [RoleController::class, 'destroy'])
        ->middleware('permission:roles.delete,admin')
        ->name('roles.destroy');

    Route::prefix('careers')->name('careers.')->group(function () {
        Route::middleware('permission:careers.view,admin')->group(function () {
            Route::get('/jobs', [JobPostingController::class, 'index'])->name('jobs.index');
            Route::get('/jobs/{id}', [JobPostingController::class, 'show'])->name('jobs.show')->whereNumber('id');
        });

        Route::middleware('permission:careers.create,admin')->group(function () {
            Route::get('/jobs/create', [JobPostingController::class, 'create'])->name('jobs.create');
            Route::post('/jobs', [JobPostingController::class, 'store'])->name('jobs.store');
        });

        Route::middleware('permission:careers.update,admin')->group(function () {
            Route::get('/jobs/{id}/edit', [JobPostingController::class, 'edit'])->name('jobs.edit')->whereNumber('id');
            Route::put('/jobs/{id}', [JobPostingController::class, 'update'])->name('jobs.update')->whereNumber('id');
            Route::post('/jobs/toggle-published', [JobPostingController::class, 'togglePublished'])->name('jobs.toggle-published');
        });

        Route::delete('/jobs/{id}', [JobPostingController::class, 'destroy'])
            ->middleware('permission:careers.delete,admin')
            ->name('jobs.destroy')
            ->whereNumber('id');

        Route::middleware('permission:careers.applications.view,admin')->group(function () {
            Route::get('/applications', [JobApplicationController::class, 'index'])->name('applications.index');
            Route::get('/applications/{application}', [JobApplicationController::class, 'show'])->name('applications.show')->whereNumber('application');
        });

        Route::middleware('permission:careers.applications.update,admin')->group(function () {
            Route::post('/applications/{application}/under-review', [JobApplicationController::class, 'markUnderReview'])->name('applications.under-review')->whereNumber('application');
            Route::post('/applications/{application}/shortlist', [JobApplicationController::class, 'shortlist'])->name('applications.shortlist')->whereNumber('application');
            Route::post('/applications/{application}/hire', [JobApplicationController::class, 'hire'])->name('applications.hire')->whereNumber('application');
            Route::post('/applications/{application}/reject', [JobApplicationController::class, 'reject'])->name('applications.reject')->whereNumber('application');
            Route::post('/applications/{application}/notes', [JobApplicationController::class, 'updateNotes'])->name('applications.notes')->whereNumber('application');
        });
    });

});
