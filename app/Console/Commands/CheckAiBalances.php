<?php

namespace App\Console\Commands;

use App\Http\Controllers\Api\HealthController;
use App\Models\Account;
use App\Models\Provider;
use App\Services\Ai\ProviderGate;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/**
 * Checks the AI accounts that have a free balance API (BFL / Flux: GET /v1/credits). An account
 * with no credit is skipped by the studio until the next check finds credit again, and the
 * health check (and through it the hub) raises an alert. OpenAI and Gemini have no balance API:
 * their "no credit" answers are caught on the first failed call instead (ProviderGate).
 */
class CheckAiBalances extends Command
{
    protected $signature = 'studio:check-ai-balances';

    protected $description = 'Check AI account balances (BFL credits) and rest accounts with none';

    public function handle(): int
    {
        $balances = [];
        $accounts = Account::query()
            ->where('status', true)
            ->whereHas('provider', fn ($q) => $q->whereIn('code', [Provider::CODE_FLUX, 'bfl']))
            ->get();

        foreach ($accounts as $account) {
            $key = trim((string) $account->getDecryptedCredential('api_key'));
            if ($key === '') {
                continue;
            }
            $scope = 'account:'.$account->id;
            try {
                $response = Http::timeout(10)->acceptJson()->withHeaders(['x-key' => $key])->get('https://api.bfl.ai/v1/credits');
            } catch (\Throwable $e) {
                $this->warn("Account {$account->id}: BFL unreachable ({$e->getMessage()})");

                continue;
            }
            $credits = $response->successful() ? $response->json('credits') : null;
            if (! is_numeric($credits)) {
                $this->warn("Account {$account->id}: no balance in the answer (HTTP {$response->status()})");

                continue;
            }
            $balances[] = ['provider' => 'flux', 'account_id' => $account->id, 'credits' => (float) $credits, 'checked_at' => now()->toIso8601String()];
            if ((float) $credits <= 0) {
                // Until the next hourly check: topping up takes effect within the hour.
                ProviderGate::markExhausted($scope, 'flux / account '.$account->id, 'BFL credits are 0', 3900);
            } else {
                ProviderGate::clearExhausted($scope);
            }
            $this->info("Account {$account->id}: {$credits} BFL credits");
        }

        Cache::put(HealthController::BALANCES_CACHE, $balances, now()->addHours(26));

        return self::SUCCESS;
    }
}
