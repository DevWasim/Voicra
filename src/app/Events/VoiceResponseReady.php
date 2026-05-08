<?php

namespace App\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * VoiceResponseReady
 *
 * Broadcast when a voice note response has been fully synthesized and is ready
 * for playback. Sent on the private conversation channel so the frontend can
 * append the message card with audio and auto-play.
 */
class VoiceResponseReady implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public string $conversationId,
        public string $messageId,
        public string $audioUrl,
        public string $content,
        public float $confidenceScore,
        public int $chunksUsed,
        public ?float $audioDurationSeconds = null,
    ) {}

    /**
     * Get the channels the event should broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("conversation.{$this->conversationId}"),
        ];
    }

    /**
     * The event name for the broadcast.
     */
    public function broadcastAs(): string
    {
        return 'voice.response.ready';
    }

    /**
     * Data to broadcast.
     */
    public function broadcastWith(): array
    {
        return [
            'messageId' => $this->messageId,
            'audioUrl' => $this->audioUrl,
            'content' => $this->content,
            'confidenceScore' => $this->confidenceScore,
            'chunksUsed' => $this->chunksUsed,
            'audioDurationSeconds' => $this->audioDurationSeconds,
        ];
    }
}
