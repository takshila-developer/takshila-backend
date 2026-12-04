<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Many handlers return exception text with 5xx responses (`'error' => $e->getMessage()`,
 * `'Failed to …: '.$e->getMessage()`). Outside debug mode, strip what would expose SQL, paths or
 * class names; deliberate user-facing messages and error codes are kept.
 */
class RedactServerErrorDetails
{
    private const INTERNAL_KEYS = ['error', 'errors', 'exception', 'trace', 'file', 'line', 'debug', 'sql'];

    private const TECHNICAL_TEXT = '/SQLSTATE|PDOException|QueryException|Exception\b|Stack trace|\/var\/www|\/home\/|\.php\b|\bon line \d|Undefined (array key|index|variable|property|offset|method)|Call to (a member|undefined)|cURL error|Connection (refused|timed out|reset)|Could not resolve host|GuzzleHttp|Aws\\\\|Stripe\\\\|Illuminate\\\\|Symfony\\\\|App\\\\|syntax error|Integrity constraint|Duplicate entry|Unknown column|doesn\'t exist|No query results for model|Allowed memory size|Maximum execution time/i';

    public const GENERIC_MESSAGE = 'Something went wrong on our side. Please try again.';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (config('app.debug') || $response->getStatusCode() < 500 || ! $response instanceof JsonResponse) {
            return $response;
        }

        $data = $response->getData(true);
        if (! is_array($data)) {
            return $response;
        }

        foreach (self::INTERNAL_KEYS as $key) {
            unset($data[$key]);
        }

        if (isset($data['message']) && is_string($data['message'])) {
            $data['message'] = self::publicMessage($data['message']);
        }

        $requestId = $response->headers->get('X-Request-Id') ?: $request->headers->get('X-Request-Id');
        if ($requestId) {
            $data['request_id'] = $requestId;
        }

        return $response->setData($data);
    }

    /** "Failed to place order: SQLSTATE[…]" becomes "Failed to place order"; wholly technical text becomes generic. */
    public static function publicMessage(string $message): string
    {
        if (! preg_match(self::TECHNICAL_TEXT, $message)) {
            return $message;
        }

        $prefix = trim(strstr($message, ': ', true) ?: '');

        return $prefix !== '' && ! preg_match(self::TECHNICAL_TEXT, $prefix) ? $prefix : self::GENERIC_MESSAGE;
    }
}
