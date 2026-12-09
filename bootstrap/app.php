<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware([
                'web',
                \App\Http\Middleware\ApiMonitoringMiddleware::class,
            ])
                ->prefix('portal')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));

            Route::prefix('api/v1')      
                ->middleware('api')
                ->group(base_path('routes/api.php'));

            // Onboarding API routes
            Route::prefix('api/v1')
                ->middleware('api')
                ->group(base_path('routes/onboarding.php'));

            // Artisan dashboard API (Sanctum — same users table)
            Route::prefix('api/v1')
                ->middleware('api')
                ->group(base_path('routes/artisan.php'));

            Route::prefix('api/v1')
                ->middleware('api')
                ->group(base_path('routes/careers.php'));

            // Bulk product import (scripts/jewellery-import), guarded by PRODUCT_IMPORT_KEY
            Route::prefix('api/v1')
                ->middleware('api')
                ->group(base_path('routes/import.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        // This app is API/SPA-only and has no named "login" route. Without this
        // override, Laravel's default redirectGuestsTo(fn () => route('login'))
        // throws RouteNotFoundException on every unauthenticated request instead
        // of returning a normal 401 JSON response.
        $middleware->redirectGuestsTo(fn () => null);

        // Admin/API hosts must never show up in search results (takshila.co is the only indexable site).
        $middleware->append(\App\Http\Middleware\NoIndexResponses::class);
        $middleware->append(\App\Http\Middleware\SecurityHeaders::class);
        $middleware->append(\App\Http\Middleware\RedactServerErrorDetails::class);

        // Only answer for our own host names, so redirects and emailed links can't be pointed elsewhere
        // through a forged Host header. APP_URL's host is always trusted; add others with TRUSTED_HOSTS.
        $middleware->trustHosts(at: fn () => array_map(
            fn (string $host): string => '^'.preg_quote($host).'$',
            array_values(array_unique(array_filter([
                parse_url((string) config('app.url'), PHP_URL_HOST),
                ...config('app.trusted_hosts', []),
            ]))),
        ), subdomains: false);

        // IMPORTANT:
        // Don't replace the default "web" middleware stack. Sanctum's SPA cookie auth
        // relies on the normal cookie + session middleware pipeline.
        $middleware->web(append: [
            StartSession::class,
        ]);

        // Enable Sanctum SPA cookie authentication for first-party frontends.
        // This configures the API middleware stack to support sessions + CSRF for stateful domains.
        $middleware->statefulApi();

        $middleware->validateCsrfTokens(except: [
            'api/v1/careers/jobs/*/applications',
        ]);

        $middleware->api(prepend: [
            \Illuminate\Http\Middleware\HandleCors::class,
        ]);

        $middleware->api(append: [
            \App\Http\Middleware\ApiMonitoringMiddleware::class,
            \App\Http\Middleware\RenewAuthSession::class,
            \App\Http\Middleware\CaptureAmplitudeDevice::class,
        ]);
        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminAuth::class,
            'role' => \Spatie\Permission\Middleware\RoleMiddleware::class,
            'permission' => \Spatie\Permission\Middleware\PermissionMiddleware::class,
            'role_or_permission' => \Spatie\Permission\Middleware\RoleOrPermissionMiddleware::class,
            'artisan' => \App\Http\Middleware\EnsureArtisanPortalAccess::class,
            'product.import' => \App\Http\Middleware\EnsureProductImportKey::class,
            'verified' => \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
            'signed' => \Illuminate\Routing\Middleware\ValidateSignature::class,
            'throttle' => \Illuminate\Routing\Middleware\ThrottleRequests::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->shouldRenderJsonWhen(function (\Illuminate\Http\Request $request, \Throwable $exception) {
            return $request->is('api/*') || $request->expectsJson();
        });

        $exceptions->reportable(function (\Throwable $e) {
            app(\App\Services\CloudWatch\MonitoringExceptionReporter::class)->report($e);
        });
    })->create();
