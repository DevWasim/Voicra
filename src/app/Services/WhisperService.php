<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * WhisperService
 *
 * HTTP client for the local Whisper transcription container.
 * Sends audio files to http://whisper:9000/transcribe.
 */
class WhisperService
{
    private string $baseUrl;

    public function __construct()
    {
        $this->baseUrl = config('voicra.whisper.url', 'http://whisper:9000');
    }

    /**
     * Transcribe an audio file.
     *
     * @param  string $filePath  Local or temp file path
     * @param  string $filename  Original filename
     * @return array  {text, confidence, duration, segments[], language}
     */
    public function transcribe(string $filePath, string $filename = 'audio.wav'): array
    {
        $response = Http::timeout(300)
            ->attach('file', file_get_contents($filePath), $filename)
            ->post("{$this->baseUrl}/transcribe");

        if ($response->failed()) {
            Log::error('WhisperService: Transcription failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException("Whisper transcription failed: {$response->status()}");
        }

        return $response->json();
    }

    /**
     * Check if the Whisper service is healthy.
     */
    public function isHealthy(): bool
    {
        try {
            $response = Http::timeout(5)->get("{$this->baseUrl}/health");
            return $response->ok();
        } catch (\Exception) {
            return false;
        }
    }
}
