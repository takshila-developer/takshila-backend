<?php

namespace App\Services\Design\Studio;

/**
 * Decides whether the server may fetch an image URL a client supplied (remix starting
 * points). Only https URLs on hosts the platform itself serves images from are allowed,
 * so the server can never be steered at internal addresses.
 */
final class TrustedImageUrl
{
    public static function isTrusted(string $url): bool
    {
        $parts = parse_url(trim($url));
        if (! is_array($parts) || ($parts['scheme'] ?? '') !== 'https' || empty($parts['host'])) {
            return false;
        }
        if (isset($parts['user']) || isset($parts['pass'])) {
            return false;
        }
        if (isset($parts['port']) && (int) $parts['port'] !== 443) {
            return false;
        }

        $host = strtolower((string) $parts['host']);
        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return false;
        }

        return in_array($host, self::allowedHosts(), true);
    }

    /**
     * @return list<string>
     */
    public static function allowedHosts(): array
    {
        $hosts = [];
        foreach ([config('cdn.bunny.url'), config('filesystems.disks.s3.url'), config('app.url'), config('services.frontend.url')] as $url) {
            $host = is_string($url) && $url !== '' ? parse_url($url, PHP_URL_HOST) : null;
            if (is_string($host) && $host !== '') {
                $hosts[] = strtolower($host);
            }
        }

        $bucket = config('filesystems.disks.s3.bucket');
        $region = config('filesystems.disks.s3.region');
        if (is_string($bucket) && $bucket !== '') {
            $hosts[] = strtolower($bucket.'.s3.amazonaws.com');
            if (is_string($region) && $region !== '') {
                $hosts[] = strtolower($bucket.'.s3.'.$region.'.amazonaws.com');
            }
        }

        return array_values(array_unique($hosts));
    }
}
