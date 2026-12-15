<?php

use App\Models\CookieConsent;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('email:send-verification-reminders')->dailyAt('09:00');
Schedule::command('sanctum:prune-expired', ['--hours' => 24])->dailyAt('03:30');
Schedule::command('model:prune', ['--model' => [CookieConsent::class]])->dailyAt('03:00');
Schedule::command('studio:check-ai-balances')->hourly()->withoutOverlapping();
Schedule::command('hub:update-geoip')->monthlyOn(5, '04:15');
