<?php

namespace App\Services\Design\Studio;

/**
 * A failure the studio wants to show the person, with the HTTP status to answer with.
 */
final class StudioException extends \RuntimeException
{
    public function __construct(
        string $message,
        public readonly int $status = 422,
        public readonly ?string $errorCode = null,
    ) {
        parent::__construct($message);
    }
}
