<?php

namespace App\Services\CloudWatch;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

class ExceptionLogFormatter
{
    private const MAX_TRACE_BYTES = 16000;

    /**
     * @return array<string, mixed>|null
     */
    public static function format(?Throwable $exception): ?array
    {
        if ($exception === null) {
            return null;
        }

        $payload = [
            'class' => $exception::class,
            'message' => $exception->getMessage(),
            'code' => $exception->getCode(),
            'file' => $exception->getFile(),
            'line' => $exception->getLine(),
            'stack_trace' => self::truncateTrace($exception->getTraceAsString()),
        ];

        if ($exception instanceof ValidationException) {
            $payload['validation_errors'] = $exception->errors();
        }

        if ($exception instanceof HttpExceptionInterface) {
            $payload['http_status'] = $exception->getStatusCode();
        }

        if ($exception instanceof HttpResponseException) {
            $response = $exception->getResponse();
            $payload['http_status'] = $response->getStatusCode();
        }

        $previous = $exception->getPrevious();

        if ($previous !== null) {
            $payload['previous'] = [
                'class' => $previous::class,
                'message' => $previous->getMessage(),
                'code' => $previous->getCode(),
                'file' => $previous->getFile(),
                'line' => $previous->getLine(),
            ];
        }

        return $payload;
    }

    private static function truncateTrace(string $trace): string
    {
        if (strlen($trace) <= self::MAX_TRACE_BYTES) {
            return $trace;
        }

        return substr($trace, 0, self::MAX_TRACE_BYTES).'...[truncated]';
    }
}
