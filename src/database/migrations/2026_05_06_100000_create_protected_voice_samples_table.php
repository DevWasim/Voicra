<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('protected_voice_samples', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('celebrity_name');
            $table->string('category')->comment('politician, celebrity, public_figure, etc.');
            $table->string('storage_path')->comment('S3/Minio path to voice sample');
            $table->string("audio_hash", 64)->nullable()->comment('SHA-256 hash of audio for quick comparison');
            $table->json('voice_embedding')->nullable()->comment('Pre-computed voice embedding vector');
            $table->float('similarity_threshold')->default(0.85)->comment('Maximum similarity allowed before blocking');
            $table->string('source')->nullable()->comment('Source of the sample (dataset, manual upload, etc.)');
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('verified_at')->nullable()->comment('When this sample was verified by admin');
            $table->foreignId('uploaded_by')->nullable()->constrained('admin_users');
            $table->timestamps();

            $table->index('category');
            $table->index('is_active');
            $table->index('audio_hash');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('protected_voice_samples');
    }
};