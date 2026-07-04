<?php

namespace App\Http\Middleware;

use App\Logging\ApiRequestLogger;
use App\Services\CloudWatch\CloudWatchService;
use App\Services\CloudWatch\LogsService;
use App\Services\CloudWatch\MonitoringContext;
use App\Services\CloudWatch\RequestMetricsCollector;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ApiMonitoringMiddleware
{
    public function __construct(
        private readonly CloudWatchService $cloudWatch,
        private readonly MonitoringContext $context,
        private readonly ApiRequestLogger $requestLogger,
        private readonly LogsService $logsService,
        private readonly RequestMetricsCollector $metricsCollector,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $this->cloudWatch->isEnabled()) {
            return $next($request);
        }

        $this->context->bootstrap($request);
        $requestInTime = microtime(true);
        $response = null;

        try {
            $response = $next($request);
        } catch (Throwable $exception) {
            $this->context->setException($exception);

            throw $exception;
        } finally {
            $this->publishMonitoring($request, $response, $requestInTime);
        }

        if ($response instanceof Response) {
            $response->headers->set('X-Request-Id', $this->context->requestId);
        }

        return $response;
    }

    private function publishMonitoring(Request $request, ?Response $response, float $requestInTime): void
    {
        try {
            $requestOutTime = microtime(true);

            $logPayload = $this->requestLogger->build(
                $request,
                $response,
                $this->context,
                $requestInTime,
                $requestOutTime,
            );

            $this->logsService->send($logPayload);
            $this->metricsCollector->collect(
                $request,
                $response,
                $this->context,
                $requestInTime,
                $requestOutTime,
            );

            if ($this->context->exception !== null) {
                $this->context->exceptionPublished = true;
            }
        } catch (Throwable) {
            // Monitoring must never interrupt the request lifecycle.
        }
    }
}
