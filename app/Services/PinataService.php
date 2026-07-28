<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service for uploading files to Pinata IPFS.
 *
 * Required environment variables:
 *   PINATA_API_KEY    – API Key from app.pinata.cloud → API Keys
 *   PINATA_API_SECRET – API Secret from app.pinata.cloud → API Keys
 *   PINATA_GATEWAY    – Optional gateway, e.g. https://gateway.pinata.cloud/ipfs/
 *
 * Uses the legacy pinning API (v1) which accepts key+secret headers and never expires.
 */
class PinataService
{
    private string $apiKey;
    private string $apiSecret;
    private string $gateway;
    // Legacy pinning API – uses pinata_api_key + pinata_secret_api_key headers
    private string $uploadUrl = 'https://api.pinata.cloud/pinning/pinFileToIPFS';

    public function __construct()
    {
        $this->apiKey    = env('PINATA_API_KEY', '');
        $this->apiSecret = env('PINATA_API_SECRET', '');
        $this->gateway   = rtrim(env('PINATA_GATEWAY', 'https://gateway.pinata.cloud/ipfs/'), '/');
    }

    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    /**
     * Download an image from $imageUrl and pin it on Pinata.
     *
     * @return array{success: bool, cid: string|null, ipfs_url: string|null, error: string|null}
     */
    public function uploadImageFromUrl(string $imageUrl, string $name = 'product-image'): array
    {
        try {
            $this->assertConfigured();

            Log::info('PinataService: uploadImageFromUrl called', [
                'name'  => $name,
                'image' => $imageUrl,
            ]);

            // Fetch the image bytes
            $download = Http::timeout(30)->get($imageUrl);

            if (! $download->successful()) {
                throw new \RuntimeException(
                    "Failed to download image (HTTP {$download->status()}): {$imageUrl}"
                );
            }

            $content     = $download->body();
            $contentType = $download->header('Content-Type') ?? 'image/jpeg';
            $fileName    = $name . '.' . $this->extensionFromContentType($contentType);

            return $this->pinFile($content, $fileName, $name);

        } catch (\Exception $e) {
            Log::error('PinataService: uploadImageFromUrl failed', [
                'url'   => $imageUrl,
                'error' => $e->getMessage(),
            ]);

            return $this->errorResult($e->getMessage());
        }
    }

    /**
     * Pin raw file bytes to Pinata.
     *
     * @return array{success: bool, cid: string|null, ipfs_url: string|null, error: string|null}
     */
    public function uploadFileContent(string $content, string $fileName, string $name = ''): array
    {
        try {
            $this->assertConfigured();

            return $this->pinFile($content, $fileName, $name ?: $fileName);

        } catch (\Exception $e) {
            Log::error('PinataService: uploadFileContent failed', [
                'fileName' => $fileName,
                'error'    => $e->getMessage(),
            ]);

            return $this->errorResult($e->getMessage());
        }
    }

    // -------------------------------------------------------------------------
    // Internals
    // -------------------------------------------------------------------------

    /**
     * Multipart-upload bytes to Pinata's legacy pinning API (v1).
     *
     * @return array{success: bool, cid: string|null, ipfs_url: string|null, error: string|null}
     */
    private function pinFile(string $content, string $fileName, string $pinName): array
    {
        Log::info('PinataService: uploading file to IPFS', [
            'name'       => $pinName,
            'file'       => $fileName,
            'size_bytes' => strlen($content),
        ]);

        $response = Http::withHeaders([
                'pinata_api_key'        => $this->apiKey,
                'pinata_secret_api_key' => $this->apiSecret,
            ])
            ->timeout(60)
            ->attach('file', $content, $fileName)
            ->post($this->uploadUrl, [
                'pinataMetadata' => json_encode(['name' => $pinName]),
            ]);

        if (! $response->successful()) {
            throw new \RuntimeException('Pinata API error: ' . $response->body());
        }

        // v1 response: { IpfsHash: "Qm..." }
        $cid = $response->json('IpfsHash');

        if (empty($cid)) {
            throw new \RuntimeException('Pinata returned no CID. Response: ' . $response->body());
        }

        $ipfsUrl = $this->gateway . '/' . $cid;

        Log::info('PinataService: file pinned successfully', [
            'name'     => $pinName,
            'cid'      => $cid,
            'ipfs_url' => $ipfsUrl,
        ]);

        return [
            'success'  => true,
            'cid'      => $cid,
            'ipfs_url' => $ipfsUrl,
            'error'    => null,
        ];
    }

    private function assertConfigured(): void
    {
        if (empty($this->apiKey) || empty($this->apiSecret)) {
            throw new \RuntimeException('PINATA_API_KEY and PINATA_API_SECRET must be configured in .env');
        }
    }

    private function extensionFromContentType(string $contentType): string
    {
        $map = [
            'image/jpeg' => 'jpg',
            'image/jpg'  => 'jpg',
            'image/png'  => 'png',
            'image/gif'  => 'gif',
            'image/webp' => 'webp',
        ];

        $mime = strtolower(trim(explode(';', $contentType)[0]));

        return $map[$mime] ?? 'jpg';
    }

    /**
     * @return array{success: false, cid: null, ipfs_url: null, error: string}
     */
    private function errorResult(string $message): array
    {
        return [
            'success'  => false,
            'cid'      => null,
            'ipfs_url' => null,
            'error'    => $message,
        ];
    }
}
