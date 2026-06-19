<?php

return [
    'elevenlabs' => [
        'api_key' => env('ELEVENLABS_API_KEY'),
        'model' => env('ELEVENLABS_MODEL', 'eleven_flash_v2_5'),
        'stability' => env('ELEVENLABS_STABILITY', 0.65),
        'similarity_boost' => env('ELEVENLABS_SIMILARITY_BOOST', 0.85),
        'style' => env('ELEVENLABS_STYLE', 0.3),
    ],
    'anthropic' => [
        'api_key' => env('ANTHROPIC_API_KEY'),
        'model' => env('ANTHROPIC_MODEL', 'claude-sonnet-4-20250514'),
        'max_tokens' => env('ANTHROPIC_MAX_TOKENS', 400),
        'temperature' => env('ANTHROPIC_TEMPERATURE', 0.75),
    ],
    'openai' => [
        'api_key' => env('OPENAI_API_KEY'),
        'embedding_model' => env('OPENAI_EMBEDDING_MODEL', 'text-embedding-3-small'),
    ],
    'whisper' => [
        'url' => env('WHISPER_SERVICE_URL', 'http://whisper:9000'),
        'model' => env('WHISPER_MODEL', 'base.en'),
        'min_confidence' => env('WHISPER_MIN_CONFIDENCE', 0.72),
        // Single source of truth for the minimum acceptable sample duration.
        // Previously this key was missing, so TranscribeAudioJob (default 10)
        // and AudioSample::passesQualityCheck() (default 45) disagreed and a
        // valid short clip could be rejected, leaving the build screen stuck.
        // ElevenLabs Instant Voice Cloning works from very short samples, so the
        // floor only needs to be a few seconds.
        'min_duration' => env('WHISPER_MIN_DURATION_SECONDS', 8),
    ],
    'transcription' => [
        // Active transcription backend: 'elevenlabs' (Scribe), 'deepgram'
        // (cloud) or 'whisper' (self-hosted). Defaults to ElevenLabs so
        // transcription and voice cloning share a single API.
        'driver' => env('TRANSCRIPTION_DRIVER', 'elevenlabs'),
    ],
    'elevenlabs_stt' => [
        'url' => env('ELEVENLABS_STT_URL', 'https://api.elevenlabs.io/v1/speech-to-text'),
        'model' => env('ELEVENLABS_STT_MODEL', 'scribe_v1'),
        'language' => env('ELEVENLABS_STT_LANGUAGE', 'en'),
    ],
    'deepgram' => [
        'api_key' => env('DEEPGRAM_API_KEY'),
        'model' => env('DEEPGRAM_MODEL', 'nova-2'),
        'url' => env('DEEPGRAM_API_URL', 'https://api.deepgram.com/v1/listen'),
        'language' => env('DEEPGRAM_LANGUAGE', 'en'),
    ],
    'rag' => [
        'top_k' => env('VOICRA_RAG_TOP_K', 8),
    ],
    'chunking' => [
        'size' => env('VOICRA_CHUNK_SIZE_TOKENS', 500),
        'overlap' => env('VOICRA_CHUNK_OVERLAP_TOKENS', 50),
    ],
    'confidence' => [
        'warning_threshold' => env('VOICRA_CONFIDENCE_WARNING_THRESHOLD', 0.55),
        'critical_threshold' => env('VOICRA_CONFIDENCE_CRITICAL_THRESHOLD', 0.40),
    ],
    'session' => [
        'max_minutes' => env('VOICRA_SESSION_MAX_MINUTES', 90),
        'grief_nudge_interval' => env('VOICRA_GRIEF_NUDGE_INTERVAL', 10),
    ],
    'free_conversation_limit' => env('VOICRA_FREE_CONVERSATION_LIMIT', 30),
    'free_audio_sample_limit' => env('VOICRA_FREE_AUDIO_SAMPLE_LIMIT', 1),
    'max_audio_upload_mb' => env('VOICRA_MAX_AUDIO_UPLOAD_MB', 500),
    'audit_retention_days' => env('VOICRA_AUDIT_RETENTION_DAYS', 90),
    'colors' => [
        'charcoal' => '#1a1a2e',
        'ivory' => '#f5f0e8',
        'rose_gold' => '#c9956c',
        'sage' => '#8fada8',
    ],
    'pricing' => [
        'free' => [
            'name' => 'Free',
            'price' => 0,
            'personas' => 1,
            'conversations_per_month' => 30,
            'voice_responses' => false,
            'audio_samples' => 1,
        ],
        'remembrance' => [
            'name' => 'Remembrance',
            'price' => 9.99,
            'personas' => 3,
            'conversations_per_month' => null,
            'voice_responses' => true,
            'audio_samples' => 10,
        ],
        'eternal' => [
            'name' => 'Eternal',
            'price' => 24.99,
            'personas' => null,
            'audio_samples' => null,
            'family_sharing' => true,
        ],
    ],
    'protection' => [
        'enabled' => env('VOICRA_PROTECTION_ENABLED', true),
        'default_threshold' => env('VOICRA_PROTECTION_THRESHOLD', 0.85),
    ],
    'embedding' => [
        'api_key' => env('ELEVENLABS_API_KEY'),
        'api_url' => env('ELEVENLABS_EMBEDDING_URL', 'https://api.elevenlabs.io/v1/voices/embeddings'),
    ],
    'voice_clone' => [
        'max_audio_files' => env('VOICRA_VOICE_CLONE_MAX_FILES', 10),
        'max_file_size_mb' => env('VOICRA_VOICE_CLONE_MAX_FILE_SIZE_MB', 50),
        'min_total_duration_seconds' => env('VOICRA_VOICE_CLONE_MIN_DURATION', 30),
        'min_whisper_confidence' => env('VOICRA_VOICE_CLONE_MIN_CONFIDENCE', 0.60),
    ],
    'voice_pipeline' => [
        // Part 1 length used for fast Instant Voice Cloning.
        'split_threshold_seconds' => env('VOICRA_VOICE_SPLIT_THRESHOLD', 30),
        'fast_part_seconds' => env('VOICRA_VOICE_FAST_PART_SECONDS', 30),
        // Local working directory (relative to storage/app) for ffmpeg splits.
        'split_disk' => env('VOICRA_VOICE_SPLIT_DISK', 'local'),
        'split_dir' => 'voice-splits',
        'ffmpeg_binary' => env('FFMPEG_BINARY', 'ffmpeg'),
        'ffprobe_binary' => env('FFPROBE_BINARY', 'ffprobe'),
        'process_timeout' => env('VOICRA_VOICE_PROCESS_TIMEOUT', 120),
        // Exponential backoff (milliseconds) for ElevenLabs calls.
        'retry_backoff_ms' => [500, 1000, 2000],
        // Pre-upload ffmpeg normalisation applied to every sample before IVC.
        'preprocess' => [
            'enabled' => env('VOICRA_VOICE_PREPROCESS_ENABLED', true),
            'sample_rate' => env('VOICRA_VOICE_PREPROCESS_SAMPLE_RATE', 22050),
            'channels' => env('VOICRA_VOICE_PREPROCESS_CHANNELS', 1),
            'bitrate' => env('VOICRA_VOICE_PREPROCESS_BITRATE', '128k'),
            // silenceremove filter tuning (head + tail trim).
            'silence_threshold_db' => env('VOICRA_VOICE_PREPROCESS_SILENCE_DB', '-50dB'),
            'silence_min_duration' => env('VOICRA_VOICE_PREPROCESS_SILENCE_MIN', '0.3'),
            'work_dir' => 'voice-preprocess',
        ],
        // Rolling-average window (number of recent successful clones) used to seed ETA.
        'eta_window' => env('VOICRA_VOICE_ETA_WINDOW', 20),
        // Hard wall-clock budget for the onboarding build screen. After this many
        // seconds without a cloned voice, the voice step is marked failed so the
        // user is never stuck on the "Weaving the Essence" page.
        'build_timeout_seconds' => env('VOICRA_VOICE_BUILD_TIMEOUT', 180),
        // Dynamic voice settings keyed by emotional context.
        'voice_settings' => [
            'similarity_boost' => 0.85,
            'style' => 0.55,
            'use_speaker_boost' => true,
            'stability_warm' => 0.45,
            'stability_calm' => 0.65,
        ],
        'tts_model' => env('VOICRA_TTS_MODEL', 'eleven_turbo_v2_5'),
    ],

    'audio_upload' => [
        'max_size_mb' => env('VOICRA_AUDIO_UPLOAD_MAX_MB', 50),
        'min_size_bytes' => env('VOICRA_AUDIO_UPLOAD_MIN_BYTES', 1024),
        'allowed_formats' => ['mp3', 'wav', 'm4a', 'ogg', 'flac', 'webm'],
    ],
    'paddle' => [
        'grace_period_days' => env('VOICRA_PADDLE_GRACE_PERIOD_DAYS', 3),
    ],

    /*
    |--------------------------------------------------------------------------
    | Voice Note Mode Configuration
    |--------------------------------------------------------------------------
    */
    'voice_note' => [
        'max_duration_seconds' => env('VOICE_NOTE_MAX_DURATION_SECONDS', 60),
        'max_size_mb' => env('VOICE_NOTE_MAX_SIZE_MB', 2),
        'whisper_confidence_threshold' => env('VOICE_NOTE_WHISPER_CONFIDENCE', 0.65),
        // Low floor used to reject only genuinely unintelligible transcripts.
        // ElevenLabs Scribe reports lower per-word confidence than Whisper, so a
        // strict gate would drop valid speech and leave the chat with no reply.
        'transcription_min_confidence' => env('VOICE_NOTE_TRANSCRIPTION_MIN_CONFIDENCE', 0.35),
    ],

    /*
    |--------------------------------------------------------------------------
    | Live Call Mode Configuration (Phase 2)
    |--------------------------------------------------------------------------
    */
    'live_call' => [
        'max_duration_seconds' => env('LIVE_CALL_MAX_DURATION_SECONDS', 5400),
        'vad_silence_threshold' => env('LIVE_CALL_VAD_SILENCE_THRESHOLD', 0.015),
        'max_chunk_accumulation_seconds' => env('LIVE_CALL_MAX_CHUNK_ACCUMULATION_SECONDS', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Persistent User Memory Configuration
    |--------------------------------------------------------------------------
    |
    | Cross-session user memory that lets the AI remember facts about the user
    | across conversations. Gated behind paid plans with has_memory_feature.
    |
    */
    'persistent_memory' => [
        'groq_api_key'  => env('GROQ_API_KEY'),
        'gemini_api_key' => env('GEMINI_API_KEY'),
        // Maximum tokens of memory text injected into the system prompt.
        'max_prompt_tokens' => env('VOICRA_MEMORY_MAX_PROMPT_TOKENS', 2000),
        // Maximum number of combined (core + contextual) memories in the prompt.
        'max_prompt_memories' => env('VOICRA_MEMORY_MAX_PROMPT_ENTRIES', 25),
        // Redis cache TTL in seconds for core memories.
        'core_cache_ttl' => env('VOICRA_MEMORY_CORE_CACHE_TTL', 300),
        // Redis cache TTL in seconds for contextual (input-specific) memories.
        'contextual_cache_ttl' => env('VOICRA_MEMORY_CONTEXTUAL_CACHE_TTL', 60),
        // Minimum importance score for core memories.
        'core_importance_threshold' => env('VOICRA_MEMORY_CORE_THRESHOLD', 0.80),
        // Monthly summarization threshold (pairs with more memories get consolidated).
        'summarization_threshold' => env('VOICRA_MEMORY_SUMMARIZATION_THRESHOLD', 50),
    ],
];
