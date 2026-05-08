<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * CallStatusChanged
 *
 * Broadcast live call state transitions to the client.
 * Phase 2 stub — will drive the 7-state UI machine in Live Call Mode.
 *
 * States: REQUESTING_PERMISSION, CONNECTING, LISTENING, PROCESSING,
 *         GENERATING, SPEAKING, ENDED
 */
class CallStatusChanged implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $userId,
        public string $personaId,
        public string $status,
        public ?string $message = null,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("live-call.{$this->userId}.{$this->personaId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'call.status.changed';
    }

    public function broadcastWith(): array
    {
        return [
            'status' => $this->status,
            'message' => $this->message,
        ];
    }
}
