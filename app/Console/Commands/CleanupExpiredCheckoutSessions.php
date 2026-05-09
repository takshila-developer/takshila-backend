<?php

namespace App\Console\Commands;

use App\Models\CheckoutSession;
use Illuminate\Console\Command;

class CleanupExpiredCheckoutSessions extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'checkout-sessions:cleanup';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Delete checkout sessions where expires_at is in the past';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $deletedCount = CheckoutSession::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->delete();

        $this->info("Deleted {$deletedCount} expired checkout session(s).");

        return self::SUCCESS;
    }
}
