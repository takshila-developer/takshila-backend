<?php

namespace App\Providers;

use App\Http\Middleware\AdminAuth;
use App\Models\Post;
use App\Models\Product;
use App\Models\User;
use App\Observers\ProductPostObserver;
use App\Support\AdminPermissions;
use App\Support\EngageableType;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        // Stack traces must never reach clients in production, whatever APP_DEBUG says.
        if ($this->app->isProduction() && config('app.debug')) {
            config(['app.debug' => false]);
        }

        // Accounts created or reset from the admin portal (staff included).
        Password::defaults(fn () => Password::min(12)->letters()->numbers()->uncompromised());

        // Each AI image request can render up to three paid images.
        RateLimiter::for('ai-image', fn (Request $request) => [
            Limit::perMinute(6)->by('ai-image:minute:'.($request->user()?->id ?? $request->ip())),
            Limit::perDay(100)->by('ai-image:day:'.($request->user()?->id ?? $request->ip())),
        ]);

        // Stops guessing promo and affiliate codes.
        RateLimiter::for('discount-codes', fn (Request $request) => [
            Limit::perMinute(10)->by('discount-codes:minute:'.($request->user()?->id ?? $request->ip())),
            Limit::perHour(60)->by('discount-codes:hour:'.($request->user()?->id ?? $request->ip())),
        ]);

        // Staff session limits (AdminAuth) count from each portal sign-in.
        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard === 'admin' && request()->hasSession()) {
                request()->session()->put([
                    AdminAuth::STARTED_AT => now()->getTimestamp(),
                    AdminAuth::LAST_SEEN_AT => now()->getTimestamp(),
                ]);
            }
        });

        // Define morph map for all polymorphic relationships
        Relation::morphMap([
            EngageableType::PRODUCT => Product::class,
            EngageableType::POST => Post::class,
            'user' => 'App\Models\User',
            'order_stage' => 'App\Models\OrderStage',
            'order_submission' => 'App\Models\OrderSubmission',
        ]);

        Product::observe(ProductPostObserver::class);

        Gate::before(function ($user, $ability) {
            if ($user instanceof User && $user->hasRole(AdminPermissions::SUPER_ADMIN_ROLE, AdminPermissions::GUARD)) {
                return true;
            }

            return null;
        });

        // Plain XSRF-TOKEN so the SPA can read it; send it as X-CSRF-TOKEN (VerifyCsrfToken uses that without decrypt).
        EncryptCookies::except(['XSRF-TOKEN']);
    }
}
