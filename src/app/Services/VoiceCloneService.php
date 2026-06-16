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
        ])->timeout(60)->connectTimeout(10)->asMultipart()->post("{$this->baseUrl}/voices/add", $multipart);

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
     * Clone a voice from already-prepared LOCAL files (e.g. ffmpeg-preprocessed MP3s).
     *
     * Unlike {@see cloneVoice()} this uploads the given absolute local paths directly
     * to the ElevenLabs Instant Voice Cloning endpoint, sets the explicit audio/mpeg
     * MIME type, and wraps the whole call in the shared exponential-backoff retry
     * (3 attempts: 500/1000/2000ms). Every attempt is logged to the `voice_pipeline`
     * channel. The protection + quality gates still run against the persona.
     *
     * @param  Persona $persona
     * @param  array   $absoluteLocalPaths  Absolute paths to local audio files.
     * @return string  The ElevenLabs voice_id.
     *
     * @throws \RuntimeException
     */
    public function cloneVoiceFromLocalFiles(Persona $persona, array $absoluteLocalPaths): string
    {
        if (empty($absoluteLocalPaths)) {
            throw new \InvalidArgumentException('No audio files provided for voice cloning');
        }

        $this->checkCelebrityProtection($absoluteLocalPaths);
        $this->validateAudioQuality($persona);

        $name = "{$persona->name}_" . Str::uuid()->toString();
        $attempt = 0;

        $response = $this->withBackoff(function () use ($absoluteLocalPaths, $name, $persona, &$attempt) {
            $attempt++;

            $request = Http::withHeaders(['xi-api-key' => $this->apiKey])->timeout(120)->asMultipart()
                ->attach('name', $name);

            foreach ($absoluteLocalPaths as $path) {
                if (! is_file($path)) {
                    throw new \RuntimeException("Audio file not found: {$path}");
                }
                $request = $request->attach(
                    'files',
                    file_get_contents($path),
                    basename($path),
                    ['Content-Type' => 'audio/mpeg']
                );
            }

            Log::channel('voice_pipeline')->info('VoiceCloneService: IVC attempt', [
                'persona_id' => $persona->id,
                'attempt' => $attempt,
                'files' => count($absoluteLocalPaths),
            ]);

            return $request->post("{$this->baseUrl}/voices/add");
        });

        if ($response->failed()) {
            Log::channel('voice_pipeline')->error('VoiceCloneService: IVC failed after retries', [
                'persona_id' => $persona->id,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException("Voice cloning failed: {$response->status()} — {$response->body()}");
        }

        $voiceId = $response->json('voice_id');

        if (empty($voiceId)) {
            throw new \RuntimeException('ElevenLabs returned a 2xx without a voice_id');
        }

        $persona->update(['eleven_voice_id' => $voiceId]);

        Log::channel('voice_pipeline')->info('VoiceCloneService: IVC success', [
            'persona_id' => $persona->id,
            'voice_id' => $voiceId,
            'attempts' => $attempt,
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
     * Derive a coarse emotional context from response text via keyword scan.
     * Returns one of: grief, joy, humor, nostalgia, calm.
     */
    public function detectEmotionalContext(string $text): string
    {
        $t = mb_strtolower($text);

        $map = [
            'grief' => ['miss you', 'i miss', 'gone', 'goodbye', 'sorry', 'tears', 'cry', 'hurts', 'grief', 'loss'],
            'humor' => ['haha', 'lol', 'funny', 'joke', 'silly', 'heh'],
            'joy' => ['so happy', 'love you', 'proud', 'wonderful', 'beautiful', 'glad', 'joy'],
            'nostalgia' => ['remember when', 'back then', 'you know', 'used to', 'those days', 'we always'],
        ];

        foreach ($map as $context => $needles) {
            foreach ($needles as $needle) {
                if (str_contains($t, $needle)) {
                    return $context;
                }
            }
        }

        return 'calm';
    }

    /**
     * Build dynamic voice settings from the emotional context of a response.
     *
     * Warm/emotional moments (grief, joy, humor, nostalgia) get lower stability so
     * the delivery breathes; calm/neutral moments get higher stability for steadiness.
     */
    public function buildVoiceSettings(string $emotionalContext): array
    {
        $warm = ['grief', 'sad', 'joy', 'humor', 'nostalgia', 'love', 'emotional'];
        $cfg = config('voicra.voice_pipeline.voice_settings');

        $isWarm = in_array(strtolower($emotionalContext), $warm, true);

        return [
            'stability' => $isWarm
                ? (float) ($cfg['stability_warm'] ?? 0.45)
                : (float) ($cfg['stability_calm'] ?? 0.65),
            'similarity_boost' => (float) ($cfg['similarity_boost'] ?? 0.85),
            'style' => (float) ($cfg['style'] ?? 0.55),
            'use_speaker_boost' => (bool) ($cfg['use_speaker_boost'] ?? true),
        ];
    }

    /**
     * Synthesize text to speech using a cloned voice.
     *
     * @param  string $voiceId
     * @param  string $text
     * @param  string $emotionalContext  Drives dynamic voice_settings.
     * @return string Raw audio bytes (MP3)
     *
     * @throws \RuntimeException
     */
    public function synthesize(string $voiceId, string $text, string $emotionalContext = 'calm'): string
    {
        $response = $this->withBackoff(fn () => Http::withHeaders([
            'xi-api-key' => $this->apiKey,
            'Content-Type' => 'application/json',
            'Accept' => 'audio/mpeg',
        ])->timeout(60)->post("{$this->baseUrl}/text-to-speech/{$voiceId}/stream", [
            'text' => $text,
            'model_id' => config('voicra.voice_pipeline.tts_model', 'eleven_turbo_v2_5'),
            'voice_settings' => $this->buildVoiceSettings($emotionalContext),
        ]));

        if ($response->failed()) {
            Log::error('VoiceCloneService: TTS synthesis failed', [
                'voice_id' => $voiceId,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            // Include the ElevenLabs response body: it carries the real reason
            // (e.g. "voice_not_found", "quota_exceeded", "invalid_api_key") which
            // is essential for diagnosing why a cloned voice will not play.
            throw new \RuntimeException(
                "Voice synthesis failed: {$response->status()} — " . $response->body()
            );
        }

        $bytes = $response->body();
        if ($bytes === '' || strlen($bytes) < 256) {
            // A 2xx with an empty/tiny body means no playable audio came back.
            Log::error('VoiceCloneService: TTS returned empty audio', [
                'voice_id' => $voiceId,
                'bytes' => strlen($bytes),
                'body' => substr($bytes, 0, 200),
            ]);
            throw new \RuntimeException('Voice synthesis returned empty audio');
        }

        return $bytes;
    }

    /**
     * Add an additional sample to an existing voice (in-place enhancement).
     * Does not change the voice_id, so live chat sessions are unaffected.
     */
    public function addSample(string $voiceId, string $absoluteFilePath): bool
    {
        if (! is_file($absoluteFilePath)) {
            throw new \RuntimeException("Sample file not found: {$absoluteFilePath}");
        }

        $response = $this->withBackoff(fn () => Http::withHeaders([
            'xi-api-key' => $this->apiKey,
        ])->timeout(120)->asMultipart()->post("{$this->baseUrl}/voices/{$voiceId}/samples", [
            [
                'name' => 'files',
                'contents' => fopen($absoluteFilePath, 'r'),
                'filename' => basename($absoluteFilePath),
            ],
        ]));

        if ($response->failed()) {
            Log::error('VoiceCloneService: addSample failed', [
                'voice_id' => $voiceId,
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            return false;
        }

        return true;
    }

    /**
     * Execute an ElevenLabs HTTP closure with exponential backoff.
     * Retries on thrown transport errors and on 5xx/429 responses.
     */
    private function withBackoff(callable $request)
    {
        $delays = config('voicra.voice_pipeline.retry_backoff_ms', [500, 1000, 2000]);
        $attempts = count($delays) + 1;
        $lastException = null;

        for ($i = 0; $i < $attempts; $i++) {
            try {
                $response = $request();

                if ($response->failed() && $i < $attempts - 1) {
                    $status = $response->status();
                    if ($status === 429 || $status >= 500) {
                        usleep(($delays[$i] ?? 2000) * 1000);
                        continue;
                    }
                }

                return $response;
            } catch (\Throwable $e) {
                $lastException = $e;
                if ($i < $attempts - 1) {
                    usleep(($delays[$i] ?? 2000) * 1000);
                    continue;
                }
                throw $e;
            }
        }

        if ($lastException) {
            throw $lastException;
        }

        return $request();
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

    /**
     * Best-effort quality gate. Cloning runs in parallel with Whisper, so when a
     * clone starts there may be no transcription yet. In that case we skip the
     * gate and let ElevenLabs analyse the raw audio; quality scoring still runs
     * later for the persona's confidence. We only hard-fail when transcription
     * HAS completed and the result is genuinely below threshold.
     */
    private function validateAudioQuality(Persona $persona): void
    {
        $transcribed = $persona->audioSamples()->where('status', 'transcribed');

        // No transcription available yet -> don't block the clone.
        if (! (clone $transcribed)->exists()) {
            return;
        }

        $totalDuration = (clone $transcribed)->sum('duration_seconds');
        $minDuration = config('voicra.voice_clone.min_total_duration_seconds', 30);

        if ($totalDuration > 0 && $totalDuration < $minDuration) {
            throw new AudioQualityException(
                "Insufficient audio duration. Required: {$minDuration}s, Found: {$totalDuration}s"
            );
        }

        $avgConfidence = (clone $transcribed)->avg('whisper_confidence');
        $minConfidence = config('voicra.voice_clone.min_whisper_confidence', 0.60);

        if ($avgConfidence !== null && $avgConfidence > 0 && $avgConfidence < $minConfidence) {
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

        if ($avgConfidence < config('voicra.voice_clone.min_whisper_confidence', 0.60)) {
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
