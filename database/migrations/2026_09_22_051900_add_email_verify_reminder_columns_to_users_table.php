<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('email_verify_reminder_1_sent_at')->nullable()->after('email_verified_at');
            $table->timestamp('email_verify_reminder_3_sent_at')->nullable()->after('email_verify_reminder_1_sent_at');
            $table->timestamp('email_verify_reminder_7_sent_at')->nullable()->after('email_verify_reminder_3_sent_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'email_verify_reminder_1_sent_at',
                'email_verify_reminder_3_sent_at',
                'email_verify_reminder_7_sent_at',
            ]);
        });
    }
};
