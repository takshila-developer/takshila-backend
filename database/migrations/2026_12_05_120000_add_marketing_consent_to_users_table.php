<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// "Send me design ideas and offers": null until asked; sent to the hub as consent on every event.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('marketing_consent')->nullable();
            $table->timestamp('marketing_consent_at')->nullable();
            // signup_form, newsletter, checkout or profile
            $table->string('marketing_consent_source', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['marketing_consent', 'marketing_consent_at', 'marketing_consent_source']);
        });
    }
};
