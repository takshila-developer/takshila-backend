<?php

namespace Database\Seeders;

use App\Models\Credential;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Crypt;

class CredentialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // $this->seedOpenAI();
        // $this->seedGemini();
        $this->seedFlux();
        // $this->seedStripe();
    }

    private function seedOpenAI(): void
    {
        $apiKey = env('OPENAI_API_KEY', '');

        if (empty($apiKey)) {
            $this->command->warn('OPENAI_API_KEY is not set in .env. Skipping OpenAI credential seed.');
            return;
        }

        $modelName = env('OPENAI_IMAGE_MODEL', env('OPENAI_MODEL_NAME', 'dall-e-3'));

        Credential::updateOrCreate(
            ['type' => Credential::TYPE_AI_MODEL, 'service' => Credential::SERVICE_OPENAI, 'name' => 'OpenAI (Images)'],
            [
                'key_hash' => hash('sha256', Credential::SERVICE_OPENAI . ':' . $apiKey),
                'value' => [
                    'api_key' => Crypt::encryptString($apiKey),
                    'model_name' => $modelName,
                ],
                'status' => true,
                'is_default' => true,
            ]
        );

        $this->command->info('OpenAI credential seeded successfully.');
    }

    private function seedGemini(): void
    {
        $apiKey = env('GEMINI_API_KEY', '');

        if (empty($apiKey)) {
            $this->command->warn('GEMINI_API_KEY is not set in .env. Skipping Gemini credential seed.');
            return;
        }

        $modelName = env('GEMINI_IMAGE_MODEL', 'gemini-3.1-flash-image-preview');

        Credential::updateOrCreate(
            ['type' => Credential::TYPE_AI_MODEL, 'service' => Credential::SERVICE_GEMINI, 'name' => 'Gemini (Images)'],
            [
                'key_hash' => hash('sha256', Credential::SERVICE_GEMINI . ':' . $apiKey),
                'value' => [
                    'api_key' => Crypt::encryptString($apiKey),
                    'model_name' => $modelName,
                ],
                'status' => true,
                'is_default' => false,
            ]
        );

        $this->command->info('Gemini credential seeded successfully.');
    }

    private function seedFlux(): void
    {
        $apiKey = trim((string) env('BFL_API_KEY', ''));

        if ($apiKey === '') {
            $this->command->warn('BFL_API_KEY is not set in .env. Skipping FLUX (BFL) credential seed.');
            return;
        }

        $modelName = trim((string) env('BFL_FLUX_MODEL', 'flux-2-pro-preview'));
        $baseUrl = rtrim(trim((string) env('BFL_API_BASE_URL', 'https://api.bfl.ai/v1')), '/');
        $width = (int) env('BFL_FLUX_WIDTH', 1024);
        $height = (int) env('BFL_FLUX_HEIGHT', 1024);

        $value = [
            'api_key' => Crypt::encryptString($apiKey),
            'model_name' => $modelName,
            'base_url' => $baseUrl,
            'width' => $width,
            'height' => $height,
        ];

        Credential::updateOrCreate(
            ['type' => Credential::TYPE_AI_MODEL, 'service' => Credential::SERVICE_FLUX, 'name' => 'Flux (BFL)'],
            [
                'key_hash' => hash('sha256', Credential::SERVICE_FLUX . ':' . $apiKey),
                'value' => $value,
                'status' => true,
                'is_default' => false,
            ]
        );

        $this->command->info('FLUX (BFL) credential seeded successfully.');
    }

    private function seedStripe(): void
    {
        $secret = env('STRIPE_SECRET', '');
        $publishable = env('STRIPE_KEY', env('STRIPE_PUBLISHABLE_KEY', ''));

        if (empty($secret) && empty($publishable)) {
            $this->command->warn('STRIPE_SECRET / STRIPE_KEY is not set in .env. Skipping Stripe seed.');
            return;
        }

        $value = [];
        if (!empty($secret)) {
            $value['secret_key'] = Crypt::encryptString($secret);
        }
        if (!empty($publishable)) {
            $value['publishable_key'] = Crypt::encryptString($publishable);
        }

        Credential::updateOrCreate(
            ['type' => Credential::TYPE_PAYMENT_GATEWAY, 'service' => Credential::SERVICE_STRIPE, 'name' => 'Stripe (Default)'],
            [
                'key_hash' => !empty($secret) ? hash('sha256', Credential::SERVICE_STRIPE . ':' . $secret) : null,
                'value' => $value,
                'status' => true,
                'is_default' => true,
            ]
        );

        $this->command->info('Stripe credentials seeded successfully (single row).');
    }
}
