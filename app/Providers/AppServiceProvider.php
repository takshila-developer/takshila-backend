<?php

namespace App\Providers;

use App\Models\Post;
use App\Models\Product;
use App\Observers\ProductPostObserver;
use App\Support\EngageableType;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Define morph map for all polymorphic relationships
        Relation::morphMap([
            EngageableType::PRODUCT => Product::class,
            EngageableType::POST => Post::class,
            'user' => 'App\Models\User',
            'order_stage' => 'App\Models\OrderStage',
            'order_submission' => 'App\Models\OrderSubmission',
        ]);

        Product::observe(ProductPostObserver::class);

        // Plain XSRF-TOKEN so the SPA can read it; send it as X-CSRF-TOKEN (VerifyCsrfToken uses that without decrypt).
        EncryptCookies::except(['XSRF-TOKEN']);
    }
}
