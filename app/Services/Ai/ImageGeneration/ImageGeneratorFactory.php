<?php

namespace App\Services\Ai\ImageGeneration;

use App\Models\Credential;

final class ImageGeneratorFactory
{
    /**
     * Resolve generator from credentials `service` column (e.g. openai, gemini).
     */
    public static function makeForService(string $service): ImageGeneratorInterface
    {
        $service = strtolower(trim($service));

        return match ($service) {
            Credential::SERVICE_OPENAI => new OpenAiImageGenerator(),
            Credential::SERVICE_GEMINI, 'google' => new GeminiImageGenerator(),
            Credential::SERVICE_FLUX, 'bfl' => new FluxImageGenerator(),
            default => throw new \InvalidArgumentException("Unsupported AI image service: {$service}"),
        };
    }

    public static function make(?string $provider = null): ImageGeneratorInterface
    {
        $provider = strtolower(trim((string) $provider));

        if ($provider === '' || $provider === 'openai') {
            return new OpenAiImageGenerator();
        }

        if ($provider === 'gemini' || $provider === 'google') {
            return new GeminiImageGenerator();
        }

        if ($provider === 'flux' || $provider === 'bfl') {
            return new FluxImageGenerator();
        }

        throw new \InvalidArgumentException("Unsupported image generation provider: {$provider}");
    }
}

