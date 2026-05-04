-- ─── Voicra · Postgres bootstrap ──────────────────────────
-- Runs ONCE on a fresh data volume (docker-entrypoint-initdb.d).

-- Vector similarity (1536-dim OpenAI embeddings, ivfflat / hnsw)
CREATE EXTENSION IF NOT EXISTS vector;

-- UUID generation
CREATE EXTENSION IF NOT EXISTS "uuid-ossp";
CREATE EXTENSION IF NOT EXISTS pgcrypto;

-- Trigram + unaccent for fuzzy search over memory_chunks.raw_text
CREATE EXTENSION IF NOT EXISTS pg_trgm;
CREATE EXTENSION IF NOT EXISTS unaccent;

-- Query-plan inspection (RAG query tuning)
CREATE EXTENSION IF NOT EXISTS pg_stat_statements;

DO $$
BEGIN
    RAISE NOTICE 'Voicra DB ready: vector, pgcrypto, pg_trgm, unaccent, pg_stat_statements';
END $$;
