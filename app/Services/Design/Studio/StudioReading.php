<?php

namespace App\Services\Design\Studio;

/**
 * What one message told us: a patch to the Spec, or a refusal, or the direction it picked, or a
 * version it points at (target) and whether it only asks to go back to it (revert). A question
 * (intent "question") carries its answer in reply; a design message may carry one short line.
 * Intent "view" asks to see the piece on show from another angle, with no design change.
 * The studio checks every reply before the person reads it.
 */
final class StudioReading
{
    /**
     * @param  array{spec: array<string, mixed>, details_add: list<string>, details_remove: list<string>}  $patch
     */
    public function __construct(
        public readonly array $patch,
        public readonly ?string $refusal = null,
        public readonly ?string $choose = null,
        public readonly string $source = 'model',
        public readonly ?int $target = null,
        public readonly bool $revert = false,
        public readonly ?string $reply = null,
        public readonly string $intent = 'design',
    ) {}
}
