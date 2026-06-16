<?php

namespace App\Jobs;

use App\Events\VoiceNoteError;
use App\Events\VoiceResponseReady;
use App\Models\ApiUsageLog;
use App\Models\ConversationMessage;
use App\Models\Persona;
use App\Services\Contracts\TranscriptionService;
use App\Services\PersonaRAGService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * ProcessVoiceNoteJob
 *
 * Handles the complete Voice Note Mode pipeline:
 * 1. Retrieve audio from Minio
 * 2. Transcribe via local Whisper container
 * 3. Validate transcription confidence
 * 4. Generate persona response via RAG + Claude
 * 5. Dispatch voice synthesis
 * 6. Clean up temporary files
 *
 * ┌─────────────────────────────────────────────────────────────────────┐
 * │ LATENCY BUDGET — Voice Note Mode (total: ~800ms – 2200ms)         │
 * │                                                                     │
 * │  Whisper transcription .................. 300 – 800ms               │
 * │  Claude streaming first token ........... 200 – 600ms               │
 * │  ElevenLabs Flash TTFB .................. 75 – 200ms                │
 * │  Minio upload + signed URL .............. 50 – 100ms                │
 * │  WebSocket event round-trip ............. 50 – 100ms                │
 * │                                                                     │
 * │  Total first-audio-byte ................. ~800 – 2200ms             │
 * └─────────────────────────────────────────────────────────────────────┘
 */
class ProcessVoiceNoteJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 180;

    public function __construct(
        private string $minioPath,
        private string $personaId,
        private string $conversationId,
        private int $userId,
        private string $userMessageId,
    ) {
        $this->onConnection('redis')->onQueue('voice-notes');
    }

    public function handle(
        TranscriptionService $transcriber,
        PersonaRAGService $ragService,
    ): void {
        Log::info('ProcessVoiceNoteJob: Starting voice note pipeline', [
            'minio_path' => $this->minioPath,
            'persona_id' => $this->personaId,
            'conversation_id' => $this->conversationId,
        ]);

        $startTime = microtime(true);

        try {
            // ─── Step 1: Retrieve audio from Minio ──────────────────
            $audioContent = Storage::disk('s3')->get($this->minioPath);
            if (!$audioContent) {
                throw new \RuntimeException("Voice note file not found at: {$this->minioPath}");
            }

            // ─── Step 2: Transcribe via Whisper ─────────────────────
            // Latency: 300 – 800ms for base.en model on typical 5–30s clips
            $tempPath = tempnam(sys_get_temp_dir(), 'voicra_vn_');
            file_put_contents($tempPath, $audioContent);

            $whisperStart = microtime(true);
            $transcription = $transcriber->transcribe($tempPath, 'voice_note.webm');
            $whisperMs = (int) ((microtime(true) - $whisperStart) * 1000);

            // Log transcription API usage under the active driver.
            $activeDriver = app(\App\Services\ApiKeyResolver::class)->transcriptionDriver();
            ApiUsageLog::create([
                'user_id' => $this->userId,
                'persona_id' => $this->personaId,
                'conversation_id' => $this->conversationId,
                'service' => $activeDriver,
                'operation' => 'transcribe',
                'audio_seconds' => $transcription['duration'] ?? 0,
                'api_response_time_ms' => $whisperMs,
                'created_at' => now(),
            ]);

            // Clean up temp file
            @unlink($tempPath);

            // ─── Step 3: Validate transcription confidence ──────────
            $text = $transcription['text'] ?? '';
            $confidence = $transcription['confidence'] ?? 0.0;

            Log::info('ProcessVoiceNoteJob: Whisper transcription complete', [
                'text_length' => strlen($text),
                'confidence' => $confidence,
                'whisper_ms' => $whisperMs,
            ]);

            // Only reject when we truly heard nothing. ElevenLabs Scribe returns
            // lower per-word confidence than Whisper, so a strict 0.65 gate was
            // discarding perfectly valid speech and leaving the chat with no
            // reply. Use a very low floor and otherwise proceed.
            $minConfidence = (float) config('voicra.voice_note.transcription_min_confidence', 0.35);

            if (empty(trim($text)) || ($confidence > 0 && $confidence < $minConfidence)) {
                Log::warning('ProcessVoiceNoteJob: Low confidence transcription', [
                    'confidence' => $confidence,
                    'text' => $text,
                ]);

                event(new VoiceNoteError(
                    conversationId: $this->conversationId,
                    errorMessage: "We couldn't clearly hear that — please try again in a quieter space",
                    errorType: 'transcription_failed',
                ));

                // Update user message with what we transcribed (even if low quality)
                ConversationMessage::where('id', $this->userMessageId)
                    ->update(['content' => !empty(trim($text)) ? "[unclear] {$text}" : 'Voice note — could not transcribe']);

                $this->cleanupMinioFile();
                return;
            }

            // Update the user message with the transcription
            ConversationMessage::where('id', $this->userMessageId)
                ->update(['content' => $text]);

            // ─── Step 4: Generate persona response via RAG ──────────
            // Latency: 200 – 600ms for Claude streaming first token
            $persona = Persona::findOrFail($this->personaId);

            // Build conversation history for context
            $history = ConversationMessage::where('conversation_id', $this->conversationId)
                ->where('id', '!=', $this->userMessageId)
                ->orderBy('created_at')
                ->take(10)
                ->get()
                ->map(fn($m) => [
                    'role' => $m->role,
                    'content' => $m->content,
                ])
                ->toArray();

            $claudeStart = microtime(true);
            $result = $ragService->generateResponse($persona, $text, $history);
            $claudeMs = (int) ((microtime(true) - $claudeStart) * 1000);

            // Log Claude API usage
            ApiUsageLog::create([
                'user_id' => $this->userId,
                'persona_id' => $this->personaId,
                'conversation_id' => $this->conversationId,
                'service' => 'claude',
                'operation' => 'chat',
                'input_tokens' => $result['input_tokens'] ?? 0,
                'output_tokens' => $result['output_tokens'] ?? 0,
                'api_response_time_ms' => $claudeMs,
                'created_at' => now(),
            ]);

            Log::info('ProcessVoiceNoteJob: RAG response generated', [
                'response_length' => strlen($result['content']),
                'confidence' => $result['confidence_score'],
                'chunks_used' => $result['chunks_used'],
                'claude_ms' => $claudeMs,
            ]);

            // ─── Step 5: Dispatch voice synthesis synchronously ─────
            // Using dispatchSync so the entire pipeline completes in one job
            // and the VoiceResponseReady event fires as soon as audio is ready.
            SynthesizeVoiceNoteJob::dispatchSync(
                responseText: $result['content'],
                voiceId: $persona->eleven_voice_id ?: 'pNInz6obpgDQGcFmaJgB', // Fallback to Adam
                conversationId: $this->conversationId,
                personaId: $this->personaId,
                userId: $this->userId,
                confidenceScore: $result['confidence_score'],
                chunksUsed: $result['chunks_used'],
                chunkIds: $result['chunk_ids'],
            );

            // Note: the uploaded voice note is intentionally NOT deleted here —
            // it is the user's own voice note and remains referenced by the user
            // message for playback in the chat.

            $totalMs = (int) ((microtime(true) - $startTime) * 1000);
            Log::info('ProcessVoiceNoteJob: Pipeline complete', [
                'total_ms' => $totalMs,
                'whisper_ms' => $whisperMs,
                'claude_ms' => $claudeMs,
            ]);

        } catch (\Exception $e) {
            Log::error('ProcessVoiceNoteJob: Pipeline failed', [
                'error' => $e->getMessage(),
                'minio_path' => $this->minioPath,
                'persona_id' => $this->personaId,
            ]);

            event(new VoiceNoteError(
                conversationId: $this->conversationId,
                errorMessage: 'Something went wrong processing your voice note — please try again',
                errorType: 'processing_failed',
            ));

            throw $e;
        }
    }

    /**
     * Guarantee the chat UI is released even on a fatal or timed-out job, so the
     * "Processing..." spinner can never hang indefinitely.
     */
    public function failed(\Throwable $e): void
    {
        Log::error('ProcessVoiceNoteJob: permanently failed', [
            'conversation_id' => $this->conversationId,
            'error' => $e->getMessage(),
        ]);

        event(new VoiceNoteError(
            conversationId: $this->conversationId,
            errorMessage: 'That took longer than expected — please try again.',
            errorType: 'processing_failed',
        ));
    }

    /**
     * Remove the temporary voice input file from Minio after processing.
     */
    private function cleanupMinioFile(): void
    {
        try {
            Storage::disk('s3')->delete($this->minioPath);
        } catch (\Exception $e) {
            Log::warning('ProcessVoiceNoteJob: Failed to cleanup Minio file', [
                'path' => $this->minioPath,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
