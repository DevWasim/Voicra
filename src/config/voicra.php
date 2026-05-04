<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Voicra Configuration
    |--------------------------------------------------------------------------
    | Centralized configuration for the Voicra grief-tech memorial platform.
    */

    // ─── ElevenLabs (Voice Cloning & TTS) ──────────────
    'elevenlabs' => [
        'api_key' => env('ELEVENLABS_API_KEY'),
        'model' => env('ELEVENLABS_MODEL', 'eleven_flash_v2_5'),
        'stability' => env('ELEVENLABS_STABILITY', 0.65),
        'similarity_boost' => env('ELEVENLABS_SIMILARITY_BOOST', 0.85),
        'style' => env('ELEVENLABS_STYLE', 0.3),
    ],

    // ─── Anthropic Claude (AI Brain) ───────────────────
    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-4-20250514'),
        'max_tokens' => env('ANTHROPIC_MAX_TOKENS', 400),
        'temperature' => env('ANTHROPIC_TEMPERATURE', 0.75),
    ],

    // ─── OpenAI (Embeddings Only) ──────────────────────
    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'embedding_model' => env('OPENAI_EMBEDDING_MODEL', 'text-embedding-3-small'),
        'embedding_dimensions' => env('OPENAI_EMBEDDING_DIMENSIONS', 1536),
    ],

    // ─── Whisper Service ───────────────────────────────
    'whisper' => [
        'url' => env('WHISPER_SERVICE_URL', 'http://whisper:9000'),
        'model' => env('WHISPER_MODEL', 'base.en'),
        'min_confidence' => env('WHISPER_MIN_CONFIDENCE', 0.72),
        'min_duration' => env('WHISPER_MIN_DURATION_SECONDS', 45),
    ],

    // ─── RAG Settings ──────────────────────────────────
    'rag' => [
        'top_k' => env('VOICRA_RAG_TOP_K', 8),
    ],

    // ─── Chunking ──────────────────────────────────────
    'chunking' => [
        'size' => env('VOICRA_CHUNK_SIZE_TOKENS', 500),
        'overlap' => env('VOICRA_CHUNK_OVERLAP_TOKENS', 50),
    ],

    // ─── Confidence Thresholds ─────────────────────────
    'confidence' => [
        'warning_threshold' => env('VOICRA_CONFIDENCE_WARNING_THRESHOLD', 0.55),
        'critical_threshold' => env('VOICRA_CONFIDENCE_CRITICAL_THRESHOLD', 0.40),
    ],

    // ─── Session Guards ────────────────────────────────
    'session' => [
        'max_minutes' => env('VOICRA_SESSION_MAX_MINUTES', 90),
        'grief_nudge_interval' => env('VOICRA_GRIEF_NUDGE_INTERVAL', 10),
    ],

    // ─── Subscription Limits ───────────────────────────
    'free_conversation_limit' => env('VOICRA_FREE_CONVERSATION_LIMIT', 30),
    'free_audio_sample_limit' => env('VOICRA_FREE_AUDIO_SAMPLE_LIMIT', 1),
    'max_audio_upload_mb' => env('VOICRA_MAX_AUDIO_UPLOAD_MB', 500),

    // ─── Audit ─────────────────────────────────────────
    'audit_retention_days' => env('VOICRA_AUDIT_RETENTION_DAYS', 90),

    // ─── Branding ──────────────────────────────────────
    'colors' => [
        'charcoal' => '#1a1a2e',
        'ivory' => '#f5f0e8',
        'rose_gold' => '#c9956c',
        'sage' => '#8fada8',
    ],

    // ─── Pricing ───────────────────────────────────────
    'pricing' => [
        'free' => [
            'name' => 'Free',
            'price' => 0,
            'personas' => 1,
            'conversations_per_month' => 30,
            'voice_responses' => false,
            'audio_samples' => 1,
            'watermark' => true,
        ],
        'remembrance' => [
            'name' => 'Remembrance',
            'price' => 9.99,
            'personas' => 3,
            'conversations_per_month' => null, // unlimited
            'voice_responses' => true,
            'audio_samples' => 10,
            'watermark' => false,
        ],
        'eternal' => [
            'name' => 'Eternal',
            'price' => 24.99,
            'personas' => null, // unlimited
            'conversations_per_month' => null,
            'voice_responses' => true,
            'audio_samples' => null, // unlimited
            'watermark' => false,
            'pdf_memory_book' => true,
            'family_sharing' => true,
            'priority_synthesis' => true,
        ],
    ],
];
