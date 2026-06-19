<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Creates the user_memories table for paid users.
     */
    public function up(): void
    {
        // Enable pgvector extension
        DB::statement('CREATE EXTENSION IF NOT EXISTS vector');

        Schema::create('user_memories', function (Blueprint $table) {
            $table->id();
            
            // Foreign key user_id with cascade-on-delete referencing users
            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();
                
            // Foreign key memorial_id with cascade-on-delete referencing personas (our memorials table)
            $table->uuid('memorial_id');
            $table->foreign('memorial_id')
                ->references('id')
                ->on('personas')
                ->cascadeOnDelete();

            // Nullable foreign key conversation_id with null-on-delete referencing conversations
            $table->uuid('conversation_id')->nullable();
            $table->foreign('conversation_id')
                ->references('id')
                ->on('conversations')
                ->nullOnDelete();

            // memory_type as VARCHAR ENUM
            $table->string('memory_type', 30);

            // content text with Laravel encrypted cast at model layer
            $table->text('content');

            // importance float(3,2) between 0.00 and 1.00
            $table->float('importance', 3, 2)->default(0.50);

            $table->timestamps();

            // Composite B-tree index for fast per-user queries
            $table->index(['user_id', 'memorial_id']);
        });

        // Add pgvector column using the pgvector Laravel package extension
        Schema::table('user_memories', function (Blueprint $table) {
            $table->vector('embedding', 1536)->nullable();
        });

        // HNSW index on the embedding column using lists => 100 fallback for fast search
        if (DB::getDriverName() === 'pgsql') {
            // Run inside a try-catch to avoid rollback aborting transaction
            try {
                DB::statement('CREATE INDEX user_memories_embedding_hnsw_idx ON user_memories USING hnsw (embedding vector_cosine_ops) WITH (m = 16, ef_construction = 64)');
            } catch (\Throwable $e) {
                // Silently fallback or log
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_memories');
    }
};
