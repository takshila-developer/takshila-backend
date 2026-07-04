<?php

namespace App\Services\CloudWatch;

use Illuminate\Http\Request;
use Throwable;

class MonitoringExceptionReporter
{
    public function __construct(
        private readonly CloudWatchService $cloudWatch,
        private readonly MonitoringContext $context,
        private readonly LogsService $logsService,
        private readonly MetricsService $metrics,
    ) {}

    public function report(Throwable $exception): void
    {
        if (! $this->cloudWatch->isEnabled() || $this->context->exceptionPublished) {
            return;
        }

        try {
            $this->context->ensureBootstrapped();
            $this->context->setException($exception);

            $this->logsService->send([
                'event' => 'api_exception',
                'request_id' => $this->context->requestId,
                'request_id_source' => $this->context->requestIdSource,
                'exception' => [
                    'class' => $exception::class,
                    'message' => $exception->getMessage(),
                    'file' => $exception->getFile(),
                    'line' => $exception->getLine(),
                    'stack_trace' => $exception->getTraceAsString(),
                ],
                'context' => [
                    'application_name' => config('cloudwatch.application_name'),
                    'release_version' => config('cloudwatch.release_version'),
                    'environment' => app()->environment(),
                ],
            ]);

            $request = app()->bound(Request::class) ? app(Request::class) : null;
            $route = $request?->route();
            $action = $route?->getActionName();
            $controller = is_string($action) && str_contains($action, '@')
                ? explode('@', $action, 2)[0]
                : (is_string($action) ? $action : null);

            $dimensions = [
                'Endpoint' => $route?->uri() ?? ($request ? '/'.$request->path() : 'unknown'),
                'Method' => $request?->getMethod() ?? 'unknown',
                'Environment' => app()->environment(),
                'StatusCode' => '500',
                'Controller' => $controller,
                'Action' => is_string($action) && str_contains($action, '@')
                    ? explode('@', $action, 2)[1]
                    : null,
            ];

            $this->metrics->send([
                $this->metrics->buildDatum('ExceptionCount', 1, 'Count', $dimensions),
            ]);
        } catch (Throwable) {
            // Monitoring must never affect the API response.
        }
    }
}
