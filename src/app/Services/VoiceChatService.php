<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Persona;
use App\Services\Contracts\TranscriptionService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * VoiceChatService
 *
 * Single, SYNCHRONOUS orchestrator for a conversation turn. It runs the whole
 * pipeline in-process so the cloned-voice reply is produced during the request
 * and does NOT depend on Horizon, Redis queues or websocket broadcasting:
 *
 *   1. Transcribe the user's audio via ElevenLabs Scribe (TranscriptionService).
 *   2. Generate the persona reply text via PersonaRAGService.
 *   3. Synthesize the reply in the persona's CLONED voice via ElevenLabs TTS
 *      (VoiceCloneService::synthesize using persona->eleven_voice_id).
 *   4. Store the audio on S3/Minio and return the persisted persona message
 *      plus a browser-playable /audio-stream proxy URL.
 *
 * It never substitutes a stock/default voice: if the persona has no cloned
 * voice the reply is returned as text only.
 */
class VoiceChatService
{
    public function __construct(
        private TranscriptionService $transcriber,
        private PersonaRAGService $rag,
        private VoiceCloneService $voice,
    ) {}

    /**
     * Process a recorded user message and return the persona's reply.
     *
     * @param  string|null $userAudioPath  S3 key of the user's recording (optional).
     * @param  string|null $userText       Pre-supplied text (used if no audio).
     * @return array{user_message: ConversationMessage, persona_message: ConversationMessage, audio_url: ?string}
     */
    public function handleTurn(
        Conversation $conversation,
        ?string $userAudioPath = null,
        ?string $userText = null,
    ): array {
        $persona = $conversation->persona;

        // ── 1. Transcribe the user's audio (so the persona replies to what was said).
        $userContent = $userText;
        if ($userAudioPath) {
            $transcript = $this->transcribe($userAudioPath);
            if ($transcript !== null && trim($transcript) !== '') {
                $userContent = $transcript;
            }
        }
        $userContent = trim((string) $userContent) !== '' ? $userContent : 'Voice note';

        $userMessage = ConversationMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'message_type' => $userAudioPath ? 'voice_note' : 'text',
            'content' => $userContent,
            'audio_path' => $userAudioPath ?: null,
            'is_read' => true,
        ]);

        // ── 2. Generate the reply text via the RAG engine.
        $history = $conversation->messages()
            ->orderBy('created_at', 'asc')
            ->take(20)
            ->get()
            ->map(fn ($m) => [
                'role' => $m->role === 'user' ? 'user' : 'persona',
                'content' => $m->content,
            ])
            ->toArray();

        $result = $this->rag->generateResponse($persona, $userContent, $history);
        $replyText = $result['content'] ?? 'I am here with you.';

        $personaMessage = ConversationMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'persona',
            'message_type' => 'voice_note',
            'content' => $replyText,
            'confidence_score' => $result['confidence_score'] ?? null,
            'chunks_used' => $result['chunks_used'] ?? 0,
            'retrieved_chunk_ids' => $result['chunk_ids'] ?? [],
            'is_read' => false,
        ]);

        $conversation->increment('message_count', 2);

        // ── 3. Synthesize the reply in the CLONED voice (ElevenLabs). Never stock.
        $audioUrl = null;
        if ($persona && $persona->hasVoice()) {
            $audioUrl = $this->synthesizeReply($conversation, $personaMessage, $persona, $replyText);
        }

        return [
            'user_message' => $userMessage,
            'persona_message' => $personaMessage->fresh(),
            'audio_url' => $audioUrl,
        ];
    }

    /**
     * Synthesize the persona reply with the cloned ElevenLabs voice and store it.
     * Returns a browser-playable proxy URL, or null on failure (text-only).
     */
    private function synthesizeReply(
        Conversation $conversation,
        ConversationMessage $personaMessage,
        Persona $persona,
        string $replyText,
    ): ?string {
        try {
            $emotion = $this->voice->detectEmotionalContext($replyText);
            $audioBytes = $this->voice->synthesize($persona->eleven_voice_id, $replyText, $emotion);

            if ($audioBytes === '' ) {
                throw new \RuntimeException('ElevenLabs returned empty audio');
            }

            $path = "audio/conversations/{$conversation->id}/" . Str::uuid()->toString() . '.mp3';
            Storage::disk('s3')->put($path, $audioBytes, 'private');

            $estimatedDuration = max(1, strlen($replyText) / 15);
            $personaMessage->update([
                'audio_path' => $path,
                'audio_duration_seconds' => round($estimatedDuration, 1),
            ]);

            return url("/audio-stream/{$personaMessage->id}");
        } catch (\Throwable $e) {
            Log::error('VoiceChatService: cloned-voice synthesis failed', [
                'persona_id' => $persona->id,
                'message_id' => $personaMessage->id,
                'error' => $e->getMessage(),
            ]);
            // Leave the written reply in place; mark audio so the UI shows text only.
            $personaMessage->update(['audio_path' => 'error']);
            return null;
        }
    }

    /**
     * Transcribe a stored recording via the active transcription driver
     * (ElevenLabs Scribe by default). Returns null on failure.
     */
    private function transcribe(string $audioPath): ?string
    {
        $tmp = null;
        try {
            $audio = Storage::disk('s3')->get($audioPath);
            if (! $audio) {
                return null;
            }

            $ext = pathinfo($audioPath, PATHINFO_EXTENSION) ?: 'webm';
            $tmp = tempnam(sys_get_temp_dir(), 'voicra_in_');
            file_put_contents($tmp, $audio);

            $transcription = $this->transcriber->transcribe($tmp, 'voice-note.' . $ext);

            return $transcription['text'] ?? null;
        } catch (\Throwable $e) {
            Log::warning('VoiceChatService: transcription failed', [
                'audio_path' => $audioPath,
                'error' => $e->getMessage(),
            ]);
            return null;
        } finally {
            if ($tmp && is_file($tmp)) {
                @unlink($tmp);
            }
        }
    }
}
