<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('subscription_tier', ['free', 'remembrance', 'eternal'])->default('free')->after('password');
            $table->integer('conversations_this_month')->default(0)->after('subscription_tier');
            $table->integer('session_minutes_today')->default(0)->after('conversations_this_month');
            $table->timestamp('last_session_reset_at')->nullable()->after('session_minutes_today');
            $table->timestamp('subscription_expires_at')->nullable()->after('last_session_reset_at');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'subscription_tier',
                'conversations_this_month',
                'session_minutes_today',
                'last_session_reset_at',
                'subscription_expires_at',
            ]);
        });
    }
};
