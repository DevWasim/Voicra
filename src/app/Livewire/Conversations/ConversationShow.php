<?php

namespace App\Livewire\Conversations;

use App\Models\Conversation;
use App\Services\VoiceChatService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * ConversationShow
 *
 * Voice chat screen. The whole turn runs SYNCHRONOUSLY through VoiceChatService
 * (ElevenLabs STT + RAG + cloned-voice TTS), so the cloned-voice reply is ready
 * by the time the request returns — no queue worker, Redis or websocket needed.
 */
class ConversationShow extends Component
{
    use WithFileUploads;

    public Conversation $conversation;
    public $audioRecord;
    public bool $isRecording = false;
    public bool $isProcessing = false;
    public ?string $voiceError = null;

    public function mount(string $conversationId)
    {
        $this->conversation = Conversation::where('user_id', Auth::id())
            ->with(['messages', 'persona'])
            ->findOrFail($conversationId);

        $this->conversation->messages()->where('role', 'persona')->update(['is_read' => true]);
    }

    /**
     * Handle a recorded voice message end to end and play the cloned reply.
     */
    public function sendMessage(VoiceChatService $voiceChat)
    {
        $this->validate([
            'audioRecord' => 'required|file|mimes:webm,mp3,wav,mp4,ogg,m4a|max:10240',
        ]);

        $persona = $this->conversation->persona;
        if (! $persona) {
            $this->voiceError = 'This conversation is no longer available.';
            return;
        }

        $this->voiceError = null;
        $this->isProcessing = true;

        try {
            // Persist the user's recording so it stays playable in the thread.
            $ext = $this->audioRecord->getClientOriginalExtension() ?: 'webm';
            $audioPath = $this->audioRecord->storeAs(
                'voice-notes/' . Auth::id() . '/' . $this->conversation->id,
                Str::uuid()->toString() . '.' . $ext,
                's3'
            );

            // Run the full pipeline synchronously: ElevenLabs STT -> RAG ->
            // ElevenLabs cloned-voice TTS. The reply (and its audio) exists by
            // the time this returns.
            $result = $voiceChat->handleTurn(
                conversation: $this->conversation,
                userAudioPath: $audioPath,
            );

            $this->conversation->refresh();

            if (! empty($result['audio_url'])) {
                $this->dispatch('play-audio', url: $result['audio_url']);
            } elseif (! $persona->hasVoice()) {
                $this->voiceError = 'This memorial has no cloned voice yet — showing the written reply.';
            } else {
                $this->voiceError = 'Voice playback is temporarily unavailable — the written reply is shown.';
            }
        } catch (\Throwable $e) {
            Log::error('ConversationShow: voice turn failed', [
                'conversation_id' => $this->conversation->id,
                'error' => $e->getMessage(),
            ]);
            $this->voiceError = 'Something went wrong processing your voice message — please try again.';
        } finally {
            $this->audioRecord = null;
            $this->isProcessing = false;
            $this->dispatch('message-sent');
        }
    }

    public function dismissVoiceError(): void
    {
        $this->voiceError = null;
    }

    public function render()
    {
        return view('livewire.conversations.conversation-show');
    }
}
