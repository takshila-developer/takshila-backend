<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\User;
use App\Models\OnboardingSelection;
use App\Models\UserTag;
use Illuminate\Support\Facades\DB;

class RefreshOnboardingData extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'onboarding:refresh {username : The username of the user to refresh onboarding data}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Refresh/reset onboarding data for a user by username';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $username = $this->argument('username');

        // Find user by username
        $user = User::where('username', $username)->first();

        if (!$user) {
            $this->error("User with username '{$username}' not found.");
            return Command::FAILURE;
        }

        $this->info("Found user: {$user->name} ({$user->email})");
        $this->info("Current onboarding status: " . ($user->is_onboarded ? 'Onboarded' : 'Not onboarded'));

        // Confirm action
        if (!$this->confirm('Do you want to reset this user\'s onboarding data?', true)) {
            $this->info('Operation cancelled.');
            return Command::SUCCESS;
        }

        DB::beginTransaction();
        try {
            // 1. Delete onboarding selections
            $selectionsCount = OnboardingSelection::where('user_id', $user->id)->count();
            OnboardingSelection::where('user_id', $user->id)->delete();
            $this->info("Deleted {$selectionsCount} onboarding selections.");

            // 2. Delete user tags (created during onboarding)
            // Note: We'll delete all user tags, but you might want to keep some
            // If you want to keep tags created outside onboarding, you'd need a flag
            $tagsCount = UserTag::where('user_id', $user->id)->count();
            UserTag::where('user_id', $user->id)->delete();
            $this->info("Deleted {$tagsCount} user tags.");

            // 3. Reset user onboarding fields
            $user->update([
                'is_onboarded' => false,
                'onboarding_completed_at' => null,
                'last_feed_position' => null,
            ]);
            $this->info("Reset user onboarding status.");

            DB::commit();

            $this->newLine();
            $this->info("✓ Onboarding data refreshed successfully!");
            $this->info("User '{$username}' can now go through onboarding again.");

            return Command::SUCCESS;

        } catch (\Exception $e) {
            DB::rollBack();
            $this->error("Failed to refresh onboarding data: " . $e->getMessage());
            return Command::FAILURE;
        }
    }
}
