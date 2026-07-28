<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use App\Models\Order;

/**
 * Service for interacting with the Takshila blockchain / NFT minting API.
 *
 * Required environment variables:
 *   BLOCKCHAIN_API_URL  – Base URL  (default: http://localhost:3002)
 *   BLOCKCHAIN_API_KEY  – x-api-key header value
 *   BLOCKCHAIN_CHAIN    – Target network name (default: amoy)
 */
class BlockchainApiService
{
    private string $apiUrl;
    private string $apiKey;
    private string $chain;

    public function __construct()
    {
        $this->apiUrl = rtrim(config('blockchain.api_url'), '/');
        $this->apiKey = config('blockchain.api_key');
        $this->chain  = config('blockchain.chain');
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
                'chain'        => $this->chain,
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
                'chain'  => $this->chain,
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

            // Persist the freshest on-chain state so verification reflects the
            // latest status and points the explorer at the update transaction.
            $data = $response->json();
            Order::where('order_number', $orderId)->update([
                'chain_network'      => $data['chain'] ?? $this->chain,
                'chain_status'       => $data['status'] ?? null,
                'chain_tx_hash'      => $data['transactionHash'] ?? null,
                'chain_block_number' => $data['blockNumber'] ?? null,
                'chain_recorded_at'  => now(),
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

    /**
     * Read an order's live blockchain provenance and trust metadata.
     *
     * @param  string  $orderId
     * @return array{success: bool, data: array|null, error: string|null}
     */
    public function verifyOrder(string $orderId): array
    {
        try {
            $this->assertConfigured();

            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
            ])
            ->timeout(15)
            ->connectTimeout(5)
            ->get("{$this->apiUrl}/api/orders/verify/{$orderId}", [
                'chain' => $this->chain,
            ]);

            // A 404 means the order is simply not recorded on-chain yet.
            // This is a valid state, not a failure of the verification call.
            if ($response->status() === 404) {
                Log::info('BlockchainApiService: order not found on chain', [
                    'order_id' => $orderId,
                ]);

                return [
                    'success'   => true,
                    'data'      => null,
                    'error'     => null,
                    'not_found' => true,
                ];
            }

            if (! $response->successful()) {
                throw new \RuntimeException(
                    "Blockchain API returned HTTP {$response->status()}: " . $response->body()
                );
            }

            Log::info('BlockchainApiService: order verified', [
                'order_id' => $orderId,
                'response' => $response->json(),
            ]);

            return [
                'success'   => true,
                'data'      => $response->json(),
                'error'     => null,
                'not_found' => false,
            ];
        } catch (\Exception $e) {
            Log::error('BlockchainApiService: verifyOrder failed', [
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
     * Mint a JewelryNFT certificate of authenticity (digital twin) for an order
     * and link it to the on-chain order record.
     *
     * @param  string       $orderId   Order number (e.g. "ORD20260528ABCDEF")
     * @param  string       $tokenURI  IPFS/HTTPS URI of the certificate metadata
     * @param  string|null  $recipient Optional wallet to receive the NFT
     * @return array{success: bool, data: array|null, error: string|null}
     */
    public function mintCertificate(
        string $orderId,
        string $tokenURI,
        ?string $recipient = null
    ): array {
        try {
            $this->assertConfigured();

            $payload = [
                'chain'    => $this->chain,
                'tokenURI' => $tokenURI,
            ];

            if (! empty($recipient)) {
                $payload['recipientAddress'] = $recipient;
            }

            $response = Http::withHeaders([
                'x-api-key' => $this->apiKey,
            ])
            ->timeout(60)
            ->post("{$this->apiUrl}/api/orders/{$orderId}/certificate", $payload);

            if (! $response->successful()) {
                throw new \RuntimeException(
                    "Blockchain API returned HTTP {$response->status()}: " . $response->body()
                );
            }

            Log::info('BlockchainApiService: certificate NFT minted', [
                'order_id' => $orderId,
                'response' => $response->json(),
            ]);

            return [
                'success' => true,
                'data'    => $response->json(),
                'error'   => null,
            ];
        } catch (\Exception $e) {
            Log::error('BlockchainApiService: mintCertificate failed', [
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
