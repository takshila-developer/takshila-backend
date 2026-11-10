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
            $openaiAcc = null;
            if ($openaiKey !== '') {
                $openaiAcc = Account::updateOrCreate(
                    ['provider_id' => $openai->id, 'name' => 'OpenAI (default)'],
                    [
                        'credentials' => Account::encryptCredentialsPayload(['api_key' => $openaiKey]),
                        'is_default' => true,
                        'status' => true,
                    ]
                );
            }

            AiModel::updateOrCreate(
                ['provider_id' => $openai->id, 'name' => 'gpt-image-2', 'type' => AiModel::TYPE_IMAGE],
                [
                    'account_id' => $openaiAcc?->id,
                    'config' => [
                        'model_name' => 'gpt-image-2',
                        'size' => '1024x1024',
                        'n' => 1,
                        'max_retries' => 3,
                        'timeout_seconds' => 90,
                    ],
                    'is_default' => true,
                    'status' => true,
                ]
            );

            AiModel::updateOrCreate(
                ['provider_id' => $openai->id, 'name' => 'gpt-4o-mini', 'type' => AiModel::TYPE_TEXT],
                [
                    'account_id' => $openaiAcc?->id,
                    'config' => [
                        'model_name' => 'gpt-4o-mini',
                        'temperature' => 0.7,
                        'max_tokens' => 600,
                        'timeout_seconds' => 60,
                    ],
                    'is_default' => true,
                    'status' => true,
                ]
            );

            $geminiKey = trim((string) env('GEMINI_API_KEY', ''));
            $geminiAcc = null;
            if ($geminiKey !== '') {
                $geminiAcc = Account::updateOrCreate(
                    ['provider_id' => $gemini->id, 'name' => 'Gemini (default)'],
                    [
                        'credentials' => Account::encryptCredentialsPayload(['api_key' => $geminiKey]),
                        'is_default' => true,
                        'status' => true,
                    ]
                );
            }

            AiModel::updateOrCreate(
                ['provider_id' => $gemini->id, 'name' => 'gemini-image', 'type' => AiModel::TYPE_IMAGE],
                [
                    'account_id' => $geminiAcc?->id,
                    'config' => [
                        'model_name' => 'gemini-3.1-flash-image-preview',
                        'generationConfig' => [
                            'responseModalities' => ['TEXT', 'IMAGE'],
                            'imageConfig' => [
                                'aspectRatio' => '1:1',
                                'imageSize' => '1K',
                            ],
                        ],
                        'max_retries' => 3,
                        'timeout_seconds' => 120,
                    ],
                    'is_default' => false,
                    'status' => true,
                ]
            );

            $bflKey = trim((string) env('BFL_API_KEY', ''));
            $fluxAcc = null;
            if ($bflKey !== '') {
                $fluxAcc = Account::updateOrCreate(
                    ['provider_id' => $flux->id, 'name' => 'BFL (default)'],
                    [
                        'credentials' => Account::encryptCredentialsPayload(['api_key' => $bflKey]),
                        'is_default' => true,
                        'status' => true,
                    ]
                );
            }

            AiModel::updateOrCreate(
                ['provider_id' => $flux->id, 'name' => 'flux-2-pro-preview', 'type' => AiModel::TYPE_IMAGE],
                [
                    'account_id' => $fluxAcc?->id,
                    'config' => [
                        'model_name' => 'flux-2-pro-preview',
                        'base_url' => 'https://api.bfl.ai/v1',
                        'width' => 1024,
                        'height' => 1024,
                        'max_poll_seconds' => 300,
                        'poll_interval_seconds' => 0.5,
                        'submit_timeout_seconds' => 120,
                        'poll_timeout_seconds' => 60,
                    ],
                    'is_default' => false,
                    'status' => true,
                ]
            );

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
