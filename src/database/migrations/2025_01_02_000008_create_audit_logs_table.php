<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->uuid('persona_id')->nullable();
            $table->uuid('conversation_id')->nullable();
            $table->string('action'); // e.g., 'message_sent', 'persona_created', 'voice_cloned', 'data_deleted'
            $table->jsonb('metadata')->nullable();
            $table->string('ip_address')->nullable();
            $table->timestamp('created_at');

            $table->foreign('persona_id')->references('id')->on('personas')->nullOnDelete();
            $table->foreign('conversation_id')->references('id')->on('conversations')->nullOnDelete();
            $table->index(['user_id', 'created_at']);
            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
    }
};
