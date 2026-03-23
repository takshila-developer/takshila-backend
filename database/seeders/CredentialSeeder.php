<?php

namespace Database\Seeders;

use App\Models\Credential;
use Illuminate\Database\Seeder;

class CredentialSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->seedOpenAI();
        $this->seedStripe();
    }

    private function seedOpenAI(): void
    {
        $apiKey = env('OPENAI_API_KEY', '');

        if (empty($apiKey)) {
            $this->command->warn('OPENAI_API_KEY is not set in .env. Skipping OpenAI credential seed.');
            return;
        }

        Credential::updateOrCreate(
            ['service' => Credential::SERVICE_OPENAI],
            [
                'key_hash' => hash('sha256', Credential::SERVICE_OPENAI . ':' . $apiKey),
                'name' => 'OpenAI API Key',
                'value' => $apiKey,
                'status' => true,
            ]
        );

        $this->command->info('OpenAI credential seeded successfully.');
    }

    private function seedStripe(): void
    {
        $secret = env('STRIPE_SECRET', '');
        $publishable = env('STRIPE_KEY', env('STRIPE_PUBLISHABLE_KEY', ''));

        if (!empty($secret)) {
            Credential::updateOrCreate(
                ['service' => Credential::SERVICE_STRIPE_SECRET],
                [
                    'key_hash' => hash('sha256', Credential::SERVICE_STRIPE_SECRET . ':' . $secret),
                    'name' => 'Stripe Secret Key',
                    'value' => $secret,
                    'status' => true,
                ]
            );
            $this->command->info('Stripe secret key seeded successfully.');
        } else {
            $this->command->warn('STRIPE_SECRET is not set in .env. Skipping Stripe secret seed.');
        }

        if (!empty($publishable)) {
            Credential::updateOrCreate(
                ['service' => Credential::SERVICE_STRIPE_PUBLISHABLE],
                [
                    'key_hash' => hash('sha256', Credential::SERVICE_STRIPE_PUBLISHABLE . ':' . $publishable),
                    'name' => 'Stripe Publishable Key',
                    'value' => $publishable,
                    'status' => true,
                ]
            );
            $this->command->info('Stripe publishable key seeded successfully.');
        } else {
            $this->command->warn('STRIPE_KEY/STRIPE_PUBLISHABLE_KEY is not set in .env. Skipping Stripe publishable seed.');
        }
    }
}
