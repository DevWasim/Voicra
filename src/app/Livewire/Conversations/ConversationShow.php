<?php

namespace App\Livewire\Conversations;

use App\Models\Conversation;
use App\Services\ConversationService;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;
use Livewire\WithFileUploads;

class ConversationShow extends Component
{
    use WithFileUploads;

    public Conversation $conversation;
    public $audioRecord;
    public $isRecording = false;

    public function mount(string $conversationId)
    {
        $this->conversation = Conversation::where('user_id', Auth::id())
            ->with(['messages', 'persona'])
            ->findOrFail($conversationId);
            
        $this->conversation->messages()->where('role', 'persona')->update(['is_read' => true]);
    }

    public function sendMessage(ConversationService $conversationService)
    {
        $this->validate([
            'audioRecord' => 'nullable|file|mimes:webm,mp3,wav,mp4|max:10240',
        ]);

        $audioPath = null;
        if ($this->audioRecord) {
            $audioPath = $this->audioRecord->store('user_audio', 's3');
        }

        $conversationService->processUserMessage($this->conversation, 'Audio message received.', $audioPath, null);
        
        $this->audioRecord = null;
        $this->conversation->refresh();
        
        $this->dispatch('message-sent');
    }

    public function render()
    {
        return view('livewire.conversations.conversation-show');
    }
}
