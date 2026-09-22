<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Notifications\Api\EmailVerificationReminderNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class SendEmailVerificationReminders extends Command
{
    /**
     * 0 9 * * * cd /var/www/development.takshila.cloud && /usr/bin/php artisan email:send-verification-reminders >> /var/www/development.takshila.cloud/storage/logs/cron.log 2>&1
     */
    protected $signature = 'email:send-verification-reminders {--dry-run : List due reminders without sending}';

    protected $description = 'Email unverified users a verify-email reminder after 1, 3, and 7 days';

    private const REMINDER_DAYS = [1, 3, 7];

    public function handle(): int
    {
        $dryRun = (bool) $this->option('dry-run');
        $sent = 0;
        $failed = 0;

        User::query()
            ->whereNull('email_verified_at')
            ->whereNotNull('email')
            ->where('email', '!=', '')
            ->where(function ($query) {
                $query->whereNull('active')->orWhere('active', true);
            })
            ->where(function ($query) {
                foreach (self::REMINDER_DAYS as $day) {
                    $query->orWhere(function ($inner) use ($day) {
                        $inner->whereNull($this->sentAtColumn($day))
                            ->where('created_at', '<=', now()->subDays($day));
                    });
                }
            })
            ->orderBy('id')
            ->chunkById(100, function ($users) use ($dryRun, &$sent, &$failed) {
                foreach ($users as $user) {
                    $day = $this->nextDueReminderDay($user);
                    if ($day === null) {
                        continue;
                    }

                    if ($dryRun) {
                        $this->line("Would send day-{$day} reminder to user {$user->id} ({$user->email})");
                        $sent++;
                        continue;
                    }

                    try {
                        $user->notify(new EmailVerificationReminderNotification($day));
                        $user->forceFill([
                            $this->sentAtColumn($day) => now(),
                        ])->save();
                        $sent++;
                    } catch (\Throwable $e) {
                        $failed++;
                        Log::error('Email verification reminder failed', [
                            'user_id' => $user->id,
                            'day' => $day,
                            'error' => $e->getMessage(),
                        ]);
                        $this->error("Failed user {$user->id}: {$e->getMessage()}");
                    }
                }
            });

        $verb = $dryRun ? 'Would send' : 'Sent';
        $this->info("{$verb} {$sent} verification reminder(s). Failed: {$failed}.");

        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }

    private function nextDueReminderDay(User $user): ?int
    {
        foreach (self::REMINDER_DAYS as $day) {
            $alreadySent = $user->{$this->sentAtColumn($day)} !== null;
            $isDue = $user->created_at && $user->created_at->lte(now()->subDays($day));

            if (! $alreadySent && $isDue) {
                return $day;
            }
        }

        return null;
    }

    private function sentAtColumn(int $day): string
    {
        return "email_verify_reminder_{$day}_sent_at";
    }
}
