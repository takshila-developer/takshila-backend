<?php

namespace App\Services\Ai\ImageGeneration;

interface ImageGeneratorInterface
{
    /**
     * Generate an image for a given prompt.
     *
     * @param array<string, mixed> $options
     */
    public function generate(string $prompt, array $options = []): ImageGenerationResult;
}

