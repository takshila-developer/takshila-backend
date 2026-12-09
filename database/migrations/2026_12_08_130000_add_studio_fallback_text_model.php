<?php

use App\Models\AiModel;
use App\Models\Provider;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * A second studio text model on another provider, so the chat keeps reading messages when the
 * OpenAI account is down or out of credit (StudioTextModel tries one model per provider, the
 * default first). Not the default. Checked with `php artisan studio:check-text-model <id>`.
 */
return new class extends Migration
{
    private const MODEL = 'gemini-3.5-flash-lite';

    public function up(): void
    {
        $providerId = DB::table('providers')->where('code', Provider::CODE_GEMINI)->value('id');
        if ($providerId === null) {
            return;
        }
        $accountId = DB::table('accounts')
            ->where('provider_id', $providerId)
            ->where('status', true)
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->value('id');
        if ($accountId === null) {
            return;
        }

        $exists = DB::table('ai_models')
            ->where('provider_id', $providerId)
            ->where('type', AiModel::TYPE_TEXT)
            ->where('name', self::MODEL)
            ->exists();
        if ($exists) {
            return;
        }

        DB::table('ai_models')->insert([
            'provider_id' => $providerId,
            'account_id' => $accountId,
            'name' => self::MODEL,
            'type' => AiModel::TYPE_TEXT,
            'config' => json_encode(['model_name' => self::MODEL, 'timeout_seconds' => 8]),
            'is_default' => false,
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        DB::table('ai_models')->where('type', AiModel::TYPE_TEXT)->where('name', self::MODEL)->delete();
    }
};
