<?php

namespace App\Livewire\Conversations;

use App\Jobs\GeneratePersonaReplyJob;
use App\Jobs\ProcessVoiceNoteJob;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class ConversationShow extends Component
{
    use WithFileUploads;

    public Conversation $conversation;
    public $audioRecord;
    public bool $isRecording = false;
    public bool $isProcessing = false;
    public ?string $voiceError = null;
    public ?int $processingDeadline = null;

    private const PROCESSING_TIMEOUT_SECONDS = 90;

    public function mount(string $conversationId)
    {
        $this->conversation = Conversation::where('user_id', Auth::id())
            ->with(['messages', 'persona'])
            ->findOrFail($conversationId);

        $this->conversation->messages()->where('role', 'persona')->update(['is_read' => true]);
    }

    /**
     * Handle a recorded voice message.
     *
     * Stores the user's recording, then runs the SAME cloned-voice pipeline the
     * main chat uses so the persona replies in the deceased loved one's cloned
     * voice (persona->eleven_voice_id), not a stock voice.
     */
    public function sendMessage()
    {
        $this->validate([
            'audioRecord' => 'required|file|mimes:webm,mp3,wav,mp4,ogg|max:10240',
        ]);

        $persona = $this->conversation->persona;
        if (! $persona) {
            $this->voiceError = 'This conversation is no longer available.';
            return;
        }

        $this->voiceError = null;
        $this->isProcessing = true;
        $this->processingDeadline = now()->timestamp + self::PROCESSING_TIMEOUT_SECONDS;

        try {
            // Persist the user's own recording so it stays playable in the thread.
            $audioPath = $this->audioRecord->storeAs(
                'voice-notes/' . Auth::id() . '/' . $this->conversation->id,
                Str::uuid()->toString() . '.' . ($this->audioRecord->getClientOriginalExtension() ?: 'webm'),
                's3'
            );

            $userMsg = ConversationMessage::create([
                'conversation_id' => $this->conversation->id,
                'role' => 'user',
                'message_type' => 'voice_note',
                'content' => '\u{1F399}\u{FE0F} Voice note \u2014 transcribing...',
                'audio_path' => $audioPath,
                'is_read' => true,
            ]);

            // Server-side transcription -> RAG reply -> cloned-voice synthesis,
            // then broadcasts VoiceResponseReady which we auto-play below.
            ProcessVoiceNoteJob::dispatch(
                minioPath: $audioPath,
                personaId: $persona->id,
                conversationId: $this->conversation->id,
                userId: Auth::id(),
                userMessageId: $userMsg->id,
            );
        } catch (\Throwable $e) {
            Log::error('ConversationShow: failed to dispatch voice pipeline', [
                'conversation_id' => $this->conversation->id,
                'error' => $e->getMessage(),
            ]);
            $this->isProcessing = false;
            $this->processingDeadline = null;
            $this->voiceError = 'Failed to process your voice message \u2014 please try again.';
        }

        $this->audioRecord = null;
        $this->conversation->refresh();
        $this->dispatch('message-sent');
    }

    /**
     * Poll for the persona reply + its cloned-voice audio. Resilient even when
     * websocket broadcasting is disabled, so the UI never hangs.
     */
    public function checkAudio(): void
    {
        $msg = ConversationMessage::where('conversation_id', $this->conversation->id)
            ->where('role', 'persona')
            ->latest('created_at')
            ->first();

        if ($msg && $msg->audio_path && $msg->audio_path !== 'error') {
            $this->conversation->refresh();
            $this->dispatch('play-audio', url: url("/audio-stream/{$msg->id}"));
            $this->stopProcessing();
            return;
        }

        if ($msg && $msg->audio_path === 'error') {
            $this->conversation->refresh();
            $this->voiceError = 'Voice playback is temporarily unavailable \u2014 the written reply is shown.';
            $this->stopProcessing();
            return;
        }

        if ($this->isProcessing
            && ! $msg
            && $this->processingDeadline !== null
            && now()->timestamp >= $this->processingDeadline) {
            $this->voiceError = 'That took longer than expected \u2014 please try again.';
            $this->stopProcessing();
        }
    }

    #[On('echo-private:conversation.{conversation.id},.voice.response.ready')]
    public function onVoiceReady($payload = null): void
    {
        $this->conversation->refresh();
        if (! empty($payload['audioUrl'])) {
            $this->dispatch('play-audio', url: $payload['audioUrl']);
        } elseif (! empty($payload['messageId'])) {
            $this->dispatch('play-audio', url: url("/audio-stream/{$payload['messageId']}"));
        }
        $this->stopProcessing();
    }

    #[On('echo-private:conversation.{conversation.id},.voice.note.error')]
    public function onVoiceError($payload = null): void
    {
        $this->conversation->refresh();
        $this->voiceError = $payload['errorMessage'] ?? 'Voice playback is temporarily unavailable.';
        $this->stopProcessing();
    }

    public function dismissVoiceError(): void
    {
        $this->voiceError = null;
    }

    private function stopProcessing(): void
    {
        $this->isProcessing = false;
        $this->processingDeadline = null;
        $this->dispatch('voice-processing-complete');
    }

    public function render()
    {
        return view('livewire.conversations.conversation-show');
    }
}
