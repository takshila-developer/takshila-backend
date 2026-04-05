<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\AiModel;
use App\Models\Merchant;
use App\Models\Provider;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class IntegrationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $openai = Provider::updateOrCreate(
                ['code' => Provider::CODE_OPENAI],
                ['name' => 'OpenAI', 'type' => Provider::TYPE_AI]
            );
            $gemini = Provider::updateOrCreate(
                ['code' => Provider::CODE_GEMINI],
                ['name' => 'Google Gemini', 'type' => Provider::TYPE_AI]
            );
            $flux = Provider::updateOrCreate(
                ['code' => Provider::CODE_FLUX],
                ['name' => 'Black Forest Labs (FLUX)', 'type' => Provider::TYPE_AI]
            );
            $stripe = Provider::updateOrCreate(
                ['code' => Provider::CODE_STRIPE],
                ['name' => 'Stripe', 'type' => Provider::TYPE_PAYMENT]
            );

            $openaiKey = trim((string) env('OPENAI_API_KEY', ''));
            if ($openaiKey !== '') {
                $acc = Account::updateOrCreate(
                    ['provider_id' => $openai->id, 'name' => 'OpenAI (default)'],
                    [
                        'credentials' => Account::encryptCredentialsPayload(['api_key' => $openaiKey]),
                        'is_default' => true,
                        'status' => true,
                    ]
                );

                AiModel::updateOrCreate(
                    ['provider_id' => $openai->id, 'name' => 'dall-e-3', 'type' => AiModel::TYPE_IMAGE],
                    [
                        'account_id' => $acc->id,
                        'config' => [
                            'model_name' => env('OPENAI_IMAGE_MODEL', env('OPENAI_MODEL_NAME', 'dall-e-3')),
                        ],
                        'is_default' => true,
                        'status' => true,
                    ]
                );
            }

            $geminiKey = trim((string) env('GEMINI_API_KEY', ''));
            if ($geminiKey !== '') {
                $acc = Account::updateOrCreate(
                    ['provider_id' => $gemini->id, 'name' => 'Gemini (default)'],
                    [
                        'credentials' => Account::encryptCredentialsPayload(['api_key' => $geminiKey]),
                        'is_default' => false,
                        'status' => true,
                    ]
                );

                AiModel::updateOrCreate(
                    ['provider_id' => $gemini->id, 'name' => 'gemini-image', 'type' => AiModel::TYPE_IMAGE],
                    [
                        'account_id' => $acc->id,
                        'config' => [
                            'model_name' => env('GEMINI_IMAGE_MODEL', 'gemini-3.1-flash-image-preview'),
                        ],
                        'is_default' => false,
                        'status' => true,
                    ]
                );
            }

            $bflKey = trim((string) env('BFL_API_KEY', ''));
            if ($bflKey !== '') {
                $acc = Account::updateOrCreate(
                    ['provider_id' => $flux->id, 'name' => 'BFL (default)'],
                    [
                        'credentials' => Account::encryptCredentialsPayload(['api_key' => $bflKey]),
                        'is_default' => false,
                        'status' => true,
                    ]
                );

                AiModel::updateOrCreate(
                    ['provider_id' => $flux->id, 'name' => 'flux-2-pro-preview', 'type' => AiModel::TYPE_IMAGE],
                    [
                        'account_id' => $acc->id,
                        'config' => [
                            'model_name' => env('BFL_FLUX_MODEL', 'flux-2-pro-preview'),
                            'base_url' => rtrim((string) env('BFL_API_BASE_URL', 'https://api.bfl.ai/v1'), '/'),
                            'width' => (int) env('BFL_FLUX_WIDTH', 1024),
                            'height' => (int) env('BFL_FLUX_HEIGHT', 1024),
                        ],
                        'is_default' => false,
                        'status' => true,
                    ]
                );
            }

            $stripeSecret = trim((string) env('STRIPE_SECRET', ''));
            $stripePk = trim((string) env('STRIPE_KEY', env('STRIPE_PUBLISHABLE_KEY', '')));
            if ($stripeSecret !== '' || $stripePk !== '') {
                $payload = [];
                if ($stripeSecret !== '') {
                    $payload['secret_key'] = $stripeSecret;
                }
                if ($stripePk !== '') {
                    $payload['publishable_key'] = $stripePk;
                }

                $stripeAcc = Account::updateOrCreate(
                    ['provider_id' => $stripe->id, 'name' => 'Stripe (default)'],
                    [
                        'credentials' => Account::encryptCredentialsPayload($payload),
                        'is_default' => true,
                        'status' => true,
                    ]
                );

                Merchant::updateOrCreate(
                    ['provider_id' => $stripe->id, 'account_id' => $stripeAcc->id, 'name' => 'Stripe checkout'],
                    [
                        'config' => ['currency' => env('STRIPE_CURRENCY', 'usd')],
                        'status' => true,
                    ]
                );
            }
        });
    }
}
