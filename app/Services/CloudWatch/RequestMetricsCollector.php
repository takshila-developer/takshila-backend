<?php

namespace App\Services\CloudWatch;

use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequestMetricsCollector
{
    public function __construct(
        private readonly MetricsService $metrics,
    ) {}

    public function collect(
        Request $request,
        ?Response $response,
        MonitoringContext $context,
        float $requestInTime,
        float $requestOutTime,
    ): void {
        $route = $request->route();
        $controllerAction = $this->resolveControllerAction($route);
        $statusCode = $response?->getStatusCode();
        $endpoint = $route?->uri() ?? '/'.$request->path();

        $dimensions = [
            'Endpoint' => $endpoint,
            'Method' => $request->getMethod(),
            'Environment' => app()->environment(),
            'StatusCode' => $statusCode !== null ? (string) $statusCode : 'unknown',
            'Controller' => $this->shortClassName($controllerAction['controller']),
            'Action' => $controllerAction['action'],
        ];

        $processingTimeMs = ($requestOutTime - $context->requestStartTime) * 1000;
        $responseTimeMs = ($requestOutTime - $requestInTime) * 1000;
        $memoryUsageMb = memory_get_usage(true) / 1048576;
        $peakMemoryMb = memory_get_peak_usage(true) / 1048576;

        $metricData = [
            $this->metrics->buildDatum('RequestCount', 1, 'Count', $dimensions),
            $this->metrics->buildDatum('ResponseTime', $responseTimeMs, 'Milliseconds', $dimensions),
            $this->metrics->buildDatum('ProcessingTime', $processingTimeMs, 'Milliseconds', $dimensions),
            $this->metrics->buildDatum('MemoryUsage', $memoryUsageMb, 'Megabytes', $dimensions),
            $this->metrics->buildDatum('PeakMemoryUsage', $peakMemoryMb, 'Megabytes', $dimensions),
            $this->metrics->buildDatum('DatabaseQueryCount', $context->queryCount, 'Count', $dimensions),
            $this->metrics->buildDatum('DatabaseQueryTime', $context->totalQueryTimeMs, 'Milliseconds', $dimensions),
            $this->metrics->buildDatum('QueueJobs', $context->dispatchedJobs, 'Count', $dimensions),
        ];

        if ($context->openaiCalls > 0) {
            $metricData[] = $this->metrics->buildDatum('OpenAICalls', $context->openaiCalls, 'Count', $dimensions);
            $metricData[] = $this->metrics->buildDatum('OpenAITokensIn', $context->openaiTokensIn, 'Count', $dimensions);
            $metricData[] = $this->metrics->buildDatum('OpenAITokensOut', $context->openaiTokensOut, 'Count', $dimensions);
            $metricData[] = $this->metrics->buildDatum('OpenAICost', $context->openaiCost, 'None', $dimensions);
        }

        if ($context->s3Uploads > 0) {
            $metricData[] = $this->metrics->buildDatum('S3Uploads', $context->s3Uploads, 'Count', $dimensions);
        }

        if ($statusCode !== null) {
            foreach ((array) config('cloudwatch.http_status_metrics', []) as $code) {
                if ($statusCode === (int) $code) {
                    $metricData[] = $this->metrics->buildDatum('HTTP'.$code, 1, 'Count', $dimensions);
                }
            }
        }

        if ($context->exception !== null) {
            $metricData[] = $this->metrics->buildDatum('ExceptionCount', 1, 'Count', $dimensions);
        }

        $this->metrics->send($metricData);
    }

    /**
     * @return array{controller: string|null, action: string|null}
     */
    private function resolveControllerAction(mixed $route): array
    {
        if ($route === null) {
            return ['controller' => null, 'action' => null];
        }

        $action = $route->getActionName();

        if ($action === 'Closure' || ! is_string($action)) {
            return ['controller' => null, 'action' => 'Closure'];
        }

        if (str_contains($action, '@')) {
            [$controller, $method] = explode('@', $action, 2);

            return ['controller' => $controller, 'action' => $method];
        }

        if (str_contains($action, '::')) {
            [$controller, $method] = explode('::', $action, 2);

            return ['controller' => $controller, 'action' => $method];
        }

        return ['controller' => $action, 'action' => null];
    }

    private function shortClassName(?string $class): ?string
    {
        if ($class === null) {
            return null;
        }

        $parts = explode('\\', $class);

        return end($parts) ?: $class;
    }
}
