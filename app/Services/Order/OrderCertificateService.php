<?php

namespace App\Services\Order;

use App\Models\Order;
use App\Services\BlockchainApiService;
use App\Services\ImageUrlService;
use App\Services\PinataService;
use Illuminate\Support\Facades\Log;

/**
 * Issues a JewelryNFT "Certificate of Authenticity" (digital twin) for an order
 * once it has been delivered.
 *
 * Flow:
 *   1. Pin the product image to IPFS (Pinata).
 *   2. Build ERC-721 metadata describing the piece and pin it to IPFS.
 *   3. Ask the blockchain gateway to mint the certificate NFT (mintWithProvenance)
 *      and link it to the on-chain order record.
 *   4. Persist the resulting token provenance on the order.
 *
 * The operation is idempotent: an order that already carries a minted
 * certificate is skipped so repeated "delivered" events never double-mint.
 */
class OrderCertificateService
{
    public function __construct(
        private readonly BlockchainApiService $blockchain = new BlockchainApiService(),
        private readonly PinataService $pinata = new PinataService(),
        private readonly ImageUrlService $imageUrlService = new ImageUrlService(),
    ) {}

    /**
     * Mint the certificate NFT for a delivered order.
     *
     * @return array{success: bool, skipped: bool, tokenId: string|null, error: string|null}
     */
    public function issue(Order $order): array
    {
        // Idempotency guard — never mint twice for the same order.
        if ($order->nft_minted || ! empty($order->nft_token_id)) {
            return $this->result(true, skipped: true);
        }

        try {
            $order->loadMissing('items.product.category.parent');
            $firstItem = $order->items->first();

            if (! $firstItem || ! $firstItem->product) {
                Log::warning('OrderCertificateService: no product to certify', [
                    'order_id' => $order->id,
                ]);

                return $this->result(false, error: 'Order has no product to certify.');
            }

            $product     = $firstItem->product;
            $jewelryType = $product->resolvedProductTypeLabel() ?? 'Jewelry';
            $imageUrl    = $this->imageUrlService->getProductImageUrl($product);

            // Pin the product image; fall back to the direct URL if pinning fails.
            $imageCid       = null;
            $metadataImage  = $imageUrl;
            $imagePin       = $this->pinata->uploadImageFromUrl($imageUrl, 'certificate-' . $order->order_number);
            if ($imagePin['success']) {
                $imageCid      = $imagePin['cid'];
                $metadataImage = $imagePin['ipfs_url'];
            } else {
                Log::warning('OrderCertificateService: image pin failed, using source URL', [
                    'order_id' => $order->id,
                    'error'    => $imagePin['error'],
                ]);
            }

            // Build and pin ERC-721 certificate metadata.
            $metadata = $this->buildMetadata($order, $product, $jewelryType, $metadataImage);
            $metadataPin = $this->pinata->uploadFileContent(
                json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES),
                'certificate-' . $order->order_number . '.json',
                'certificate-' . $order->order_number
            );

            if (! $metadataPin['success']) {
                return $this->result(false, error: 'Failed to pin certificate metadata: ' . $metadataPin['error']);
            }

            $metadataCid = $metadataPin['cid'];
            $tokenURI    = 'ipfs://' . $metadataCid;

            // Mint the certificate NFT and link it to the on-chain order.
            $mint = $this->blockchain->mintCertificate($order->order_number, $tokenURI);

            if (! $mint['success'] || empty($mint['data'])) {
                return $this->result(false, error: $mint['error'] ?? 'Certificate mint failed.');
            }

            $data = $mint['data'];

            $order->forceFill([
                'nft_minted'           => true,
                'nft_token_id'         => $data['tokenId'] ?? null,
                'nft_token_uri'        => $tokenURI,
                'nft_metadata_cid'     => $metadataCid,
                'nft_image_cid'        => $imageCid,
                'nft_contract_address' => $data['contractAddress'] ?? null,
                'nft_tx_hash'          => $data['transactionHash'] ?? null,
                'nft_minted_at'        => now(),
                'chain_network'        => $data['chain'] ?? $order->chain_network ?? 'amoy',
            ])->save();

            Log::info('OrderCertificateService: certificate issued', [
                'order_id' => $order->id,
                'token_id' => $data['tokenId'] ?? null,
                'tx_hash'  => $data['transactionHash'] ?? null,
            ]);

            return $this->result(true, tokenId: $data['tokenId'] ?? null);
        } catch (\Exception $e) {
            Log::error('OrderCertificateService: issue failed', [
                'order_id' => $order->id,
                'error'    => $e->getMessage(),
            ]);

            return $this->result(false, error: $e->getMessage());
        }
    }

    /**
     * ERC-721 metadata for the certificate of authenticity / digital twin.
     */
    private function buildMetadata(Order $order, $product, string $jewelryType, string $imageUrl): array
    {
        return [
            'name'         => 'Certificate of Authenticity — ' . $order->order_number,
            'description'  => 'This NFT is the digital twin and certificate of authenticity for a Takshila '
                . $jewelryType . '. It immutably records the provenance of order ' . $order->order_number
                . ' on the blockchain.',
            'image'        => $imageUrl,
            'external_url' => rtrim(env('API_FRONTEND_URL', 'https://takshila.cloud'), '/') . '/profile',
            'attributes'   => [
                ['trait_type' => 'Order Number', 'value' => $order->order_number],
                ['trait_type' => 'Jewelry Type', 'value' => $jewelryType],
                ['trait_type' => 'Product', 'value' => $product->name ?? $jewelryType],
                ['trait_type' => 'Certified By', 'value' => 'Takshila'],
                ['trait_type' => 'Certificate Type', 'value' => 'Authenticity / Digital Twin'],
                ['trait_type' => 'Delivered At', 'value' => now()->toDateString()],
            ],
        ];
    }

    /**
     * @return array{success: bool, skipped: bool, tokenId: string|null, error: string|null}
     */
    private function result(bool $success, bool $skipped = false, ?string $tokenId = null, ?string $error = null): array
    {
        return [
            'success' => $success,
            'skipped' => $skipped,
            'tokenId' => $tokenId,
            'error'   => $error,
        ];
    }
}
