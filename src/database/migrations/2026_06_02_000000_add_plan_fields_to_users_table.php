<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('plan', ['memory', 'voice', 'legacy'])->default('memory');
            $table->enum('plan_status', ['active', 'suspended', 'cancelled'])->default('active');
            $table->unsignedInteger('monthly_conversation_count')->default(0);
            $table->timestamp('monthly_conversations_reset_at')->nullable();
            $table->unsignedBigInteger('voice_storage_used_bytes')->default(0);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'plan',
                'plan_status',
                'monthly_conversation_count',
                'monthly_conversations_reset_at',
                'voice_storage_used_bytes',
            ]);
        });
    }
};
