<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Create HNSW index on memory_chunks.embedding for fast cosine similarity search.
     * HNSW (Hierarchical Navigable Small World) provides approximate nearest neighbor
     * search with excellent recall and performance characteristics.
     */
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(
            'CREATE INDEX IF NOT EXISTS memory_chunks_embedding_hnsw_idx
             ON memory_chunks
             USING hnsw (embedding vector_cosine_ops)
             WITH (m = 16, ef_construction = 64)'
        );
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('DROP INDEX IF EXISTS memory_chunks_embedding_hnsw_idx');
    }
};
