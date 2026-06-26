<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Service for interacting with the Takshila blockchain / NFT minting API.
 *
 * Required environment variables:
 *   BLOCKCHAIN_API_URL  – Base URL  (default: http://localhost:3002)
 *   BLOCKCHAIN_API_KEY  – x-api-key header value
 */
class BlockchainApiService
{
    private string $apiUrl;
    private string $apiKey;

    public function __construct()
    {
        $this->apiUrl = rtrim(env('BLOCKCHAIN_API_URL', 'http://localhost:3002'), '/');
        $this->apiKey = env('BLOCKCHAIN_API_KEY', '');
    }

    // -------------------------------------------------------------------------
    // Public API
    // -------------------------------------------------------------------------

    /**
     * Register a placed order on-chain and mint an NFT for it.
     *
     * @param  string  $orderId       Order number (e.g. "ORD20260528ABCDEF")
     * @param  string  $customerId    Customer identifier – typically their e-mail
     * @param  string  $customerName  Full customer name
     * @param  string  $jewelryType   Jewelry / product type (e.g. "Ring")
     * @param  string  $ipfsCid       IPFS CID of the product image pinned on Pinata
     * @return array{success: bool, data: array|null, error: string|null}
     */
    public function mintOrderNft(
        string $orderId,
        string $customerId,
        string $customerName,
        string $jewelryType,
        string $ipfsCid
    ): array {
        try {
            $this->assertConfigured();

            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
            ])
            ->timeout(30)
            ->post("{$this->apiUrl}/api/orders", [
                'chain'        => 'amoy',
                'orderId'      => $orderId,
                'customerId'   => $customerId,
                'customerName' => $customerName,
                'jewelryType'  => $jewelryType,
                'customDesign' => $ipfsCid,
            ]);

            if (! $response->successful()) {
                throw new \RuntimeException(
                    "Blockchain API returned HTTP {$response->status()}: " . $response->body()
                );
            }

            Log::info('BlockchainApiService: NFT minted', [
                'order_id'  => $orderId,
                'ipfs_cid'  => $ipfsCid,
                'response'  => $response->json(),
            ]);

            return [
                'success' => true,
                'data'    => $response->json(),
                'error'   => null,
            ];

        } catch (\Exception $e) {
            Log::error('BlockchainApiService: mintOrderNft failed', [
                'order_id' => $orderId,
                'error'    => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'data'    => null,
                'error'   => $e->getMessage(),
            ];
        }
    }

    /**
     * Update the status of an existing on-chain order.
     *
     * @param  string  $orderId  Order number (e.g. "ORD20260528ABCDEF")
     * @param  int     $status   Numeric status code (1–7)
     * @return array{success: bool, data: array|null, error: string|null}
     */
    public function updateOrderStatus(string $orderId, int $status): array
    {
        try {
            $this->assertConfigured();

            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
            ])
            ->timeout(30)
            ->patch("{$this->apiUrl}/api/orders/{$orderId}/status", [
                'chain'  => 'amoy',
                'status' => $status,
            ]);

            if (! $response->successful()) {
                throw new \RuntimeException(
                    "Blockchain API returned HTTP {$response->status()}: " . $response->body()
                );
            }

            Log::info('BlockchainApiService: order status updated', [
                'order_id' => $orderId,
                'status'   => $status,
                'response' => $response->json(),
            ]);

            return [
                'success' => true,
                'data'    => $response->json(),
                'error'   => null,
            ];

        } catch (\Exception $e) {
            Log::error('BlockchainApiService: updateOrderStatus failed', [
                'order_id' => $orderId,
                'status'   => $status,
                'error'    => $e->getMessage(),
            ]);

            return [
                'success' => false,
                'data'    => null,
                'error'   => $e->getMessage(),
            ];
        }
    }

    // -------------------------------------------------------------------------
    // Internals
    // -------------------------------------------------------------------------

    private function assertConfigured(): void
    {
        if (empty($this->apiKey)) {
            throw new \RuntimeException('BLOCKCHAIN_API_KEY is not configured in .env');
        }
    }
}
