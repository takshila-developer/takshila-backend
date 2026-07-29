<?php

namespace App\Logging;

use App\Services\CloudWatch\MonitoringContext;
use App\Services\CloudWatch\SensitiveDataMasker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ApiRequestLogger
{
    public function __construct(
        private readonly SensitiveDataMasker $masker,
    ) {}

    public function build(
        Request $request,
        ?Response $response,
        MonitoringContext $context,
        float $requestInTime,
        float $requestOutTime,
    ): array {
        $route = $request->route();
        $controllerAction = $this->resolveControllerAction($route);
        $processingTimeMs = round(($requestOutTime - $context->requestStartTime) * 1000, 2);
        $responseTimeMs = round(($requestOutTime - $requestInTime) * 1000, 2);

        return [
            'event' => $this->resolveEventName($request),
            'request_id' => $context->requestId,
            'request_id_source' => $context->requestIdSource,
            'request' => $this->buildRequestSection($request, $route, $controllerAction),
            'response' => $this->buildResponseSection($response),
            'timing' => [
                'request_in_time' => $this->formatTimestamp($requestInTime),
                'request_out_time' => $this->formatTimestamp($requestOutTime),
                'processing_time_ms' => $processingTimeMs,
                'response_time_ms' => $responseTimeMs,
            ],
            'user' => $this->buildUserSection(),
            'authentication' => [
                'guard' => Auth::getDefaultDriver(),
            ],
            'server' => $this->buildServerSection(),
            'database' => [
                'query_count' => $context->queryCount,
                'total_query_time_ms' => round($context->totalQueryTimeMs, 2),
                'slow_queries' => $context->slowQueries,
            ],
            'cache' => [
                'hits' => $context->cacheHits,
                'misses' => $context->cacheMisses,
            ],
            'queue' => [
                'dispatched_jobs' => $context->dispatchedJobs,
            ],
            'storage' => [
                's3_uploads' => $context->s3Uploads,
            ],
            'external_services' => [
                'openai_calls' => $context->openaiCalls,
                'openai_model' => $context->openaiModel,
                'openai_tokens_in' => $context->openaiTokensIn,
                'openai_tokens_out' => $context->openaiTokensOut,
                'openai_cost' => round($context->openaiCost, 6),
                'external_api_time_ms' => round($context->externalApiTimeMs, 2),
            ],
            'context' => $this->buildContextSection(),
            'exception' => $this->buildExceptionSection($context->exception),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildRequestSection(Request $request, mixed $route, array $controllerAction): array
    {
        $payload = $this->extractPayload($request);

        return [
            'method' => $request->getMethod(),
            'url' => '/'.$request->path(),
            'full_url' => $request->fullUrl(),
            'route' => $route?->getName(),
            'controller' => $controllerAction['controller'],
            'action' => $controllerAction['action'],
            'route_parameters' => $this->masker->mask($route?->parameters() ?? []),
            'query_parameters' => $this->masker->mask($request->query()),
            'payload' => $this->masker->mask($payload),
            'headers' => $this->masker->maskHeaders($request->headers->all()),
            'ip' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'content_type' => $request->header('Content-Type'),
            'content_length' => $request->header('Content-Length'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildResponseSection(?Response $response): array
    {
        if ($response === null) {
            return [
                'status_code' => null,
                'headers' => [],
                'response_size_bytes' => 0,
            ];
        }

        $content = $response->getContent();

        return [
            'status_code' => $response->getStatusCode(),
            'headers' => $this->masker->maskHeaders($response->headers->all()),
            'response_size_bytes' => is_string($content) ? strlen($content) : 0,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildUserSection(): array
    {
        $user = Auth::user();

        return [
            'id' => $user?->getAuthIdentifier(),
            'email' => $user?->email,
            'authenticated' => Auth::check(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildServerSection(): array
    {
        return [
            'hostname' => gethostname() ?: null,
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'environment' => app()->environment(),
            'memory_usage_mb' => round(memory_get_usage(true) / 1048576, 2),
            'peak_memory_mb' => round(memory_get_peak_usage(true) / 1048576, 2),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildContextSection(): array
    {
        return [
            'application_name' => config('cloudwatch.application_name'),
            'release_version' => config('cloudwatch.release_version'),
            'git_commit' => $this->resolveGitCommit(),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function buildExceptionSection(?Throwable $exception): ?array
    {
        if ($exception === null) {
            return null;
        }

        return [
            'class' => $exception::class,
            'message' => $exception->getMessage(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'stack_trace' => $exception->getTraceAsString(),
        ];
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

    /**
     * @return array<string, mixed>|array<int, mixed>|string|null
     */
    private function extractPayload(Request $request): mixed
    {
        if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
            return null;
        }

        $content = $request->getContent();
        $maxBytes = (int) config('cloudwatch.max_payload_bytes', 65536);

        if (is_string($content) && strlen($content) > $maxBytes) {
            return [
                '_truncated' => true,
                'size_bytes' => strlen($content),
            ];
        }

        if ($request->isJson()) {
            $json = $request->json()->all();

            return $json === [] ? null : $json;
        }

        $input = $request->all();

        return $input === [] ? null : $input;
    }

    private function resolveEventName(Request $request): string
    {
        if ($request->is('portal') || $request->is('portal/*')) {
            return 'portal_request';
        }

        return (string) config('cloudwatch.event_name', 'api_request');
    }

    private function formatTimestamp(float $microtime): string
    {
        return gmdate('c', (int) $microtime);
    }

    private function resolveGitCommit(): ?string
    {
        $configured = config('cloudwatch.git_commit');

        if (is_string($configured) && $configured !== '') {
            return $configured;
        }

        $headFile = base_path('.git/HEAD');

        if (! is_readable($headFile)) {
            return null;
        }

        $head = trim((string) file_get_contents($headFile));

        if (str_starts_with($head, 'ref:')) {
            $ref = trim(substr($head, 4));
            $refFile = base_path('.git/'.$ref);

            if (is_readable($refFile)) {
                return substr(trim((string) file_get_contents($refFile)), 0, 12);
            }
        }

        return strlen($head) >= 7 ? substr($head, 0, 12) : null;
    }
}
