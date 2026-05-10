<?php

namespace App\Jobs;

use App\Events\VoiceNoteError;
use App\Events\VoiceResponseReady;
use App\Models\ApiUsageLog;
use App\Models\ConversationMessage;
use App\Services\ApiKeyResolver;
use App\Services\AudioWatermarkService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * SynthesizeVoiceNoteJob
 *
 * Synthesizes a persona's voice response using ElevenLabs TTS streaming endpoint.
 * Streams the audio in 4096-byte chunks to Minio, generates a signed URL,
 * saves the ConversationMessage, and broadcasts VoiceResponseReady.
 *
 * ┌─────────────────────────────────────────────────────────────────────┐
 * │ LATENCY BUDGET — Voice Synthesis (this job)                        │
 * │                                                                     │
 * │  ElevenLabs Flash v2.5 TTFB ........... 75 – 200ms                 │
 * │  Audio streaming + Minio write ......... 200 – 800ms               │
 * │  Signed URL generation ................. 5 – 20ms                   │
 * │  WebSocket broadcast ................... 10 – 50ms                  │
 * │                                                                     │
 * │  Total synthesis time .................. ~300 – 1100ms              │
 * └─────────────────────────────────────────────────────────────────────┘
 *
 * Graceful fallback: If ElevenLabs returns 429 (rate limit) or 5xx,
 * falls back to text-only response with amber banner notification.
 */
class SynthesizeVoiceNoteJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 120;

    public function __construct(
        private string $responseText,
        private string $voiceId,
        private string $conversationId,
        private string $personaId,
        private int $userId,
        private float $confidenceScore,
        private int $chunksUsed,
        private array $chunkIds = [],
    ) {
        $this->onQueue('synthesis');
    }

    public function handle(): void
    {
        Log::info('SynthesizeVoiceNoteJob: Starting TTS synthesis', [
            'voice_id' => $this->voiceId,
            'text_length' => strlen($this->responseText),
            'conversation_id' => $this->conversationId,
        ]);

        $apiKey = app(ApiKeyResolver::class)->elevenlabsKey();

        if (!$apiKey || str_contains($apiKey, 'your-elevenlabs')) {
            Log::warning('SynthesizeVoiceNoteJob: No ElevenLabs API key configured');
            $this->fallbackToTextOnly('Voice synthesis is not configured — showing text response instead');
            return;
        }

        $ttsStart = microtime(true);

        try {
            // ─── Call ElevenLabs streaming TTS endpoint ──────────────
            $response = Http::withHeaders([
                'xi-api-key' => $apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'audio/mpeg',
            ])->timeout(60)->withOptions([
                'stream' => true,
            ])->post("https://api.elevenlabs.io/v1/text-to-speech/{$this->voiceId}/stream", [
                'text' => $this->responseText,
                'model_id' => config('voicra.elevenlabs.model', 'eleven_flash_v2_5'),
                'voice_settings' => [
                    'stability' => 0.65,
                    'similarity_boost' => 0.90,
                    'style' => 0.25,
                    'use_speaker_boost' => true,
                ],
                'output_format' => 'mp3_44100_128',
            ]);

            // ─── Check for rate limits / server errors ───────────────
            $statusCode = $response->status();
            if ($statusCode === 429 || $statusCode >= 500) {
                Log::warning('SynthesizeVoiceNoteJob: ElevenLabs API error, falling back to text', [
                    'status' => $statusCode,
                ]);
                $this->fallbackToTextOnly('Voice synthesis is temporarily unavailable — showing text response instead');
                return;
            }

            if ($response->failed()) {
                throw new \RuntimeException("ElevenLabs TTS failed: {$statusCode} — {$response->body()}");
            }

            // ─── Stream response to Minio in 4096-byte chunks ───────
            $uuid = Str::uuid()->toString();
            $audioPath = "voice-responses/{$this->userId}/{$this->conversationId}/{$uuid}.mp3";
            $audioBytes = '';

            $body = $response->getBody();
            while (!$body->eof()) {
                $chunk = $body->read(4096);
                $audioBytes .= $chunk;
            }

            // Write complete audio to Minio
            Storage::disk('s3')->put($audioPath, $audioBytes, 'private');

            // Embed provenance watermark (EU AI Act compliance)
            $tempPath = tempnam(sys_get_temp_dir(), 'voicra_wm_');
            file_put_contents($tempPath, $audioBytes);
            app(AudioWatermarkService::class)->embedWatermark($tempPath, $this->userId, $this->personaId);
            $watermarkedBytes = file_get_contents($tempPath);
            @unlink($tempPath);
            Storage::disk('s3')->put($audioPath, $watermarkedBytes, 'private');

            $ttsMs = (int) ((microtime(true) - $ttsStart) * 1000);

            // ─── Generate signed URL (30 minutes validity) ───────────
            // Latency: 5 – 20ms for presigned URL generation
            $signedUrl = Storage::disk('s3')->temporaryUrl($audioPath, now()->addMinutes(30));

            // ─── Estimate audio duration ─────────────────────────────
            // Rough approximation: ~15 characters per second of speech
            $estimatedDuration = max(1, strlen($this->responseText) / 15);

            // ─── Save ConversationMessage ────────────────────────────
            $personaMsg = ConversationMessage::create([
                'conversation_id' => $this->conversationId,
                'role' => 'persona',
                'message_type' => 'voice_note',
                'content' => $this->responseText,
                'audio_path' => $audioPath,
                'audio_url' => $signedUrl,
                'audio_duration_seconds' => round($estimatedDuration, 1),
                'confidence_score' => $this->confidenceScore,
                'chunks_used' => $this->chunksUsed,
                'retrieved_chunk_ids' => $this->chunkIds,
            ]);

            // ─── Log ElevenLabs API usage ────────────────────────────
            ApiUsageLog::create([
                'user_id' => $this->userId,
                'persona_id' => $this->personaId,
                'conversation_id' => $this->conversationId,
                'service' => 'elevenlabs',
                'operation' => 'tts',
                'characters_synthesized' => strlen($this->responseText),
                'api_response_time_ms' => $ttsMs,
                'created_at' => now(),
            ]);

            // ─── Broadcast VoiceResponseReady event ──────────────────
            event(new VoiceResponseReady(
                conversationId: $this->conversationId,
                messageId: $personaMsg->id,
                audioUrl: $signedUrl,
                content: $this->responseText,
                confidenceScore: $this->confidenceScore,
                chunksUsed: $this->chunksUsed,
                audioDurationSeconds: round($estimatedDuration, 1),
            ));

            Log::info('SynthesizeVoiceNoteJob: Complete', [
                'message_id' => $personaMsg->id,
                'audio_path' => $audioPath,
                'audio_bytes' => strlen($audioBytes),
                'estimated_duration' => $estimatedDuration,
                'tts_ms' => $ttsMs,
            ]);

        } catch (\Exception $e) {
            Log::error('SynthesizeVoiceNoteJob: TTS synthesis failed', [
                'error' => $e->getMessage(),
                'voice_id' => $this->voiceId,
            ]);

            // Graceful fallback: deliver text response if TTS fails
            $this->fallbackToTextOnly('Voice synthesis is temporarily unavailable — showing text response instead');
        }
    }

    /**
     * Graceful fallback: save text-only response and broadcast it.
     * Used when ElevenLabs returns 429/5xx or is unavailable.
     */
    private function fallbackToTextOnly(string $bannerMessage): void
    {
        $personaMsg = ConversationMessage::create([
            'conversation_id' => $this->conversationId,
            'role' => 'persona',
            'message_type' => 'voice_note',
            'content' => $this->responseText,
            'confidence_score' => $this->confidenceScore,
            'chunks_used' => $this->chunksUsed,
            'retrieved_chunk_ids' => $this->chunkIds,
        ]);

        event(new VoiceResponseReady(
            conversationId: $this->conversationId,
            messageId: $personaMsg->id,
            audioUrl: '',  // Empty = text-only fallback
            content: $this->responseText,
            confidenceScore: $this->confidenceScore,
            chunksUsed: $this->chunksUsed,
        ));

        // Also broadcast the degradation notice
        event(new VoiceNoteError(
            conversationId: $this->conversationId,
            errorMessage: $bannerMessage,
            errorType: 'tts_unavailable',
        ));
    }
}
