<?php

namespace App\Services;

use App\Services\Contracts\TranscriptionService;

/**
 * TranscriptionManager
 *
 * Selects the active transcription backend at runtime based on the
 * TRANSCRIPTION_DRIVER setting and delegates calls to it. Resolution order
 * for the active driver:
 *   1. API Vault DB setting ('transcription_driver')
 *   2. config('voicra.transcription.driver')
 *   3. 'elevenlabs' (default)
 *
 * WhisperService and DeepgramTranscriptionService remain fully intact and are
 * simply two of the drivers this manager can route to, so an admin can switch
 * between ElevenLabs, Deepgram and the self-hosted Whisper service at any time.
 */
class TranscriptionManager implements TranscriptionService
{
    public function __construct(
        private WhisperService $whisper,
        private DeepgramTranscriptionService $deepgram,
        private ElevenLabsTranscriptionService $elevenlabs,
        private ApiKeyResolver $keys,
    ) {
    }

    /**
     * Return the name of the currently active driver.
     *
     * Whisper is only used when it is explicitly enabled in the API Vault.
     * Otherwise (the default) we always fall back to Deepgram, even if the
     * driver setting still says 'whisper'. This guarantees the free Deepgram
     * backend runs until an admin turns Whisper back on.
     */
    public function driver(): string
    {
        $driver = strtolower((string) $this->keys->transcriptionDriver());
        $driver = in_array($driver, ['whisper', 'deepgram', 'elevenlabs'], true) ? $driver : 'elevenlabs';

        if ($driver === 'whisper' && ! $this->keys->whisperEnabled()) {
            return 'elevenlabs';
        }

        return $driver;
    }

    /**
     * Resolve the active driver implementation.
     */
    public function resolve(): TranscriptionService
    {
        return match ($this->driver()) {
            'whisper' => $this->whisper,
            'deepgram' => $this->deepgram,
            default => $this->elevenlabs,
        };
    }

    /**
     * @return array{text: string, confidence: float, duration: float, language: string, segments: array}
     */
    public function transcribe(
        string $filePath,
        string $filename = 'audio.wav',
        string $model = '',
        string $language = 'en',
    ): array {
        return $this->resolve()->transcribe($filePath, $filename, $model, $language);
    }
}
