<?php

namespace App\Services\Ai\ImageGeneration;

use App\Models\Provider;

final class ImageGeneratorFactory
{
    /**
     * Resolve generator from provider `code` (e.g. openai, gemini, flux).
     */
    public static function makeForProviderCode(string $code): ImageGeneratorInterface
    {
        $code = strtolower(trim($code));

        return match ($code) {
            Provider::CODE_OPENAI => new OpenAiImageGenerator(),
            Provider::CODE_GEMINI, 'google' => new GeminiImageGenerator(),
            Provider::CODE_FLUX, 'bfl' => new FluxImageGenerator(),
            default => throw new \InvalidArgumentException("Unsupported AI image provider: {$code}"),
        };
    }

    /** @deprecated use makeForProviderCode */
    public static function makeForService(string $service): ImageGeneratorInterface
    {
        return self::makeForProviderCode($service);
    }

    public static function make(?string $provider = null): ImageGeneratorInterface
    {
        return self::makeForProviderCode((string) $provider);
    }
}

