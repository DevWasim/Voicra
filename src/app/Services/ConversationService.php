<?php

namespace App\Services;

use App\Jobs\SynthesizeVoiceJob;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Services\Contracts\TranscriptionService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * ConversationService
 *
 * Synchronous turn handler used by the Conversations screen. It transcribes the
 * user's audio (when provided), generates the persona reply via the RAG engine,
 * and synthesizes the reply in the persona's CLONED voice
 * (persona->eleven_voice_id). It never falls back to a stock/default voice: if
 * the persona has no cloned voice the reply is delivered as text only.
 */
class ConversationService
{
    public function __construct(
        private PersonaRAGService $rag,
    ) {}

    public function processUserMessage(
        Conversation $conversation,
        ?string $userTextContent = null,
        ?string $userAudioPath = null,
        ?int $userAudioDuration = null
    ): ConversationMessage {
        $persona = $conversation->persona;

        // 1. Transcribe the user's audio so the persona responds to what was
        //    actually said (instead of a placeholder string).
        $userContent = $userTextContent;
        if ($userAudioPath) {
            $transcript = $this->transcribeUserAudio($userAudioPath);
            if ($transcript !== null && trim($transcript) !== '') {
                $userContent = $transcript;
            }
        }
        $userContent = $userContent ?: 'Voice note';

        ConversationMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'message_type' => $userAudioPath ? 'voice_note' : 'text',
            'content' => $userContent,
            'audio_path' => $userAudioPath ?: null,
            'duration_seconds' => $userAudioDuration,
            'is_read' => true,
        ]);

        // 2. Generate the persona reply via RAG (embedding + retrieval + LLM).
        $history = $conversation->messages()
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(fn ($msg) => [
                'role' => $msg->role === 'user' ? 'user' : 'persona',
                'content' => $msg->content,
            ])
            ->toArray();

        $result = $this->rag->generateResponse($persona, $userContent, $history);

        $aiMessage = ConversationMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'persona',
            'message_type' => 'voice_note',
            'content' => $result['content'],
            'confidence_score' => $result['confidence_score'] ?? null,
            'chunks_used' => $result['chunks_used'] ?? 0,
            'retrieved_chunk_ids' => $result['chunk_ids'] ?? [],
            'is_read' => false,
        ]);

        // 3. Synthesize in the CLONED voice only. Never use a stock voice.
        if ($persona && $persona->hasVoice()) {
            SynthesizeVoiceJob::dispatch($aiMessage, $persona->eleven_voice_id, $result['content']);
        }

        return $aiMessage;
    }

    /**
     * Transcribe the user's stored audio via the configured transcription
     * service. Returns null on failure so the caller can fall back gracefully.
     */
    private function transcribeUserAudio(string $audioPath): ?string
    {
        try {
            $audio = Storage::disk('s3')->get($audioPath);
            if (! $audio) {
                return null;
            }

            $tmp = tempnam(sys_get_temp_dir(), 'voicra_user_');
            file_put_contents($tmp, $audio);

            $transcription = app(TranscriptionService::class)
                ->transcribe($tmp, basename($audioPath));

            @unlink($tmp);

            return $transcription['text'] ?? null;
        } catch (\Throwable $e) {
            Log::warning('ConversationService: user audio transcription failed', [
                'audio_path' => $audioPath,
                'error' => $e->getMessage(),
            ]);
            return null;
        }
    }
}
