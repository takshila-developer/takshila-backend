<?php

namespace App\Providers;

use App\Models\Product;
use App\Observers\ProductPostObserver;
use Illuminate\Cookie\Middleware\EncryptCookies;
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
        Product::observe(ProductPostObserver::class);

        // Plain XSRF-TOKEN so the SPA can read it; send it as X-CSRF-TOKEN (VerifyCsrfToken uses that without decrypt).
        EncryptCookies::except(['XSRF-TOKEN']);
    }
}
