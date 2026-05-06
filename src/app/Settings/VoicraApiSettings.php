<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class VoicraApiSettings extends Settings
{
    public ?string $anthropic_api_key;

    public ?string $elevenlabs_api_key;

    public ?string $openai_api_key;

    public ?string $whisper_service_url;

    public ?string $minio_endpoint;

    public ?string $minio_key;

    public ?string $minio_secret;

    public ?string $minio_bucket;

    public static function group(): string
    {
        return 'api';
    }
}
