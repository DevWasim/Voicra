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
     * @param  string $model     Whisper model name (default: base.en)
     * @param  string $language  Language code (default: en)
     * @return array  {text, confidence, duration, segments[], language}
     */
    public function transcribe(
        string $filePath,
        string $filename = 'audio.wav',
        string $model = 'base.en',
        string $language = 'en',
    ): array {
        $response = Http::timeout(300)
            ->attach('file', file_get_contents($filePath), $filename)
            ->post("{$this->baseUrl}/transcribe", [
                'model' => $model,
                'language' => $language,
                'returns_timestamps' => false,
            ]);

        if ($response->failed()) {
            Log::error('WhisperService: Transcription failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException("Whisper transcription failed: {$response->status()}");
        }

        $data = $response->json();

        // Normalize confidence field — Whisper responses may use different keys
        if (!isset($data['confidence']) && isset($data['segments'])) {
            $avgProb = collect($data['segments'])->avg('avg_logprob');
            // Convert log probability to a 0-1 confidence scale
            $data['confidence'] = $avgProb !== null ? min(1.0, max(0.0, exp($avgProb))) : 0.75;
        }

        $data['confidence'] = $data['confidence'] ?? 0.75;

        return $data;
    }

    /**
     * Transcribe from raw audio binary data.
     * Creates a temporary file and delegates to transcribe().
     *
     * @param  string $audioData  Raw binary audio data
     * @param  string $filename   Filename hint for the Whisper API
     * @param  string $model      Whisper model
     * @param  string $language   Language code
     * @return array  {text, confidence, duration, segments[], language}
     */
    public function transcribeFromStream(
        string $audioData,
        string $filename = 'audio.webm',
        string $model = 'base.en',
        string $language = 'en',
    ): array {
        $tempPath = tempnam(sys_get_temp_dir(), 'voicra_ws_');
        file_put_contents($tempPath, $audioData);

        try {
            return $this->transcribe($tempPath, $filename, $model, $language);
        } finally {
            @unlink($tempPath);
        }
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
