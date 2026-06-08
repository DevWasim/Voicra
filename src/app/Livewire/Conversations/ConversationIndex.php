<?php

namespace App\Livewire\Conversations;

use App\Models\Conversation;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class ConversationIndex extends Component
{
    public $showArchived = false;

    public function toggleArchive()
    {
        $this->showArchived = !$this->showArchived;
    }

    public function archive(string $conversationId)
    {
        $conversation = Conversation::where('user_id', Auth::id())->findOrFail($conversationId);
        $conversation->update(['archived_at' => now()]);
    }

    public function unarchive(string $conversationId)
    {
        $conversation = Conversation::where('user_id', Auth::id())->findOrFail($conversationId);
        $conversation->update(['archived_at' => null]);
    }

    public function render()
    {
        $query = Conversation::where('user_id', Auth::id())
            ->with(['persona', 'messages' => function ($query) {
                $query->latest()->limit(1);
            }]);

        if ($this->showArchived) {
            $query->whereNotNull('archived_at');
        } else {
            $query->whereNull('archived_at');
        }

        $conversations = $query->orderByDesc('updated_at')->get();

        return view('livewire.conversations.conversation-index', [
            'conversations' => $conversations,
        ]);
    }
}
