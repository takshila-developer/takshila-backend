<?php

use App\Models\User;
use App\Services\AffiliateSignupService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

return new class extends Migration
{
    public function up(): void
    {
        $service = app(AffiliateSignupService::class);

        User::query()
            ->orderBy('id')
            ->chunkById(100, function ($users) use ($service) {
                foreach ($users as $user) {
                    try {
                        $service->ensureForUser($user);
                    } catch (\Throwable $e) {
                        Log::warning('Affiliate backfill failed for user '.$user->id.': '.$e->getMessage());
                    }
                }
            });
    }

    public function down(): void
    {
        // Non-destructive: do not strip affiliate accounts on rollback.
    }
};
