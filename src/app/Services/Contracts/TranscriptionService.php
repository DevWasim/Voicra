<?php

namespace App\Services\Contracts;

/**
 * TranscriptionService
 *
 * Common contract implemented by every transcription backend (self-hosted
 * Whisper, Deepgram, etc.). Implementations MUST return the canonical shape
 * below so downstream confidence thresholds and avg_logprob handling keep
 * working regardless of the active driver.
 *
 * Canonical return shape:
 *  [
 *    'text'       => string,   // full transcript, trimmed
 *    'confidence' => float,    // 0.0 - 1.0
 *    'duration'   => float,    // seconds
 *    'language'   => string,   // ISO 639-1 (e.g. 'en')
 *    'segments'   => array<int, array{
 *        'start': float,
 *        'end': float,
 *        'text': string,
 *        'avg_logprob': float,
 *    }>,
 *  ]
 */
interface TranscriptionService
{
    /**
     * Transcribe an audio file from a local/temp path.
     *
     * @return array{text: string, confidence: float, duration: float, language: string, segments: array}
     */
    public function transcribe(
        string $filePath,
        string $filename = 'audio.wav',
        string $model = '',
        string $language = 'en',
    ): array;
}
