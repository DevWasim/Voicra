<?php

namespace App\Jobs;

use App\Events\VoiceNoteError;
use App\Events\VoiceResponseReady;
use App\Models\ApiUsageLog;
use App\Models\ConversationMessage;
use App\Models\Persona;
use App\Services\PersonaRAGService;
use App\Services\WhisperService;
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
        $this->onQueue('voice-notes');
    }

    public function handle(
        WhisperService $whisper,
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
            $transcription = $whisper->transcribe($tempPath, 'voice_note.webm');
            $whisperMs = (int) ((microtime(true) - $whisperStart) * 1000);

            // Log Whisper API usage
            ApiUsageLog::create([
                'user_id' => $this->userId,
                'persona_id' => $this->personaId,
                'conversation_id' => $this->conversationId,
                'service' => 'whisper',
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

            if (empty($text) || $confidence < 0.65) {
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
                if (!empty($text)) {
                    ConversationMessage::where('id', $this->userMessageId)
                        ->update(['content' => "[Voice Note — unclear] {$text}"]);
                }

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
            if ($persona->hasVoice()) {
                SynthesizeVoiceNoteJob::dispatchSync(
                    responseText: $result['content'],
                    voiceId: $persona->eleven_voice_id,
                    conversationId: $this->conversationId,
                    personaId: $this->personaId,
                    userId: $this->userId,
                    confidenceScore: $result['confidence_score'],
                    chunksUsed: $result['chunks_used'],
                    chunkIds: $result['chunk_ids'],
                );
            } else {
                // No voice cloned — save text-only response
                $personaMsg = ConversationMessage::create([
                    'conversation_id' => $this->conversationId,
                    'role' => 'persona',
                    'message_type' => 'voice_note',
                    'content' => $result['content'],
                    'confidence_score' => $result['confidence_score'],
                    'chunks_used' => $result['chunks_used'],
                    'retrieved_chunk_ids' => $result['chunk_ids'],
                ]);

                event(new VoiceResponseReady(
                    conversationId: $this->conversationId,
                    messageId: $personaMsg->id,
                    audioUrl: '',
                    content: $result['content'],
                    confidenceScore: $result['confidence_score'],
                    chunksUsed: $result['chunks_used'],
                ));
            }

            // ─── Step 6: Clean up temporary voice input ─────────────
            $this->cleanupMinioFile();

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
