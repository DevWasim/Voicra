<?php

namespace App\Services;

use App\Models\Persona;
use App\Models\AudioSample;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * VoiceCloneService
 *
 * Handles voice cloning via ElevenLabs API:
 * - Upload audio samples for instant voice cloning
 * - Delete cloned voices (GDPR compliance)
 * - Quality validation before cloning
 * - Celebrity voice protection check
 */
class VoiceCloneService
{
    private ?string $apiKey;
    private string $baseUrl = 'https://api.elevenlabs.io/v1';
    private ?CelebrityVoiceProtectionService $protectionService = null;
    private ?AudioQualityValidationService $qualityService = null;

    public function __construct(ApiKeyResolver $keys)
    {
        $this->apiKey = $keys->elevenlabsKey();
    }

    protected function getProtectionService(): CelebrityVoiceProtectionService
    {
        if ($this->protectionService === null) {
            $this->protectionService = app(CelebrityVoiceProtectionService::class);
        }
        return $this->protectionService;
    }

    protected function getQualityService(): AudioQualityValidationService
    {
        if ($this->qualityService === null) {
            $this->qualityService = app(AudioQualityValidationService::class);
        }
        return $this->qualityService;
    }

    /**
     * Clone a voice from audio samples.
     *
     * @param  Persona $persona
     * @param  array   $audioFilePaths  Array of Minio storage paths
     * @return string  The ElevenLabs voice_id
     *
     * @throws CelebrityProtectionException
     * @throws AudioQualityException
     * @throws \RuntimeException
     */
    public function cloneVoice(Persona $persona, array $audioFilePaths): string
    {
        $this->validateAudioFiles($persona, $audioFilePaths);

        $this->checkCelebrityProtection($audioFilePaths);

        $this->validateAudioQuality($persona);

        $name = "{$persona->name}_" . Str::uuid()->toString();

        // Build multipart form data
        $multipart = [
            [
                'name' => 'name',
                'contents' => $name,
            ],
            [
                'name' => 'remove_background_noise',
                'contents' => 'true',
            ],
            [
                'name' => 'description',
                'contents' => "Voicra memorial voice for {$persona->name}",
            ],
        ];

        foreach ($audioFilePaths as $index => $path) {
            $fileContent = Storage::disk('s3')->get($path);
            $filename = basename($path);

            $multipart[] = [
                'name' => 'files',
                'contents' => $fileContent,
                'filename' => $filename,
            ];
        }

        $response = Http::withHeaders([
            'xi-api-key' => $this->apiKey,
        ])->timeout(120)->asMultipart()->post("{$this->baseUrl}/voices/add", $multipart);

        if ($response->failed()) {
            Log::error('VoiceCloneService: ElevenLabs clone failed', [
                'status' => $response->status(),
                'body' => $response->body(),
                'persona_id' => $persona->id,
            ]);
            throw new \RuntimeException("Voice cloning failed: {$response->status()} — {$response->body()}");
        }

        $voiceId = $response->json('voice_id');

        // Store voice_id on persona
        $persona->update(['eleven_voice_id' => $voiceId]);

        Log::info('VoiceCloneService: Voice cloned successfully', [
            'persona_id' => $persona->id,
            'voice_id' => $voiceId,
            'name' => $name,
        ]);

        return $voiceId;
    }

    /**
     * Delete a cloned voice from ElevenLabs (GDPR compliance).
     *
     * @param  string $voiceId
     * @return bool
     */
    public function deleteVoice(string $voiceId): bool
    {
        $response = Http::withHeaders([
            'xi-api-key' => $this->apiKey,
        ])->delete("{$this->baseUrl}/voices/{$voiceId}");

        if ($response->failed()) {
            Log::warning('VoiceCloneService: Failed to delete voice from ElevenLabs', [
                'voice_id' => $voiceId,
                'status' => $response->status(),
            ]);
            return false;
        }

        Log::info('VoiceCloneService: Voice deleted from ElevenLabs', [
            'voice_id' => $voiceId,
        ]);

        return true;
    }

    /**
     * Synthesize text to speech using a cloned voice.
     *
     * @param  string $voiceId
     * @param  string $text
     * @return string Raw audio bytes (MP3)
     *
     * @throws \RuntimeException
     */
    public function synthesize(string $voiceId, string $text): string
    {
        $response = Http::withHeaders([
            'xi-api-key' => $this->apiKey,
            'Content-Type' => 'application/json',
            'Accept' => 'audio/mpeg',
        ])->timeout(60)->post("{$this->baseUrl}/text-to-speech/{$voiceId}/stream", [
            'text' => $text,
            'model_id' => config('voicra.elevenlabs.model', 'eleven_flash_v2_5'),
            'voice_settings' => [
                'stability' => (float) config('voicra.elevenlabs.stability', 0.65),
                'similarity_boost' => (float) config('voicra.elevenlabs.similarity_boost', 0.85),
                'style' => (float) config('voicra.elevenlabs.style', 0.3),
            ],
        ]);

        if ($response->failed()) {
            Log::error('VoiceCloneService: TTS synthesis failed', [
                'voice_id' => $voiceId,
                'status' => $response->status(),
            ]);
            throw new \RuntimeException("Voice synthesis failed: {$response->status()}");
        }

        return $response->body();
    }

    private function validateAudioFiles(Persona $persona, array $audioFilePaths): void
    {
        if (empty($audioFilePaths)) {
            throw new \InvalidArgumentException('No audio files provided for voice cloning');
        }

        $maxFiles = config('voicra.voice_clone.max_audio_files', 10);
        if (count($audioFilePaths) > $maxFiles) {
            throw new \InvalidArgumentException(
                "Too many audio files. Maximum allowed: {$maxFiles}"
            );
        }

        foreach ($audioFilePaths as $path) {
            if (!Storage::disk('s3')->exists($path)) {
                Log::error('VoiceCloneService: Audio file not found', [
                    'persona_id' => $persona->id,
                    'storage_path' => $path,
                ]);
                throw new \RuntimeException("Audio file not found: {$path}");
            }

            $size = Storage::disk('s3')->size($path);
            $maxSize = config('voicra.voice_clone.max_file_size_mb', 50) * 1024 * 1024;
            if ($size > $maxSize) {
                throw new \RuntimeException(
                    "Audio file too large: {$path}. Maximum size: " .
                    config('voicra.voice_clone.max_file_size_mb', 50) . "MB"
                );
            }
        }
    }

    private function checkCelebrityProtection(array $audioFilePaths): void
    {
        if (!config('voicra.protection.enabled', true)) {
            return;
        }

        $protectionResult = $this->getProtectionService()->checkBeforeClone($audioFilePaths);

        if ($protectionResult->isBlocked()) {
            Log::warning('VoiceCloneService: Celebrity protection triggered', [
                'audio_paths' => $audioFilePaths,
                'detection_method' => $protectionResult->getDetectionMethod(),
                'similarity' => $protectionResult->getMaxSimilarity(),
                'celebrity' => $protectionResult->getMatchedCelebrity(),
            ]);

            throw new CelebrityProtectionException(
                $protectionResult->getReason(),
                $protectionResult->getMatchedCelebrity(),
                $protectionResult->getCategory(),
                $protectionResult->getDetectionMethod()
            );
        }
    }

    private function validateAudioQuality(Persona $persona): void
    {
        $totalDuration = $persona->audioSamples()
            ->where('status', 'transcribed')
            ->sum('duration_seconds');

        $minDuration = config('voicra.voice_clone.min_total_duration_seconds', 30);

        if ($totalDuration < $minDuration) {
            throw new AudioQualityException(
                "Insufficient audio duration. Required: {$minDuration}s, Found: {$totalDuration}s"
            );
        }

        $avgConfidence = $persona->audioSamples()
            ->where('status', 'transcribed')
            ->avg('whisper_confidence');

        $minConfidence = config('voicra.voice_clone.min_whisper_confidence', 0.65);

        if ($avgConfidence < $minConfidence) {
            throw new AudioQualityException(
                "Audio quality too low. Confidence: " . round($avgConfidence * 100) . "%, Required: " . round($minConfidence * 100) . "%"
            );
        }
    }

    public function canProceedWithCloning(Persona $persona): array
    {
        $canClone = true;
        $issues = [];

        $totalDuration = $persona->audioSamples()
            ->where('status', 'transcribed')
            ->sum('duration_seconds');

        if ($totalDuration < config('voicra.voice_clone.min_total_duration_seconds', 30)) {
            $canClone = false;
            $issues[] = 'Insufficient audio duration';
        }

        $avgConfidence = $persona->audioSamples()
            ->where('status', 'transcribed')
            ->avg('whisper_confidence');

        if ($avgConfidence < config('voicra.voice_clone.min_whisper_confidence', 0.65)) {
            $canClone = false;
            $issues[] = 'Audio quality too low';
        }

        $transcribedCount = $persona->audioSamples()
            ->where('status', 'transcribed')
            ->count();

        if ($transcribedCount < config('voicra.voice_clone.min_audio_samples', 1)) {
            $canClone = false;
            $issues[] = 'Not enough transcribed samples';
        }

        return [
            'can_clone' => $canClone,
            'issues' => $issues,
            'total_duration' => $totalDuration,
            'avg_confidence' => $avgConfidence,
            'transcribed_samples' => $transcribedCount,
        ];
    }
}

class CelebrityProtectionException extends \Exception
{
    private string $celebrityName;
    private ?string $category;
    private string $detectionMethod;

    public function __construct(
        string $message,
        string $celebrityName,
        ?string $category,
        string $detectionMethod
    ) {
        parent::__construct($message);
        $this->celebrityName = $celebrityName;
        $this->category = $category;
        $this->detectionMethod = $detectionMethod;
    }

    public function getCelebrityName(): string
    {
        return $this->celebrityName;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function getDetectionMethod(): string
    {
        return $this->detectionMethod;
    }
}

class AudioQualityException extends \Exception
{
}
