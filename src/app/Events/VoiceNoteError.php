<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * VoiceNoteError
 *
 * Broadcast when voice note processing fails (e.g., low Whisper confidence,
 * ElevenLabs API error). Displayed as an error message in the chat UI.
 */
class VoiceNoteError implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $conversationId,
        public string $errorMessage,
        public string $errorType = 'transcription_failed',
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("conversation.{$this->conversationId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'voice.note.error';
    }

    public function broadcastWith(): array
    {
        return [
            'errorMessage' => $this->errorMessage,
            'errorType' => $this->errorType,
        ];
    }
}
