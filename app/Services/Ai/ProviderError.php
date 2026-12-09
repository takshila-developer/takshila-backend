<?php

namespace App\Services\Ai;

/**
 * A failed call to an AI provider, sorted by what to do next: retry (5xx, rate limit), move on
 * to the next provider and rest this account (credit, auth), or move on (bad request, safety,
 * timeout). A request that timed out on our side is never sent again: the provider may still
 * bill it.
 */
final class ProviderError extends \RuntimeException
{
    public const CREDIT = 'credit';

    public const RATE_LIMIT = 'rate_limit';

    public const SERVER = 'server';

    public const AUTH = 'auth';

    public const CLIENT = 'client';

    public const SAFETY = 'safety';

    public const TIMEOUT = 'timeout';

    public const EMPTY = 'empty';

    private const CREDIT_WORDS = '/insufficient_quota|credit|billing|prepayment|quota|exhausted|payment required|RESOURCE_EXHAUSTED/i';

    private const SAFETY_WORDS = '/safety|moderation|content[_ ]policy|blocked|prohibited/i';

    public function __construct(
        string $message,
        public readonly string $kind,
        public readonly ?int $status = null,
        public readonly string $provider = '',
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }

    public static function fromResponse(string $provider, int $status, string $body): self
    {
        $kind = match (true) {
            $status === 402 => self::CREDIT,
            $status === 429 && preg_match(self::CREDIT_WORDS, $body) === 1 => self::CREDIT,
            $status === 429 => self::RATE_LIMIT,
            $status === 401 || $status === 403 => self::AUTH,
            $status >= 500 => self::SERVER,
            preg_match(self::SAFETY_WORDS, $body) === 1 => self::SAFETY,
            default => self::CLIENT,
        };

        $message = match ($kind) {
            self::CREDIT => "The {$provider} account is out of credit or quota (HTTP {$status}).",
            self::RATE_LIMIT => "The {$provider} account is rate limited (HTTP {$status}).",
            self::AUTH => "The {$provider} key was refused (HTTP {$status}).",
            self::SERVER => "The {$provider} service failed (HTTP {$status}).",
            self::SAFETY => "The {$provider} safety system declined the request (HTTP {$status}).",
            default => "The {$provider} service refused the request (HTTP {$status}).",
        };

        return new self($message, $kind, $status, $provider);
    }

    /** Worth sending the same request again after a short pause. */
    public function retryable(): bool
    {
        return in_array($this->kind, [self::SERVER, self::RATE_LIMIT], true);
    }

    /** The account cannot serve anyone for a while: skip it until it is topped up or fixed. */
    public function restsAccount(): bool
    {
        return in_array($this->kind, [self::CREDIT, self::AUTH], true);
    }
}
