<?php

namespace App\Services;

use App\Models\Persona;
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
 */
class VoiceCloneService
{
    private string $apiKey;
    private string $baseUrl = 'https://api.elevenlabs.io/v1';

    public function __construct()
    {
        $this->apiKey = config('voicra.elevenlabs.api_key');
    }

    /**
     * Clone a voice from audio samples.
     *
     * @param  Persona $persona
     * @param  array   $audioFilePaths  Array of Minio storage paths
     * @return string  The ElevenLabs voice_id
     *
     * @throws \RuntimeException
     */
    public function cloneVoice(Persona $persona, array $audioFilePaths): string
    {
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
}
