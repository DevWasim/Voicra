<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('audio_samples', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('persona_id');
            $table->string('original_filename');
            $table->string('storage_path');
            $table->float('duration_seconds')->nullable();
            $table->text('transcription_text')->nullable();
            $table->float('whisper_confidence')->nullable();
            $table->enum('quality_score', ['clean', 'noisy', 'too_short'])->nullable();
            $table->enum('status', ['pending', 'transcribed', 'cloned', 'failed'])->default('pending');
            $table->text('error_message')->nullable();
            $table->timestamps();

            $table->foreign('persona_id')->references('id')->on('personas')->cascadeOnDelete();
            $table->index(['persona_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audio_samples');
    }
};
