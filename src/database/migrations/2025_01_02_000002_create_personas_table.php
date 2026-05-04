<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('personas', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->enum('relationship', [
                'child', 'parent', 'sibling', 'spouse', 'friend', 'grandparent'
            ]);
            $table->date('date_of_birth')->nullable();
            $table->date('date_of_death')->nullable();
            $table->string('profile_photo_path')->nullable();
            $table->string('eleven_voice_id')->nullable();
            $table->string('embedding_model')->default('text-embedding-3-small');
            $table->text('personality_summary')->nullable();
            $table->float('memory_confidence_threshold')->default(0.55);
            $table->boolean('consent_verified')->default(false);
            $table->timestamp('consent_verified_at')->nullable();
            $table->enum('status', ['draft', 'processing', 'ready', 'failed'])->default('draft');
            $table->string('deceased_phone')->nullable();
            $table->string('deceased_display_name')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('personas');
    }
};
