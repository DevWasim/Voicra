<?php

namespace App\Services;

use App\Services\Admin\SettingStore;

/**
 * ApiKeyResolver
 *
 * Resolves API keys by checking the database SettingStore first (where the
 * admin panel stores encrypted keys), then falling back to the .env config.
 * This bridges the gap between the admin API Vault UI and the runtime services.
 */
class ApiKeyResolver
{
    private SettingStore $settings;

    public function __construct(SettingStore $settings)
    {
        $this->settings = $settings;
    }

    /**
     * Get the Anthropic API key.
     * Priority: DB SettingStore → .env config
     */
    public function anthropicKey(): ?string
    {
        return $this->resolve('anthropic_api_key', 'voicra.anthropic.api_key');
    }

    /**
     * Check if the Anthropic provider is enabled in the admin panel.
     */
    public function anthropicEnabled(): bool
    {
        return (bool) $this->settings->get('api', 'anthropic_enabled', true);
    }

    /**
     * Get the OpenAI API key.
     * Priority: DB SettingStore → .env config
     */
    public function openaiKey(): ?string
    {
        return $this->resolve('openai_api_key', 'voicra.openai.api_key');
    }

    /**
     * Check if the OpenAI provider is enabled in the admin panel.
     */
    public function openaiEnabled(): bool
    {
        return (bool) $this->settings->get('api', 'openai_enabled', true);
    }

    /**
     * Get the ElevenLabs API key.
     * Priority: DB SettingStore → .env config
     */
    public function elevenlabsKey(): ?string
    {
        return $this->resolve('elevenlabs_api_key', 'voicra.elevenlabs.api_key');
    }

    /**
     * Check if the ElevenLabs provider is enabled in the admin panel.
     */
    public function elevenlabsEnabled(): bool
    {
        return (bool) $this->settings->get('api', 'elevenlabs_enabled', true);
    }

    /**
     * Get the Gemini API key.
     * Priority: DB SettingStore → .env config
     */
    public function geminiKey(): ?string
    {
        return $this->resolve('gemini_api_key', null);
    }

    /**
     * Check if the Gemini provider is enabled in the admin panel.
     */
    public function geminiEnabled(): bool
    {
        return (bool) $this->settings->get('api', 'gemini_enabled', true);
    }

    /**
     * Get the Groq API key.
     * Priority: DB SettingStore → .env config
     */
    public function groqKey(): ?string
    {
        return $this->resolve('groq_api_key', null);
    }

    /**
     * Check if the Groq provider is enabled in the admin panel.
     */
    public function groqEnabled(): bool
    {
        return (bool) $this->settings->get('api', 'groq_enabled', true);
    }

    /**
     * Get the Deepgram API key.
     * Priority: DB SettingStore → .env config
     */
    public function deepgramKey(): ?string
    {
        return $this->resolve('deepgram_api_key', 'voicra.deepgram.api_key');
    }

    /**
     * Check if the Deepgram provider is enabled in the admin panel.
     */
    public function deepgramEnabled(): bool
    {
        return (bool) $this->settings->get('api', 'deepgram_enabled', true);
    }

    /**
     * Resolve the active transcription driver.
     * Priority: DB SettingStore → config → 'deepgram'.
     */
    public function transcriptionDriver(): string
    {
        $dbValue = $this->settings->get('api', 'transcription_driver');
        if ($dbValue !== null && $dbValue !== '') {
            return (string) $dbValue;
        }

        return (string) config('voicra.transcription.driver', 'elevenlabs');
    }

    /**
     * Whether the self-hosted Whisper backend is enabled.
     *
     * Defaults to FALSE: Whisper is off until an admin explicitly turns it
     * back on from the API Vault (e.g. for production launch). While disabled,
     * transcription always uses Deepgram.
     */
    public function whisperEnabled(): bool
    {
        return (bool) $this->settings->get('api', 'whisper_enabled', false);
    }

    /**
     * Resolve a key: DB setting first, then config fallback.
     */
    private function resolve(string $settingName, ?string $configKey): ?string
    {
        // 1. Check the database SettingStore (admin panel API Vault)
        $dbValue = $this->settings->get('api', $settingName);
        if ($dbValue !== null && $dbValue !== '') {
            return $dbValue;
        }

        // 2. Fall back to .env / config
        if ($configKey) {
            $configValue = config($configKey);
            if ($configValue !== null && $configValue !== '') {
                return $configValue;
            }
        }

        return null;
    }
}
