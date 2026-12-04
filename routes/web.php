<?php

use App\Services\CloudWatch\CloudWatchService;
use App\Services\CloudWatch\LogsService;
use App\Services\CloudWatch\MetricsService;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect('/portal/login');
});

Route::get('/admin/{path?}', function (?string $path = null) {
    $target = '/portal'.($path ? '/'.$path : '');
    $query = request()->getQueryString();

    return redirect($query ? $target.'?'.$query : $target);
})->where('path', '.*');

Route::get('/auth/google', [App\Http\Controllers\Auth\GoogleController::class, 'redirectToGoogle'])
    ->name('auth.google');
Route::get('/auth/google/callback', [App\Http\Controllers\Auth\GoogleController::class, 'handleGoogleCallback'])
    ->name('auth.google.callback');

// Operational pages: staff only (they reveal AWS configuration and the full API map, and /test writes to AWS).
$opsPagesMiddleware = ['admin', 'permission:api_logs.view,admin'];

Route::get('/api-doc', function () {
    return view('api-doc');
})->middleware($opsPagesMiddleware);

Route::get('/cloudwatch/health', function (CloudWatchService $cloudWatch) {
    $health = $cloudWatch->healthCheck();

    return response()->json([
        'cloudwatch_enabled' => config('cloudwatch.enabled'),
        'aws' => [
            'connected' => $health['connected'],
            'metrics' => $health['metrics'],
            'logs' => $health['logs'],
            'error' => $health['error'],
            'region' => config('cloudwatch.region'),
        ],
        'configuration' => [
            'namespace' => config('cloudwatch.namespace'),
            'log_group' => config('cloudwatch.log_group'),
            'log_stream_prefix' => config('cloudwatch.log_stream'),
            'queue' => config('cloudwatch.queue'),
            'application_name' => config('cloudwatch.application_name'),
        ],
    ], $health['connected'] || ! config('cloudwatch.enabled') ? 200 : 503);
})->middleware($opsPagesMiddleware);

Route::get('/cloudwatch/test', function (
    CloudWatchService $cloudWatch,
    MetricsService $metrics,
    LogsService $logs,
) {
    if (! $cloudWatch->isEnabled()) {
        return response()->json([
            'success' => false,
            'message' => 'CloudWatch monitoring is disabled. Set CLOUDWATCH_ENABLED=true to test.',
        ], 503);
    }

    if (! $cloudWatch->isConfigured()) {
        return response()->json([
            'success' => false,
            'message' => 'AWS credentials or region are not configured.',
        ], 503);
    }

    try {
        $metrics->send([
            $metrics->buildDatum('TestMetric', 1, 'Count', [
                'Endpoint' => '/cloudwatch/test',
                'Method' => 'GET',
                'Environment' => app()->environment(),
                'StatusCode' => '200',
                'Controller' => null,
                'Action' => null,
            ]),
        ]);

        $logs->send([
            'event' => 'cloudwatch_test',
            'request_id' => (string) str()->uuid(),
            'message' => 'CloudWatch monitoring test log entry',
            'context' => [
                'application_name' => config('cloudwatch.application_name'),
                'environment' => app()->environment(),
            ],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Test metric and sample log queued for CloudWatch.',
            'namespace' => config('cloudwatch.namespace'),
            'log_group' => config('cloudwatch.log_group'),
        ]);
    } catch (\Throwable $e) {
        return response()->json([
            'success' => false,
            'message' => 'CloudWatch test failed.',
            'error' => $cloudWatch->formatError($e),
        ], 500);
    }
})->middleware($opsPagesMiddleware);
