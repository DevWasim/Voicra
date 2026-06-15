<?php

namespace App\Jobs;

use App\Models\ConversationMessage;
use App\Services\VoiceCloneService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SynthesizeVoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 120;

    public function __construct(
        private ConversationMessage $message,
        private string $voiceId,
        private string $text
    ) {
        $this->onConnection('redis')->onQueue('synthesis');
    }

    public function handle(VoiceCloneService $voiceService): void
    {
        Log::info("SynthesizeVoiceJob: Starting", ['message_id' => $this->message->id]);

        try {
            $settings = app(\App\Services\Admin\SettingStore::class);
            $isMockMode = $settings->get('api', 'elevenlabs_mock_mode', false);

            if ($isMockMode) {
                $sampleRate = 22050;
                $duration = max(2, (int) ceil(strlen($this->text) / 15));
                $duration = min($duration, 10);
                $numSamples = $sampleRate * $duration;
                $pcmData = '';
                for ($i = 0; $i < $numSamples; $i++) {
                    $t = $i / $sampleRate;
                    $envelope = min(1.0, $t * 4) * max(0, 1 - ($t / $duration));
                    $sample = (int)(3000 * $envelope * (
                        sin(2 * M_PI * 440 * $t) * 0.5 +
                        sin(2 * M_PI * 554 * $t) * 0.3 +
                        sin(2 * M_PI * 659 * $t) * 0.2
                    ));
                    $sample = max(-32768, min(32767, $sample));
                    $pcmData .= pack('v', $sample & 0xFFFF);
                }
                $dataSize = strlen($pcmData);
                $wavHeader = pack('A4VA4', 'RIFF', 36 + $dataSize, 'WAVE');
                $wavHeader .= pack('A4VvvVVvv', 'fmt ', 16, 1, 1, $sampleRate, $sampleRate * 2, 2, 16);
                $wavHeader .= pack('A4V', 'data', $dataSize);
                $audioBytes = $wavHeader . $pcmData;
            } else {
                // Synthesize audio via ElevenLabs
                $audioBytes = $voiceService->synthesize($this->voiceId, $this->text);
            }

            // Store in Minio
            $path = "audio/conversations/{$this->message->conversation_id}/" . Str::uuid() . '.wav';
            Storage::disk('s3')->put($path, $audioBytes, 'private');

            // Estimate audio duration
            $estimatedDuration = max(1, strlen($this->text) / 15);

            // Update message with audio path and duration
            $this->message->update([
                'audio_path' => $path,
                'audio_duration_seconds' => round($estimatedDuration, 1),
            ]);

            // Dispatch event for instant playback on the frontend
            $signedUrl = Storage::disk('s3')->temporaryUrl($path, now()->addMinutes(30));
            event(new \App\Events\VoiceResponseReady(
                $this->message->conversation_id,
                $this->message->id,
                $signedUrl,
                $this->text,
                $this->message->confidence_score ?? 0.0,
                $this->message->chunks_used ?? 0,
                round($estimatedDuration, 1) // audioDurationSeconds
            ));

            Log::info("SynthesizeVoiceJob: Complete", [
                'message_id' => $this->message->id,
                'audio_path' => $path,
                'bytes' => strlen($audioBytes),
            ]);
        } catch (\Exception $e) {
            Log::error("SynthesizeVoiceJob: Failed", [
                'message_id' => $this->message->id,
                'error' => $e->getMessage(),
            ]);

            $this->message->update(['audio_path' => 'error']);
            
            // Broadcast failure so UI stops loading
            event(new \App\Events\VoiceNoteError(
                $this->message->conversation_id,
                'Voice synthesis is temporarily unavailable.',
                'tts_unavailable'
            ));
        }
    }

    /**
     * Called by the queue when the job exhausts retries, times out, or throws
     * fatally. Without this, a crashed job never broadcasts a terminal event
     * and the chat UI is stuck on "Processing..." forever. Always release it.
     */
    public function failed(\Throwable $e): void
    {
        Log::error('SynthesizeVoiceJob: permanently failed', [
            'message_id' => $this->message->id,
            'error' => $e->getMessage(),
        ]);

        try {
            $this->message->update(['audio_path' => 'error']);
        } catch (\Throwable $ignored) {
            // message may be gone; still broadcast the terminal signal below
        }

        event(new \App\Events\VoiceNoteError(
            $this->message->conversation_id,
            'Voice synthesis is temporarily unavailable.',
            'tts_unavailable'
        ));
    }
}
