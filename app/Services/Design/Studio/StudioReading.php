<?php

namespace App\Services\Design\Studio;

/**
 * What one message told us: a patch to the Spec, or a refusal, or the direction it picked.
 * The model only ever fills this; the words the person reads are built from it by the studio.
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
    ) {}
}
