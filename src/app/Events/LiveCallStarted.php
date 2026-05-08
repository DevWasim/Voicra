<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * LiveCallStarted
 *
 * Broadcast when a live call session is created.
 * Phase 2 stub — will be fully implemented with Live Call Mode.
 */
class LiveCallStarted implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $userId,
        public string $personaId,
        public string $callSessionId,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("live-call.{$this->userId}.{$this->personaId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'live.call.started';
    }
}
