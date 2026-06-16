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
    /**
     * Human-readable reason the last synthesis failed (null when it succeeded).
     * Surfaced to the UI so cloned-voice failures are diagnosable.
     */
    private ?string $lastVoiceError = null;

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
        $this->lastVoiceError = null;
        if ($persona && $persona->hasVoice()) {
            $audioUrl = $this->synthesizeReply($conversation, $personaMessage, $persona, $replyText);
        }

        return [
            'user_message' => $userMessage,
            'persona_message' => $personaMessage->fresh(),
            'audio_url' => $audioUrl,
            'voice_error' => $this->lastVoiceError,
        ];
    }

    /**
     * Respond to an ALREADY-PERSISTED user message. Used by ConversationChat,
     * which creates the user message itself (with the uploaded recording) and
     * then needs the synchronous reply.
     *
     * When $userAudioPath is given and the user message still holds a
     * placeholder transcript, the audio is transcribed and the user message is
     * updated in place before generating the reply.
     *
     * @return array{persona_message: ConversationMessage, audio_url: ?string, transcript: string}
     */
    public function respondToUserMessage(
        Conversation $conversation,
        ConversationMessage $userMessage,
        ?string $userAudioPath = null,
    ): array {
        $persona = $conversation->persona;

        // Resolve the text the persona must respond to.
        $userContent = (string) $userMessage->content;
        $isPlaceholder = $userContent === '' || str_contains($userContent, 'transcribing');

        if ($userAudioPath && $isPlaceholder) {
            $transcript = $this->transcribe($userAudioPath);
            if ($transcript !== null && trim($transcript) !== '') {
                $userContent = $transcript;
                $userMessage->update(['content' => $userContent]);
            }
        }
        $userContent = trim($userContent) !== '' && ! $isPlaceholder
            ? $userContent
            : (trim($userContent) !== '' ? $userContent : 'Voice note');

        return $this->generateAndSynthesize($conversation, $persona, $userContent, $userMessage->id);
    }

    /**
     * Generate the persona reply for plain text (no user audio) and synthesize
     * the cloned voice synchronously. Used by the text + web-speech paths.
     *
     * @return array{persona_message: ConversationMessage, audio_url: ?string, transcript: string}
     */
    public function respondToText(
        Conversation $conversation,
        string $userContent,
        ?string $excludeMessageId = null,
    ): array {
        return $this->generateAndSynthesize(
            $conversation,
            $conversation->persona,
            $userContent,
            $excludeMessageId,
        );
    }

    /**
     * Shared: build history, generate the RAG reply, persist it and synthesize
     * the cloned voice in-process.
     *
     * @return array{persona_message: ConversationMessage, audio_url: ?string, transcript: string}
     */
    private function generateAndSynthesize(
        Conversation $conversation,
        ?Persona $persona,
        string $userContent,
        ?string $excludeMessageId = null,
    ): array {
        $history = $conversation->messages()
            ->when($excludeMessageId, fn ($q) => $q->where('id', '!=', $excludeMessageId))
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

        $audioUrl = null;
        $this->lastVoiceError = null;

        // Self-heal: if this persona has usable audio samples but no cloned voice
        // yet (e.g. the queued CloneVoiceJob never ran because no worker was up),
        // clone it synchronously now so the reply can speak in the cloned voice.
        if ($persona && ! $persona->hasVoice()) {
            $this->ensureClonedVoice($persona);
            $persona->refresh();
        }

        if ($persona && $persona->hasVoice()) {
            $audioUrl = $this->synthesizeReply($conversation, $personaMessage, $persona, $replyText);
        }

        return [
            'persona_message' => $personaMessage->fresh(),
            'audio_url' => $audioUrl,
            'transcript' => $userContent,
            'voice_error' => $this->lastVoiceError,
        ];
    }

    /**
     * Lazily clone the persona's voice in-process if it has usable audio samples
     * but no eleven_voice_id yet. Best-effort and idempotent; failures are
     * logged and surfaced via lastVoiceError without aborting the text reply.
     */
    private function ensureClonedVoice(Persona $persona): void
    {
        $samples = $persona->audioSamples()->where('status', '!=', 'failed')->get();
        if ($samples->isEmpty()) {
            return;
        }

        $preprocessor = app(\App\Services\AudioPreprocessorService::class);
        $tempFiles = [];

        try {
            $preparedPaths = [];
            foreach ($samples as $sample) {
                $contents = Storage::disk('s3')->get($sample->storage_path);
                if ($contents === null) {
                    continue;
                }
                $ext = pathinfo($sample->storage_path, PATHINFO_EXTENSION) ?: 'mp3';
                $tmp = sys_get_temp_dir() . '/voicra_clone_' . Str::uuid()->toString() . '.' . $ext;
                file_put_contents($tmp, $contents);
                $tempFiles[] = $tmp;
                $preparedPaths[] = $preprocessor->process($tmp, $persona->id);
            }

            if (empty($preparedPaths)) {
                return;
            }

            $voiceId = $this->voice->cloneVoiceFromLocalFiles($persona, $preparedPaths);
            $persona->update([
                'voice_status' => Persona::VOICE_READY_BASIC,
                'clone_progress' => 100,
            ]);

            Log::channel('voice_pipeline')->info('VoiceChatService: lazy clone success', [
                'persona_id' => $persona->id,
                'voice_id' => $voiceId,
            ]);
        } catch (\Throwable $e) {
            Log::error('VoiceChatService: lazy clone failed', [
                'persona_id' => $persona->id,
                'error' => $e->getMessage(),
            ]);
            $this->lastVoiceError = 'Could not build the cloned voice: ' . $this->friendlyVoiceError($e->getMessage());
        } finally {
            foreach ($tempFiles as $tmp) {
                if (is_file($tmp)) {
                    @unlink($tmp);
                }
            }
            $preprocessor->cleanup($persona->id);
        }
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

            $path = "audio/conversations/{$conversation->id}/" . Str::uuid()->toString() . '.mp3';
            Storage::disk('s3')->put($path, $audioBytes, 'private');

            $estimatedDuration = max(1, strlen($replyText) / 15);
            $personaMessage->update([
                'audio_path' => $path,
                'audio_duration_seconds' => round($estimatedDuration, 1),
            ]);

            // Clear any stale error so the poll won't show a previous failure.
            \Illuminate\Support\Facades\Cache::forget('voice_error:' . $conversation->id);

            return url("/audio-stream/{$personaMessage->id}");
        } catch (\Throwable $e) {
            Log::error('VoiceChatService: cloned-voice synthesis failed', [
                'persona_id' => $persona->id,
                'voice_id' => $persona->eleven_voice_id,
                'message_id' => $personaMessage->id,
                'error' => $e->getMessage(),
            ]);
            $this->lastVoiceError = $this->friendlyVoiceError($e->getMessage());
            // Persist the specific reason for ~5 min so the wire:poll safety net
            // (checkAudio) shows it instead of a generic message.
            \Illuminate\Support\Facades\Cache::put(
                'voice_error:' . $conversation->id,
                $this->lastVoiceError,
                now()->addMinutes(5)
            );
            // Leave the written reply in place; mark audio so the UI shows text only.
            $personaMessage->update(['audio_path' => 'error']);
            return null;
        }
    }

    /**
     * Translate a raw ElevenLabs error into an actionable banner message.
     */
    private function friendlyVoiceError(string $raw): string
    {
        $r = strtolower($raw);

        if (str_contains($r, 'voice_not_found') || str_contains($r, '"status":404') || str_contains($r, 'a voice for the voice_id')) {
            return 'The cloned voice no longer exists on this ElevenLabs account (it was likely created with a different API key). Re-clone the memorial voice.';
        }
        if (str_contains($r, 'invalid_api_key') || str_contains($r, 'unauthorized') || str_contains($r, '401')) {
            return 'The ElevenLabs API key is invalid or unauthorized. Check the key in the admin API Vault / .env.';
        }
        if (str_contains($r, 'quota') || str_contains($r, '429') || str_contains($r, 'payment') || str_contains($r, '402')) {
            return 'The ElevenLabs account has hit its quota or billing limit. Upgrade or top up the ElevenLabs plan.';
        }
        if (str_contains($r, 'empty audio')) {
            return 'ElevenLabs returned no audio for this reply. Please try again.';
        }

        return 'Voice playback is temporarily unavailable — the written reply is shown above.';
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
