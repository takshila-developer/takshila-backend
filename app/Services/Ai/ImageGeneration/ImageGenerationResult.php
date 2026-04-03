<?php

namespace App\Services\Ai\ImageGeneration;

final class ImageGenerationResult
{
    /**
     * @param string $imageUrl Remote URL to download (OpenAI). Empty when $imageBinary is set.
     * @param string|null $imageBinary Raw image bytes (e.g. Gemini predict base64 decode).
     */
    public function __construct(
        public readonly string $provider,
        public readonly string $model,
        public readonly string $imageUrl = '',
        public readonly ?string $imageBinary = null
    ) {}
}

