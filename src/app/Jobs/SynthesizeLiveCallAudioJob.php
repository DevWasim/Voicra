<?php

namespace App\Jobs;

use App\Events\AiAudioChunk;
use App\Events\CallStatusChanged;
use App\Models\ApiUsageLog;
use App\Services\ApiKeyResolver;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SynthesizeLiveCallAudioJob
 *
 * Streams raw PCM 16kHz audio from ElevenLabs directly to the client via WebSockets.
 * This ensures the absolute lowest latency for Live Call mode.
 */
class SynthesizeLiveCallAudioJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1; // Real-time streaming, no point in retrying later
    public int $timeout = 120;

    public function __construct(
        private string $responseText,
        private string $voiceId,
        private string $conversationId,
        private string $personaId,
        private int $userId,
    ) {
        $this->onQueue('synthesis');
    }

    public function handle(): void
    {
        Log::info('SynthesizeLiveCallAudioJob: Starting TTS stream', [
            'voice_id' => $this->voiceId,
            'text_length' => strlen($this->responseText),
        ]);

        $apiKey = app(ApiKeyResolver::class)->elevenlabsKey();
        $settings = app(\App\Services\Admin\SettingStore::class);
        $isMockMode = $settings->get('api', 'elevenlabs_mock_mode', false);

        if (!$isMockMode && (!$apiKey || str_contains($apiKey, 'your-elevenlabs'))) {
            Log::warning('SynthesizeLiveCallAudioJob: No ElevenLabs API key');
            $this->fallback();
            return;
        }

        $ttsStart = microtime(true);

        try {
            if ($isMockMode) {
                // Generate 1 second of silent 16kHz 16-bit PCM audio (32,000 bytes of zeros)
                $mockPcm = str_repeat("\0", 32000);
                event(new AiAudioChunk(
                    userId: $this->userId,
                    personaId: $this->personaId,
                    audioBase64: base64_encode($mockPcm),
                    chunkIndex: 0,
                    isFinal: true,
                    durationMs: 1000
                ));
                sleep(1); // Simulate network/generation latency
                Log::info('SynthesizeLiveCallAudioJob: Mock mode enabled. Returning silent PCM.');
                return;
            }

            $response = Http::withHeaders([
                'xi-api-key' => $apiKey,
                'Content-Type' => 'application/json',
                'Accept' => 'audio/pcm',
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
                'output_format' => 'pcm_16000',
            ]);

            if ($response->failed()) {
                Log::warning('SynthesizeLiveCallAudioJob: ElevenLabs API error', [
                    'status' => $response->status(),
                    'body' => $response->body()
                ]);
                $this->fallback();
                return;
            }

            $body = $response->getBody();
            $chunkIndex = 0;
            $buffer = '';
            
            // Web Audio API pcm_16000 uses 32,000 bytes per second (16kHz * 16-bit)
            // Let's broadcast chunks of 16,000 bytes (~500ms of audio) to reduce WS spam
            $bytesPerChunk = 16000;

            while (!$body->eof()) {
                $buffer .= $body->read(4096);
                
                if (strlen($buffer) >= $bytesPerChunk) {
                    $durationMs = (int)((strlen($buffer) / 32000) * 1000);
                    event(new AiAudioChunk(
                        userId: $this->userId,
                        personaId: $this->personaId,
                        audioBase64: base64_encode($buffer),
                        chunkIndex: $chunkIndex++,
                        isFinal: false,
                        durationMs: $durationMs
                    ));
                    $buffer = '';
                }
            }

            // Flush remaining buffer
            if (strlen($buffer) > 0) {
                $durationMs = (int)((strlen($buffer) / 32000) * 1000);
                event(new AiAudioChunk(
                    userId: $this->userId,
                    personaId: $this->personaId,
                    audioBase64: base64_encode($buffer),
                    chunkIndex: $chunkIndex++,
                    isFinal: true,
                    durationMs: $durationMs
                ));
            } else {
                // Send empty final chunk just to terminate
                event(new AiAudioChunk(
                    userId: $this->userId,
                    personaId: $this->personaId,
                    audioBase64: '',
                    chunkIndex: $chunkIndex++,
                    isFinal: true,
                    durationMs: 0
                ));
            }

            $ttsMs = (int) ((microtime(true) - $ttsStart) * 1000);

            // Log API Usage
            ApiUsageLog::create([
                'user_id' => $this->userId,
                'persona_id' => $this->personaId,
                'conversation_id' => $this->conversationId,
                'service' => 'elevenlabs',
                'operation' => 'tts_live_call',
                'characters_synthesized' => strlen($this->responseText),
                'api_response_time_ms' => $ttsMs,
                'created_at' => now(),
            ]);

            // Signal that AI is done speaking and is listening again
            // We wait a tiny bit to let the frontend finish queuing
            // Wait, the frontend handles LISTENING state automatically when chunks finish
            // But we can dispatch it to be safe. Actually, the frontend does:
            // "if (this.scheduledSourceNodes.length === 0 && isFinal) { this.onAiTurnComplete(); }"
            // And onAiTurnComplete sets state to LISTENING. So no need to dispatch it here.

        } catch (\Exception $e) {
            Log::error('SynthesizeLiveCallAudioJob: Streaming failed', [
                'error' => $e->getMessage(),
            ]);
            $this->fallback();
        }
    }

    private function fallback(): void
    {
        // For free tier or errors, we don't have audio to send.
        // We must transition the client back to LISTENING so it doesn't hang.
        event(new CallStatusChanged(
            userId: $this->userId,
            personaId: $this->personaId,
            status: 'LISTENING'
        ));
    }

    /**
     * Called by the queue when the job exhausts retries, times out, or throws
     * fatally. Guarantees the live-call UI is moved out of PROCESSING/GENERATING
     * back to LISTENING so it can never hang on a dropped/failed synthesis job.
     */
    public function failed(\Throwable $e): void
    {
        Log::error('SynthesizeLiveCallAudioJob: permanently failed', [
            'voice_id' => $this->voiceId,
            'error' => $e->getMessage(),
        ]);

        event(new CallStatusChanged(
            userId: $this->userId,
            personaId: $this->personaId,
            status: 'LISTENING'
        ));
    }
}
