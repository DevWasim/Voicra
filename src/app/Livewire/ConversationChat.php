<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Persona;
use App\Services\PersonaRAGService;
use App\Services\SessionGuardService;
use App\Services\SubscriptionQuotaService;
use App\Services\CrisisInterventionService;
use App\Jobs\SynthesizeVoiceJob;
use App\Jobs\ProcessVoiceNoteJob;
use App\Models\AuditLog;
use Livewire\Component;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ConversationChat extends Component
{
    public Persona $persona;
    public ?Conversation $conversation = null;
    public string $messageInput = '';
    public array $messages = [];
    public bool $isTyping = false;
    public bool $showWarningBanner = true;
    public bool $showSessionLimit = false;
    public ?string $sessionLimitMessage = null;

    // Plan quota enforcement
    public bool $quotaBlocked = false;
    public ?string $quotaMessage = null;
    public ?int $quotaLimit = null;
    public ?array $griefNudge = null;
    public ?string $latestAudioUrl = null;

    // Voice Note Mode state
    public bool $isProcessingVoiceNote = false;
    public ?string $voiceNoteError = null;

    // Unix timestamp (seconds) after which a stuck "Processing..." state is
    // force-released by the poll, so the UI can never hang indefinitely even
    // when broadcasting is disabled or a synthesis job dies silently.
    public ?int $processingDeadline = null;
    private const PROCESSING_TIMEOUT_SECONDS = 45;
    public bool $showCrisisBanner = false;
    public ?array $crisisResources = null;

    // Mode Selection: text or voice
    public string $inputMode = 'text';

    public bool $isCloningVoice = false;
    
    public string $responseStyle = 'natural';

    public function mount(string $personaId): void
    {
        $this->persona = Persona::forUser(Auth::id())->ready()->findOrFail($personaId);
        $this->responseStyle = $this->persona->response_style ?? 'natural';
        $this->checkCloningStatus();

        // Start or resume conversation
        $this->conversation = Conversation::where('user_id', Auth::id())
            ->where('persona_id', $this->persona->id)
            ->active()
            ->latest()
            ->first();

        if (!$this->conversation) {
            // Enforce the plan's monthly conversation quota before starting a new session.
            $quota = app(SubscriptionQuotaService::class)->canStartConversation(Auth::user());
            if (!$quota['allowed']) {
                $this->quotaBlocked = true;
                $this->quotaLimit = $quota['limit'] ?? null;
                $this->quotaMessage = "You've reached your plan's limit of {$this->quotaLimit} conversations this month. Upgrade to keep talking.";
                return;
            }

            $sessionGuard = app(SessionGuardService::class);
            $guard = $sessionGuard->check(Auth::user());

            if ($guard['should_break']) {
                $this->showSessionLimit = true;
                $this->sessionLimitMessage = $guard['message'];
                return;
            }

            $sessionNumber = Conversation::where('user_id', Auth::id())
                    ->where('persona_id', $this->persona->id)->count() + 1;

            $this->conversation = Conversation::create([
                'user_id' => Auth::id(),
                'persona_id' => $this->persona->id,
                'started_at' => now(),
                'session_number' => $sessionNumber,
            ]);

            Auth::user()->increment('conversations_this_month');

            // Check grief nudge
            if ($guard['type'] === 'grief_nudge') {
                $this->griefNudge = [
                    'message' => $guard['message'],
                    'resources' => $sessionGuard->getGriefResources(),
                ];
            }
        }

        $this->loadMessages();
    }

    public function updateResponseStyle(string $style): void
    {
        if (!in_array($style, ['short', 'natural', 'detailed'])) return;
        
        if (Auth::user()->isPremium()) {
            $this->responseStyle = $style;
            $this->persona->update(['response_style' => $style]);
        }
    }

    public function checkCloningStatus(): void
    {
        $this->persona->refresh();
        if (empty($this->persona->eleven_voice_id)) {
            // Check if there are any audio samples that aren't failed
            $hasPendingSamples = $this->persona->audioSamples()->where('status', '!=', 'failed')->exists();
            $this->isCloningVoice = $hasPendingSamples;
        } else {
            $this->isCloningVoice = false;
        }
    }

    public function loadMessages(): void
    {
        if (!$this->conversation) return;

        $this->messages = $this->conversation->messages()
            ->orderBy('created_at')
            ->get()
            ->map(fn($m) => [
                'id' => $m->id,
                'role' => $m->role,
                'message_type' => $m->message_type ?? 'text',
                'content' => $m->content,
                'audio_path' => $m->audio_path,
                'audio_url' => $m->audio_path === 'error' ? '' : ($m->audio_path ? $this->getProxyAudioUrl($m) : null),
                'audio_duration_seconds' => $m->audio_duration_seconds,
                'confidence_score' => $m->confidence_score,
                'confidence_level' => $m->getConfidenceLevel(),
                'confidence_color' => $m->getConfidenceColor(),
                'chunks_used' => $m->chunks_used,
                'created_at' => $m->created_at->format('g:i A'),
            ])
            ->toArray();
    }

    /**
     * Open the in-dashboard upgrade/checkout modal from a blocked-limit prompt.
     */
    public function openUpgrade(): void
    {
        $this->dispatch('openBillingModal', slug: 'remembrance', period: 'monthly');
    }

    public function sendMessage(): void
    {
        if ($this->quotaBlocked) return;
        if (empty(trim($this->messageInput)) || !$this->conversation) return;

        $content = trim($this->messageInput);
        $this->messageInput = '';

        $crisisService = app(CrisisInterventionService::class);
        $crisisCheck = $crisisService->checkMessage($content);

        if ($crisisCheck['is_crisis']) {
            $this->showCrisisBanner = true;
            $this->crisisResources = $crisisCheck['resources'];
        }

        $this->isTyping = true;
        $this->processingDeadline = now()->timestamp + self::PROCESSING_TIMEOUT_SECONDS;

        // Save user message
        $userMsg = ConversationMessage::create([
            'conversation_id' => $this->conversation->id,
            'role' => 'user',
            'content' => $content,
        ]);

        $this->messages[] = [
            'id' => $userMsg->id,
            'role' => 'user',
            'message_type' => 'text',
            'content' => $content,
            'audio_path' => null,
            'audio_url' => null,
            'audio_duration_seconds' => null,
            'confidence_score' => null,
            'confidence_level' => null,
            'confidence_color' => null,
            'chunks_used' => null,
            'created_at' => now()->format('g:i A'),
        ];

        // Record session time
        app(SessionGuardService::class)->recordMinutes(Auth::user(), 1);

        // Generate response
        $ragService = app(PersonaRAGService::class);
        $history = collect($this->messages)->map(fn($m) => [
            'role' => $m['role'],
            'content' => $m['content'],
        ])->toArray();

        $result = $ragService->generateResponse($this->persona, $content, $history);

        // Save persona response
        $personaMsg = ConversationMessage::create([
            'conversation_id' => $this->conversation->id,
            'role' => 'persona',
            'content' => $result['content'],
            'confidence_score' => $result['confidence_score'],
            'chunks_used' => $result['chunks_used'],
            'retrieved_chunk_ids' => $result['chunk_ids'],
        ]);

        $this->messages[] = [
            'id' => $personaMsg->id,
            'role' => 'persona',
            'message_type' => 'text',
            'content' => $result['content'],
            'audio_path' => null,
            'audio_url' => null,
            'audio_duration_seconds' => null,
            'confidence_score' => $result['confidence_score'],
            'confidence_level' => $personaMsg->getConfidenceLevel(),
            'confidence_color' => $personaMsg->getConfidenceColor(),
            'chunks_used' => $result['chunks_used'],
            'created_at' => now()->format('g:i A'),
        ];

        $this->conversation->increment('message_count', 2);
        $this->isTyping = false;

        AuditLog::record('message_sent', Auth::id(), $this->persona->id, $this->conversation->id);

        $this->dispatch('message-received');
        $this->dispatch('scroll-to-bottom');
    }

    /**
     * Handle a voice note submission (either Base64 audio or plain text transcript).
     * When using Web Speech API, the frontend also sends the recorded audio blob
     * as base64 so the user's voice is preserved as a playable voice note.
     */
    public function handleVoiceText(?string $payload, float $confidence = 0.0, $personaId = 0, string $audioBase64 = ''): void
    {
        if (!$this->conversation) return;

        // Guard against null/empty payload from frontend race conditions
        if (empty($payload)) {
            $this->voiceNoteError = "Couldn't capture your voice — please try again";
            return;
        }

        $this->voiceNoteError = null;
        $this->isProcessingVoiceNote = true;
        $this->processingDeadline = now()->timestamp + self::PROCESSING_TIMEOUT_SECONDS;

        $engine = app(\App\Services\Admin\SettingStore::class)->get('api', 'transcription_engine', 'webspeech');

        if ($engine === 'whisper') {
            try {
                // ─── Decode Base64 ──────────────────────────────────────
                $parts = explode(',', $payload, 2);
                $binaryAudio = base64_decode($parts[1] ?? $parts[0]);

                if ($binaryAudio === false || empty($binaryAudio)) {
                    $this->voiceNoteError = 'Invalid audio data received';
                    $this->isProcessingVoiceNote = false;
                    return;
                }

                // ─── Validate MIME type ─────────────────────────────────
                $finfo = new \finfo(FILEINFO_MIME_TYPE);
                $mimeType = $finfo->buffer($binaryAudio);
                $allowedMimes = ['audio/webm', 'audio/ogg', 'audio/mp4', 'audio/mpeg', 'audio/wav', 'video/webm', 'application/octet-stream'];

                if (!in_array($mimeType, $allowedMimes)) {
                    $this->voiceNoteError = 'Unsupported audio format';
                    $this->isProcessingVoiceNote = false;
                    return;
                }

                // ─── Enforce 2MB max size ───────────────────────────────
                $maxBytes = (int) (config('voicra.voice_note.max_size_mb', 2) * 1024 * 1024);
                if (strlen($binaryAudio) > $maxBytes) {
                    $this->voiceNoteError = 'Voice note is too long — please keep it under 60 seconds';
                    $this->isProcessingVoiceNote = false;
                    return;
                }

                // ─── Save to Minio ──────────────────────────────────────
                $uuid = Str::uuid()->toString();
                $minioPath = "voice-notes/" . Auth::id() . "/{$uuid}.webm";
                Storage::disk('s3')->put($minioPath, $binaryAudio, 'private');

                // ─── Create user message placeholder ────────────────────
                $userMsg = ConversationMessage::create([
                    'conversation_id' => $this->conversation->id,
                    'role' => 'user',
                    'message_type' => 'voice_note',
                    'content' => '🎙️ Voice note — transcribing...',
                ]);

                $this->messages[] = [
                    'id' => $userMsg->id,
                    'role' => 'user',
                    'message_type' => 'voice_note',
                    'content' => '🎙️ Voice note — transcribing...',
                    'audio_path' => null,
                    'audio_url' => null,
                    'audio_duration_seconds' => null,
                    'confidence_score' => null,
                    'confidence_level' => null,
                    'confidence_color' => null,
                    'chunks_used' => null,
                    'created_at' => now()->format('g:i A'),
                ];

                // ─── Dispatch async processing pipeline ─────────────────
                ProcessVoiceNoteJob::dispatch(
                    minioPath: $minioPath,
                    personaId: $this->persona->id,
                    conversationId: $this->conversation->id,
                    userId: Auth::id(),
                    userMessageId: $userMsg->id,
                );

                app(SessionGuardService::class)->recordMinutes(Auth::user(), 1);
                AuditLog::record('voice_note_sent', Auth::id(), $this->persona->id, $this->conversation->id);
                $this->dispatch('scroll-to-bottom');

            } catch (\Exception $e) {
                $this->voiceNoteError = 'Failed to process voice note — please try again';
                $this->isProcessingVoiceNote = false;
                $this->dispatch('voice-processing-complete');
                \Log::error('ConversationChat: handleVoiceText whisper failed', [
                    'error' => $e->getMessage(),
                    'persona_id' => $this->persona->id,
                ]);
            }
            return;
        }

        // ─── Web Speech API Mode ────────────────────────────────────────
        $validator = \Illuminate\Support\Facades\Validator::make(
            ['transcript' => $payload],
            ['transcript' => 'required|string|min:3|max:1000']
        );

        if ($validator->fails()) {
            $this->voiceNoteError = $validator->errors()->first('transcript');
            $this->isProcessingVoiceNote = false;
            return;
        }

        $transcript = $validator->validated()['transcript'];

        try {
            // ─── Save user's voice recording to Minio (if provided) ─────
            $userAudioPath = null;
            $userAudioUrl = null;

            if (!empty($audioBase64)) {
                $parts = explode(',', $audioBase64, 2);
                $binaryAudio = base64_decode($parts[1] ?? $parts[0]);

                if ($binaryAudio !== false && !empty($binaryAudio)) {
                    $maxBytes = (int) (config('voicra.voice_note.max_size_mb', 2) * 1024 * 1024);
                    if (strlen($binaryAudio) <= $maxBytes) {
                        $uuid = Str::uuid()->toString();
                        $userAudioPath = "voice-notes/" . Auth::id() . "/{$this->conversation->id}/{$uuid}.webm";
                        Storage::disk('s3')->put($userAudioPath, $binaryAudio, 'private');
                        $userAudioUrl = Storage::disk('s3')->temporaryUrl($userAudioPath, now()->addMinutes(30));
                    }
                }
            }

            // ─── Save user message with audio ───────────────────────────
            $userMsg = ConversationMessage::create([
                'conversation_id' => $this->conversation->id,
                'role' => 'user',
                'message_type' => 'voice_note',
                'content' => $transcript,
                'speech_recognition_confidence' => $confidence,
                'audio_path' => $userAudioPath,
            ]);

            $this->messages[] = [
                'id' => $userMsg->id,
                'role' => 'user',
                'message_type' => 'voice_note',
                'content' => $transcript,
                'audio_path' => $userAudioPath,
                'audio_url' => $userAudioUrl,
                'audio_duration_seconds' => null,
                'confidence_score' => null,
                'confidence_level' => null,
                'confidence_color' => null,
                'chunks_used' => null,
                'created_at' => now()->format('g:i A'),
            ];

            app(SessionGuardService::class)->recordMinutes(Auth::user(), 1);

            // ─── Generate persona response ──────────────────────────────
            $ragService = app(PersonaRAGService::class);
            $history = collect($this->messages)->map(fn($m) => [
                'role' => $m['role'],
                'content' => $m['content'],
            ])->toArray();

            $result = $ragService->generateResponse($this->persona, $transcript, $history);

            // ─── Save persona response immediately so UI updates without refresh ───
            $personaMsg = ConversationMessage::create([
                'conversation_id' => $this->conversation->id,
                'role' => 'persona',
                'message_type' => 'voice_note',
                'content' => $result['content'],
                'confidence_score' => $result['confidence_score'],
                'chunks_used' => $result['chunks_used'],
                'retrieved_chunk_ids' => $result['chunk_ids'],
            ]);

            $this->messages[] = [
                'id' => $personaMsg->id,
                'role' => 'persona',
                'message_type' => 'voice_note',
                'content' => $result['content'],
                'audio_path' => null,
                'audio_url' => null,
                'audio_duration_seconds' => null,
                'confidence_score' => $result['confidence_score'],
                'confidence_level' => $personaMsg->getConfidenceLevel(),
                'confidence_color' => $personaMsg->getConfidenceColor(),
                'chunks_used' => $result['chunks_used'],
                'created_at' => now()->format('g:i A'),
            ];

            // ─── Dispatch voice synthesis asynchronously ─────────────────
            // Only synthesize when this persona has its own cloned voice. We must
            // never speak the deceased's words in a stock/stranger voice, so when
            // there is no voice we leave the response as text-only (mirrors
            // ConversationController::sendMessage()).
            if ($this->persona->hasVoice()) {
                \App\Jobs\SynthesizeVoiceJob::dispatch(
                    $personaMsg,
                    $this->persona->eleven_voice_id,
                    $result['content']
                );
            }
            
            $this->isProcessingVoiceNote = false;
            $this->conversation->increment('message_count', 2);

            AuditLog::record('voice_note_sent', Auth::id(), $this->persona->id, $this->conversation->id);

            // Record API Usage for Webspeech (Free)
            \Illuminate\Support\Facades\DB::table('api_usage_logs')->insert([
                'user_id' => Auth::id(),
                'service' => 'webspeech',
                'operation' => 'browser_transcription',
                'estimated_cost_usd' => 0.000000,
                'created_at' => now(),
            ]);

            $this->loadMessages();
            $this->dispatch('scroll-to-bottom');
        } catch (\Exception $e) {
            $this->voiceNoteError = 'Failed to process voice text — please try again';
            $this->isProcessingVoiceNote = false;
            $this->dispatch('voice-processing-complete');
            \Log::error('ConversationChat: handleVoiceText webspeech failed', [
                'error' => $e->getMessage(),
                'persona_id' => $this->persona->id,
            ]);
        }
    }

    /**
     * Poll (wire:poll.5s) for audio availability on the latest persona message.
     *
     * This is the resilient source of truth for completing a turn: it works
     * even when WebSocket broadcasting is disabled (BROADCAST_CONNECTION=null)
     * or a synthesis job dies, so the UI can never hang on "Processing...".
     */
    public function checkAudio(): void
    {
        $this->checkCloningStatus();

        $lastPersonaMsg = collect($this->messages)->where('role', 'persona')->last();

        if ($lastPersonaMsg) {
            $msg = ConversationMessage::find($lastPersonaMsg['id']);

            // Audio is ready: surface it and stop any spinner.
            if ($msg && $msg->audio_path && $msg->audio_path !== 'error') {
                if (empty($lastPersonaMsg['audio_path'])) {
                    $url = url("/audio-stream/{$msg->id}");
                    $this->latestAudioUrl = $url;
                    $this->dispatch('play-audio', url: $url);

                    $index = array_search($lastPersonaMsg['id'], array_column($this->messages, 'id'));
                    if ($index !== false) {
                        $this->messages[$index]['audio_path'] = $msg->audio_path;
                        $this->messages[$index]['audio_url'] = $url;
                    }
                }
                $this->stopProcessing();
                return;
            }

            // Synthesis failed (job marked the message as 'error'): stop
            // spinning and tell the user instead of waiting forever.
            if ($msg && $msg->audio_path === 'error') {
                $this->stopProcessing();
                $this->voiceNoteError = 'Voice playback is temporarily unavailable — the written reply is shown above.';
                return;
            }
        }

        // Safety net: force-release a stuck processing state after the deadline.
        if (($this->isProcessingVoiceNote || $this->isTyping)
            && $this->processingDeadline !== null
            && now()->timestamp >= $this->processingDeadline) {
            $this->stopProcessing();
            $this->voiceNoteError = 'That took longer than expected — please try sending your message again.';
        }
    }

    /**
     * Centralised release of every "in-flight" UI flag.
     */
    private function stopProcessing(): void
    {
        $this->isProcessingVoiceNote = false;
        $this->isTyping = false;
        $this->processingDeadline = null;
        $this->dispatch('voice-processing-complete');
    }

    public function dismissWarning(): void
    {
        $this->showWarningBanner = false;
    }

    public function dismissNudge(): void
    {
        $this->griefNudge = null;
    }

    public function dismissVoiceNoteError(): void
    {
        $this->voiceNoteError = null;
    }

    public function dismissCrisisBanner(): void
    {
        $this->showCrisisBanner = false;
    }

    public function endConversation(): void
    {
        $this->conversation?->end();
        $this->redirect(route('dashboard'));
    }

    public function render()
    {
        return view('livewire.conversation-chat')
            ->layout('components.layouts.app');
    }

    /**
     * Generate a browser-accessible proxy URL for audio files.
     * Audio is streamed through Laravel to avoid exposing internal Minio URLs.
     */
    private function getProxyAudioUrl($message): ?string
    {
        if (!$message->audio_path) return null;
        return url("/audio-stream/{$message->id}");
    }
}
