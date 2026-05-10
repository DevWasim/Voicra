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
        $this->onQueue('synthesis');
    }

    public function handle(VoiceCloneService $voiceService): void
    {
        Log::info("SynthesizeVoiceJob: Starting", ['message_id' => $this->message->id]);

        try {
            // Synthesize audio via ElevenLabs
            $audioBytes = $voiceService->synthesize($this->voiceId, $this->text);

            // Store in Minio
            $path = "audio/conversations/{$this->message->conversation_id}/" . Str::uuid() . '.mp3';
            Storage::disk('s3')->put($path, $audioBytes, 'private');

            // Update message with audio path
            $this->message->update(['audio_path' => $path]);

            // Dispatch event for instant playback on the frontend
            $signedUrl = Storage::disk('s3')->temporaryUrl($path, now()->addMinutes(30));
            event(new \App\Events\VoiceResponseReady(
                $this->message->conversation_id,
                $this->message->id,
                $signedUrl,
                $this->text,
                $this->message->confidence_score ?? 0.0,
                $this->message->chunks_used ?? 0,
                0 // audioDurationSeconds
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
            // Don't re-throw — audio is optional, text response already delivered
        }
    }
}
