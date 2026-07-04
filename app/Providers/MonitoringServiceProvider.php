<?php

namespace App\Providers;

use App\Services\CloudWatch\CloudWatchService;
use App\Services\CloudWatch\LogsService;
use App\Services\CloudWatch\MetricsService;
use App\Services\CloudWatch\MonitoringContext;
use App\Services\CloudWatch\MonitoringExceptionReporter;
use App\Services\CloudWatch\RequestMetricsCollector;
use App\Services\CloudWatch\SensitiveDataMasker;
use Illuminate\Cache\Events\CacheHit;
use Illuminate\Cache\Events\CacheMissed;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Queue\Events\JobQueued;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class MonitoringServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(CloudWatchService::class);
        $this->app->singleton(MetricsService::class);
        $this->app->singleton(LogsService::class);
        $this->app->singleton(RequestMetricsCollector::class);
        $this->app->singleton(MonitoringExceptionReporter::class);

        $this->app->scoped(MonitoringContext::class);

        $this->app->singleton(SensitiveDataMasker::class, function () {
            return new SensitiveDataMasker((array) config('cloudwatch.sensitive_fields', []));
        });
    }

    public function boot(): void
    {
        if (! config('cloudwatch.enabled', false)) {
            return;
        }

        $this->registerDatabaseListener();
        $this->registerCacheListeners();
        $this->registerQueueListener();
    }

    private function registerDatabaseListener(): void
    {
        Event::listen(QueryExecuted::class, function (QueryExecuted $event) {
            if (! $this->app->bound(MonitoringContext::class)) {
                return;
            }

            $this->app->make(MonitoringContext::class)->recordQuery(
                sql: $event->sql,
                timeMs: $event->time,
                connection: $event->connectionName,
            );
        });
    }

    private function registerCacheListeners(): void
    {
        Event::listen(CacheHit::class, function () {
            if ($this->app->bound(MonitoringContext::class)) {
                $this->app->make(MonitoringContext::class)->recordCacheHit();
            }
        });

        Event::listen(CacheMissed::class, function () {
            if ($this->app->bound(MonitoringContext::class)) {
                $this->app->make(MonitoringContext::class)->recordCacheMiss();
            }
        });
    }

    private function registerQueueListener(): void
    {
        Event::listen(JobQueued::class, function () {
            if ($this->app->bound(MonitoringContext::class)) {
                $this->app->make(MonitoringContext::class)->recordDispatchedJob();
            }
        });
    }
}
