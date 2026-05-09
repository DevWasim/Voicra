<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SpeechChunkReceived implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public string $userId;
    public string $personaId;
    public string $transcribedText;
    public float $confidence;
    public string $conversationSessionId;

    /**
     * Create a new event instance.
     */
    public function __construct(
        string $userId,
        string $personaId,
        string $transcribedText,
        float $confidence,
        string $conversationSessionId
    ) {
        $this->userId = $userId;
        $this->personaId = $personaId;
        $this->transcribedText = $transcribedText;
        $this->confidence = $confidence;
        $this->conversationSessionId = $conversationSessionId;
    }

    /**
     * Get the channels the event should broadcast on.
     *
     * @return array<int, \Illuminate\Broadcasting\Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('live-call.' . $this->userId . '.' . $this->personaId)
        ];
    }

    /**
     * Get the broadcast event name.
     */
    public function broadcastAs(): string
    {
        return 'speech.chunk.received';
    }
}
