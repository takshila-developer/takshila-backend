<?php

namespace App\Jobs;

use App\Models\Order;
use App\Services\Order\OrderCertificateService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * Mints the certificate-of-authenticity / digital-twin NFT for a delivered
 * order in the background so the admin "mark as delivered" request returns
 * immediately instead of blocking on IPFS pinning + on-chain minting.
 */
class IssueOrderCertificateJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** IPFS pinning + minting can be slow; allow generous headroom. */
    public int $timeout = 180;

    /** Retry a few times to survive transient RPC / IPFS hiccups. */
    public int $tries = 3;

    /** Seconds to wait between retries. */
    public array $backoff = [10, 30, 60];

    public function __construct(public Order $order) {}

    public function handle(OrderCertificateService $certificates): void
    {
        Log::info('IssueOrderCertificateJob: started', [
            'order_id'     => $this->order->id,
            'order_number' => $this->order->order_number,
        ]);

        $result = $certificates->issue($this->order);

        Log::info('IssueOrderCertificateJob: finished', [
            'order_id' => $this->order->id,
            'result'   => $result,
        ]);
    }

    public function failed(\Throwable $e): void
    {
        Log::error('IssueOrderCertificateJob: failed', [
            'order_id' => $this->order->id,
            'error'    => $e->getMessage(),
        ]);
    }
}
