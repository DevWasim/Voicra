<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Add voice communication fields to conversation_messages and create call_sessions table.
 * Supports both Voice Note Mode (Phase 1) and Live Call Mode (Phase 2).
 */
return new class extends Migration
{
    public function up(): void
    {
        // Add voice note fields to conversation_messages
        Schema::table('conversation_messages', function (Blueprint $table): void {
            $table->string('audio_url')->nullable()->after('audio_path');
            $table->float('audio_duration_seconds')->nullable()->after('audio_url');
            $table->string('message_type')->default('text')->after('role')->index();
            // message_type: 'text', 'voice_note', 'live_call'
        });

        // Create call_sessions table for Live Call Mode tracking
        Schema::create('call_sessions', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->uuid('persona_id');
            $table->uuid('conversation_id')->nullable();
            $table->timestamp('started_at');
            $table->timestamp('ended_at')->nullable();
            $table->unsignedInteger('total_turns')->default(0);
            $table->float('total_audio_seconds_user')->default(0);
            $table->float('total_audio_seconds_ai')->default(0);
            $table->unsignedBigInteger('ai_tokens_used')->default(0);
            $table->unsignedBigInteger('elevenlabs_characters_used')->default(0);
            $table->decimal('confidence_average', 5, 4)->nullable();
            $table->timestamps();

            $table->foreign('persona_id')->references('id')->on('personas')->cascadeOnDelete();
            $table->foreign('conversation_id')->references('id')->on('conversations')->nullOnDelete();
            $table->index(['user_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('call_sessions');

        Schema::table('conversation_messages', function (Blueprint $table): void {
            $table->dropColumn(['audio_url', 'audio_duration_seconds', 'message_type']);
        });
    }
};
