<?php

namespace App\Settings;

use Spatie\LaravelSettings\Settings;

class VoicraPlatformSettings extends Settings
{
    public float $monthly_api_budget_usd;

    public int $free_conversation_limit;

    public int $free_persona_limit;

    public int $free_audio_sample_limit;

    public int $remembrance_persona_limit;

    public int $remembrance_audio_sample_limit;

    public int $max_session_length_minutes;

    public float $confidence_warning_threshold;

    public float $confidence_critical_threshold;

    public int $voice_clone_minimum_audio_seconds;

    public bool $enable_voice_responses;

    public bool $enable_new_user_registration;

    public bool $enable_crisis_detection;

    public bool $enable_moderation_auto_flag;

    public bool $maintenance_mode;

    public string $maintenance_message;

    public static function group(): string
    {
        return 'platform';
    }
}
