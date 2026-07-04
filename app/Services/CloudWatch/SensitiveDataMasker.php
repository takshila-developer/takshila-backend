<?php

namespace App\Services\CloudWatch;

class SensitiveDataMasker
{
    private const MASK = '***';

    /**
     * @param  array<int, string>  $sensitiveFields
     */
    public function __construct(
        private readonly array $sensitiveFields,
    ) {}

    public function mask(mixed $data): mixed
    {
        if (! is_array($data)) {
            return $data;
        }

        $masked = [];

        foreach ($data as $key => $value) {
            if ($this->isSensitiveKey((string) $key)) {
                $masked[$key] = self::MASK;

                continue;
            }

            if (is_array($value)) {
                $masked[$key] = $this->mask($value);

                continue;
            }

            $masked[$key] = $value;
        }

        return $masked;
    }

    public function maskHeaders(array $headers): array
    {
        $masked = [];

        foreach ($headers as $name => $values) {
            $masked[$name] = $this->isSensitiveKey((string) $name)
                ? [self::MASK]
                : $values;
        }

        return $masked;
    }

    private function isSensitiveKey(string $key): bool
    {
        $normalized = strtolower(str_replace(['-', '_'], '', $key));

        foreach ($this->sensitiveFields as $field) {
            $fieldNormalized = strtolower(str_replace(['-', '_'], '', $field));

            if ($normalized === $fieldNormalized || str_contains($normalized, $fieldNormalized)) {
                return true;
            }
        }

        return false;
    }
}
