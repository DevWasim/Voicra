<?php

namespace App\Jobs;

use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Persona;
use App\Services\PersonaRAGService;
use App\Services\VoiceCloneService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * GeneratePersonaReplyJob
 *
 * Runs the ENTIRE persona reply pipeline off the web request so the chat UI
 * returns instantly:
 *   1. RAG text generation (embedding + retrieval + LLM)
 *   2. Persist the persona message
 *   3. Synthesize the ElevenLabs cloned voice and store it
 *   4. Broadcast VoiceResponseReady so the browser auto-plays the reply
 *
 * On any failure it broadcasts VoiceNoteError so the UI never hangs.
 */
class GeneratePersonaReplyJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 180;

    public function __construct(
        private string $conversationId,
        private string $personaId,
        private string $userMessage,
        private array $history = [],
    ) {
        $this->onConnection('redis')->onQueue('synthesis');
    }

    public function handle(PersonaRAGService $rag, VoiceCloneService $voice): void
    {
        $conversation = Conversation::find($this->conversationId);
        $persona = Persona::find($this->personaId);

        if (! $conversation || ! $persona) {
            Log::warning('GeneratePersonaReplyJob: missing conversation/persona', [
                'conversation_id' => $this->conversationId,
                'persona_id' => $this->personaId,
            ]);
            return;
        }

        // 1. Generate the reply text (embedding + retrieval + LLM).
        $result = $rag->generateResponse($persona, $this->userMessage, $this->history);

        // 2. Persist the persona message immediately so it shows on the next poll
        //    even if voice synthesis later fails.
        $personaMsg = ConversationMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'persona',
            'message_type' => 'voice_note',
            'content' => $result['content'],
            'confidence_score' => $result['confidence_score'],
            'chunks_used' => $result['chunks_used'],
            'retrieved_chunk_ids' => $result['chunk_ids'],
        ]);

        $conversation->increment('message_count', 2);

        // 3. No cloned voice -> deliver text-only (never use a stock voice).
        if (! $persona->hasVoice()) {
            event(new \App\Events\VoiceResponseReady(
                $conversation->id,
                $personaMsg->id,
                '',
                $result['content'],
                $result['confidence_score'] ?? 0.0,
                $result['chunks_used'] ?? 0,
                null
            ));
            return;
        }

        // 4. Synthesize ElevenLabs cloned voice + store, then broadcast for playback.
        try {
            $emotion = $voice->detectEmotionalContext($result['content']);
            $audioBytes = $voice->synthesize($persona->eleven_voice_id, $result['content'], $emotion);

            $path = "audio/conversations/{$conversation->id}/" . Str::uuid() . '.mp3';
            Storage::disk('s3')->put($path, $audioBytes, 'private');

            $estimatedDuration = max(1, strlen($result['content']) / 15);
            $personaMsg->update([
                'audio_path' => $path,
                'audio_duration_seconds' => round($estimatedDuration, 1),
            ]);

            $signedUrl = Storage::disk('s3')->temporaryUrl($path, now()->addMinutes(30));

            event(new \App\Events\VoiceResponseReady(
                $conversation->id,
                $personaMsg->id,
                $signedUrl,
                $result['content'],
                $result['confidence_score'] ?? 0.0,
                $result['chunks_used'] ?? 0,
                round($estimatedDuration, 1)
            ));
        } catch (\Throwable $e) {
            Log::error('GeneratePersonaReplyJob: synthesis failed', [
                'message_id' => $personaMsg->id,
                'error' => $e->getMessage(),
            ]);
            $personaMsg->update(['audio_path' => 'error']);
            event(new \App\Events\VoiceNoteError(
                $conversation->id,
                'Voice playback is temporarily unavailable — the written reply is shown.',
                'tts_unavailable'
            ));
        }
    }

    /**
     * Guarantee the UI is released even on a fatal/timed-out job.
     */
    public function failed(\Throwable $e): void
    {
        Log::error('GeneratePersonaReplyJob: permanently failed', [
            'conversation_id' => $this->conversationId,
            'error' => $e->getMessage(),
        ]);

        event(new \App\Events\VoiceNoteError(
            $this->conversationId,
            'That took longer than expected — please try again.',
            'reply_failed'
        ));
    }
}
