<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('newsletter_subscriptions', 'welcome_email_mailer')) {
            Schema::table('newsletter_subscriptions', function (Blueprint $table) {
                $table->string('welcome_email_mailer')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('newsletter_subscriptions', 'welcome_email_mailer')) {
            Schema::table('newsletter_subscriptions', function (Blueprint $table) {
                $table->dropColumn('welcome_email_mailer');
            });
        }
    }
};
