<?php

use App\Models\AiModel;
use App\Models\Provider;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

// Design Studio chat model: gpt-4.1-mini works with the studio's request (GPT-5 models reject its max_tokens).
return new class extends Migration
{
    private const MODEL = 'gpt-4.1-mini';

    public function up(): void
    {
        $providerId = DB::table('providers')->where('code', Provider::CODE_OPENAI)->value('id');
        if ($providerId === null) {
            // Fresh database: IntegrationSeeder adds the providers and a text model.
            return;
        }

        // Same choice as AiModel::resolveAccount(): the provider's default active account, else its first active one.
        $accountId = DB::table('accounts')
            ->where('provider_id', $providerId)
            ->where('status', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->value('id');

        DB::transaction(function () use ($providerId, $accountId): void {
            $now = now();
            $id = DB::table('ai_models')
                ->where('provider_id', $providerId)
                ->where('type', AiModel::TYPE_TEXT)
                ->where('name', self::MODEL)
                ->value('id');

            if ($id === null) {
                $id = DB::table('ai_models')->insertGetId([
                    'provider_id' => $providerId,
                    'account_id' => $accountId,
                    'name' => self::MODEL,
                    'type' => AiModel::TYPE_TEXT,
                    'config' => json_encode(['model_name' => self::MODEL, 'timeout_seconds' => 15]),
                    'is_default' => true,
                    'status' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            } else {
                DB::table('ai_models')->where('id', $id)->update(['is_default' => true, 'status' => true, 'updated_at' => $now]);
            }

            // The studio takes the first default text model, so this must be the only one.
            DB::table('ai_models')
                ->where('type', AiModel::TYPE_TEXT)
                ->where('id', '!=', $id)
                ->where('is_default', true)
                ->update(['is_default' => false, 'updated_at' => $now]);
        });
    }

    public function down(): void
    {
        DB::table('ai_models')->where('type', AiModel::TYPE_TEXT)->where('name', self::MODEL)->delete();

        $hasDefault = DB::table('ai_models')->where('type', AiModel::TYPE_TEXT)->where('is_default', true)->exists();
        $fallbackId = DB::table('ai_models')->where('type', AiModel::TYPE_TEXT)->where('status', true)->orderBy('id')->value('id');
        if (! $hasDefault && $fallbackId !== null) {
            DB::table('ai_models')->where('id', $fallbackId)->update(['is_default' => true, 'updated_at' => now()]);
        }
    }
};
