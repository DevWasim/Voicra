<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * WhisperService
 *
 * Refactored to include Minio file management internally.
 * Handles audio file storage, transcription, and cleanup within a single service.
 *
 * Nega: Centralizing file handling reduces coupling and improves testability.
 * Previously, Minio operations were scattered across Jobs and Controllers.
 * Now all audio processing logic is encapsulated in one place.
 *
 * @see Voicra Architecture Doc §4.3: https://internal.voicra.com/docs/arch
 */
class WhisperService
{
    private string $baseUrl;
    private string $defaultModel;
    private string $defaultLanguage;
    private int $minConfidence;

    public function __construct()
    {
        $this->baseUrl = config('voicra.whisper.url', 'http://whisper:9000');
        $this->defaultModel = config('voicra.whisper.model', 'base.en');
        $this->defaultLanguage = 'en';
        $this->minConfidence = config('voicra.whisper.min_confidence', 0.72);
    }

    /**
     * Upload audio to Minio and transcribe.
     * Returns transcribed text with metadata.
     */
    public function uploadAndTranscribe(
        string $localFilePath,
        string $userId,
        string $personaId,
        string $sourceType = 'voice_note',
    ): array {
        $minioPath = $this->storeAudio($localFilePath, $userId);

        try {
            $result = $this->transcribe($minioPath, basename($localFilePath));

            if ($result['confidence'] < $this->minConfidence) {
                Log::warning('WhisperService: Low confidence transcription', [
                    'persona_id' => $personaId,
                    'confidence' => $result['confidence'],
                    'threshold' => $this->minConfidence,
                ]);
            }

            return [
                'text' => $result['text'],
                'confidence' => $result['confidence'],
                'duration' => $result['duration'] ?? 0,
                'language' => $result['language'] ?? $this->defaultLanguage,
                'minio_path' => $minioPath,
                'segments' => $result['segments'] ?? [],
                'meets_threshold' => $result['confidence'] >= $this->minConfidence,
            ];
        } catch (\Exception $e) {
            $this->deleteAudio($minioPath);
            throw $e;
        }
    }

    /**
     * Transcribe audio from Minio path.
     */
    public function transcribeFromMinio(
        string $minioPath,
        string $filename = 'audio.wav',
        ?string $model = null,
        ?string $language = null,
    ): array {
        $tempPath = $this->downloadToTemp($minioPath);

        try {
            return $this->transcribe($tempPath, $filename, $model ?? $this->defaultModel, $language ?? $this->defaultLanguage);
        } finally {
            $this->cleanupTempFile($tempPath);
        }
    }

    /**
     * Transcribe an audio file (local or temp path).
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

        if (!isset($data['confidence']) && isset($data['segments'])) {
            $avgProb = collect($data['segments'])->avg('avg_logprob');
            $data['confidence'] = $avgProb !== null ? min(1.0, max(0.0, exp($avgProb))) : 0.75;
        }

        $data['confidence'] = $data['confidence'] ?? 0.75;

        return $data;
    }

    /**
     * Transcribe from raw audio binary data.
     */
    public function transcribeFromStream(
        string $audioData,
        string $filename = 'audio.webm',
        string $model = 'base.en',
        string $language = 'en',
    ): array {
        $tempPath = $this->createTempFile($audioData);

        try {
            return $this->transcribe($tempPath, $filename, $model, $language);
        } finally {
            $this->cleanupTempFile($tempPath);
        }
    }

    /**
     * Store audio file to Minio.
     */
    public function storeAudio(string $localPath, string $userId, string $subfolder = 'voice-notes'): string
    {
        $uuid = Str::uuid()->toString();
        $extension = pathinfo($localPath, PATHINFO_EXTENSION) ?: 'webm';
        $minioPath = "{$subfolder}/{$userId}/{$uuid}.{$extension}";

        $content = file_get_contents($localPath);

        Storage::disk('s3')->put($minioPath, $content, 'private');

        Log::info('WhisperService: Audio stored to Minio', [
            'minio_path' => $minioPath,
            'size_bytes' => strlen($content),
        ]);

        return $minioPath;
    }

    /**
     * Store raw audio bytes to Minio.
     */
    public function storeAudioFromBytes(string $audioBytes, string $userId, string $filename = 'audio.webm', string $subfolder = 'voice-notes'): string
    {
        $uuid = Str::uuid()->toString();
        $extension = pathinfo($filename, PATHINFO_EXTENSION) ?: 'webm';
        $minioPath = "{$subfolder}/{$userId}/{$uuid}.{$extension}";

        Storage::disk('s3')->put($minioPath, $audioBytes, 'private');

        Log::info('WhisperService: Audio bytes stored to Minio', [
            'minio_path' => $minioPath,
            'size_bytes' => strlen($audioBytes),
        ]);

        return $minioPath;
    }

    /**
     * Download Minio file to local temp path.
     */
    public function downloadToTemp(string $minioPath): string
    {
        $tempPath = $this->createTempFileName();
        $content = Storage::disk('s3')->get($minioPath);

        if ($content === null) {
            throw new \RuntimeException("File not found in Minio: {$minioPath}");
        }

        file_put_contents($tempPath, $content);

        return $tempPath;
    }

    /**
     * Delete audio file from Minio.
     */
    public function deleteAudio(string $minioPath): bool
    {
        if (Storage::disk('s3')->exists($minioPath)) {
            Storage::disk('s3')->delete($minioPath);
            Log::info('WhisperService: Audio deleted from Minio', ['minio_path' => $minioPath]);
            return true;
        }
        return false;
    }

    /**
     * Get audio duration using getID3.
     */
    public function getAudioDuration(string $minioPath): ?float
    {
        $tempPath = $this->downloadToTemp($minioPath);

        try {
            require_once base_path('vendor/james-heinrich/getid3/getid3.php');

            $getID3 = new \getID3();
            $fileInfo = $getID3->analyze($tempPath);

            return $fileInfo['playback_length'] ?? null;
        } catch (\Exception $e) {
            Log::warning('WhisperService: Could not get audio duration', [
                'minio_path' => $minioPath,
                'error' => $e->getMessage(),
            ]);
            return null;
        } finally {
            $this->cleanupTempFile($tempPath);
        }
    }

    /**
     * Check if Whisper service is healthy.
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

    private function createTempFileName(): string
    {
        return tempnam(sys_get_temp_dir(), 'voicra_whisper_');
    }

    private function createTempFile(string $content): string
    {
        $tempPath = $this->createTempFileName();
        file_put_contents($tempPath, $content);
        return $tempPath;
    }

    private function cleanupTempFile(?string $path): void
    {
        if ($path && file_exists($path)) {
            @unlink($path);
        }
    }
}