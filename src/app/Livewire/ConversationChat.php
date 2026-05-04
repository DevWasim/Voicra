<?php

namespace App\Livewire;

use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\Persona;
use App\Services\PersonaRAGService;
use App\Services\SessionGuardService;
use App\Jobs\SynthesizeVoiceJob;
use App\Models\AuditLog;
use Livewire\Component;
use Livewire\Attributes\On;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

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
    public ?array $griefNudge = null;
    public ?string $latestAudioUrl = null;

    public function mount(string $personaId): void
    {
        $this->persona = Persona::forUser(Auth::id())->ready()->findOrFail($personaId);

        // Start or resume conversation
        $this->conversation = Conversation::where('user_id', Auth::id())
            ->where('persona_id', $this->persona->id)
            ->active()
            ->latest()
            ->first();

        if (!$this->conversation) {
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

    public function loadMessages(): void
    {
        if (!$this->conversation) return;

        $this->messages = $this->conversation->messages()
            ->orderBy('created_at')
            ->get()
            ->map(fn($m) => [
                'id' => $m->id,
                'role' => $m->role,
                'content' => $m->content,
                'audio_path' => $m->audio_path,
                'confidence_score' => $m->confidence_score,
                'confidence_level' => $m->getConfidenceLevel(),
                'confidence_color' => $m->getConfidenceColor(),
                'chunks_used' => $m->chunks_used,
                'created_at' => $m->created_at->format('g:i A'),
            ])
            ->toArray();
    }

    public function sendMessage(): void
    {
        if (empty(trim($this->messageInput)) || !$this->conversation) return;

        $content = trim($this->messageInput);
        $this->messageInput = '';
        $this->isTyping = true;

        // Save user message
        $userMsg = ConversationMessage::create([
            'conversation_id' => $this->conversation->id,
            'role' => 'user',
            'content' => $content,
        ]);

        $this->messages[] = [
            'id' => $userMsg->id,
            'role' => 'user',
            'content' => $content,
            'audio_path' => null,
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
            'content' => $result['content'],
            'audio_path' => null,
            'confidence_score' => $result['confidence_score'],
            'confidence_level' => $personaMsg->getConfidenceLevel(),
            'confidence_color' => $personaMsg->getConfidenceColor(),
            'chunks_used' => $result['chunks_used'],
            'created_at' => now()->format('g:i A'),
        ];

        // Dispatch voice synthesis
        if ($this->persona->hasVoice() && Auth::user()->subscription_tier !== 'free') {
            SynthesizeVoiceJob::dispatch($personaMsg, $this->persona->eleven_voice_id, $result['content']);
        }

        $this->conversation->increment('message_count', 2);
        $this->isTyping = false;

        AuditLog::record('message_sent', Auth::id(), $this->persona->id, $this->conversation->id);

        $this->dispatch('message-received');
        $this->dispatch('scroll-to-bottom');
    }

    /**
     * Poll for audio availability on latest persona message.
     */
    public function checkAudio(): void
    {
        $lastPersonaMsg = collect($this->messages)->where('role', 'persona')->last();
        if (!$lastPersonaMsg || $lastPersonaMsg['audio_path']) return;

        $msg = ConversationMessage::find($lastPersonaMsg['id']);
        if ($msg && $msg->audio_path) {
            $url = Storage::disk('s3')->temporaryUrl($msg->audio_path, now()->addMinutes(30));
            $this->latestAudioUrl = $url;
            $this->dispatch('play-audio', url: $url);

            // Update local state
            $index = array_search($lastPersonaMsg['id'], array_column($this->messages, 'id'));
            if ($index !== false) {
                $this->messages[$index]['audio_path'] = $msg->audio_path;
            }
        }
    }

    public function dismissWarning(): void
    {
        $this->showWarningBanner = false;
    }

    public function dismissNudge(): void
    {
        $this->griefNudge = null;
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
}
