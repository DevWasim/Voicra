<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('memory_chunks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('persona_id');
            $table->enum('source_type', [
                'whatsapp', 'messenger', 'sms', 'letter', 'audio_transcript', 'manual'
            ]);
            $table->text('raw_text');
            $table->jsonb('metadata')->nullable(); // {timestamp, sender, platform, context_tags}
            $table->integer('token_count')->default(0);
            $table->timestamps();

            $table->foreign('persona_id')->references('id')->on('personas')->cascadeOnDelete();
            $table->index(['persona_id', 'source_type']);
        });

        // Add pgvector column (not supported by Blueprint) — Postgres only.
        // SQLite (local dev) falls back to a JSON-encoded text column.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE memory_chunks ADD COLUMN embedding vector(1536)');
        } else {
            Schema::table('memory_chunks', function (Blueprint $table) {
                $table->text('embedding')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('memory_chunks');
    }
};
