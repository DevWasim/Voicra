<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class VoicraApiSettings extends Settings
{
    public ?string $openai_api_key;
    public bool $openai_enabled = true;

    public ?string $anthropic_api_key;
    public bool $anthropic_enabled = true;

    public ?string $elevenlabs_api_key;
    public bool $elevenlabs_enabled = true;

    public ?string $gemini_api_key;
    public bool $gemini_enabled = false;

    public ?string $groq_api_key;
    public bool $groq_enabled = false;

    public ?string $whisper_service_url;

    public string $transcription_engine = 'webspeech';

    public ?string $minio_endpoint;

    public ?string $minio_key;

    public ?string $minio_secret;

    public ?string $minio_bucket;

    public static function group(): string
    {
        return 'api';
    }
}
