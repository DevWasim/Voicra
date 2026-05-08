<?php

namespace App\Events;

use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

/**
 * AiAudioChunk
 *
 * Broadcast base64-encoded audio data chunks for Live Call Mode streaming.
 * Phase 2 stub — will carry PCM 16kHz audio from ElevenLabs to the browser
 * for gapless AudioBufferSourceNode playback.
 */
class AiAudioChunk implements ShouldBroadcast
{
    use Dispatchable, InteractsWithSockets, SerializesModels;

    public function __construct(
        public int $userId,
        public string $personaId,
        public string $audioData,  // base64-encoded PCM chunk
        public int $chunkIndex,
        public bool $isFinal = false,
    ) {}

    public function broadcastOn(): array
    {
        return [
            new PrivateChannel("live-call.{$this->userId}.{$this->personaId}"),
        ];
    }

    public function broadcastAs(): string
    {
        return 'ai.audio.chunk';
    }

    public function broadcastWith(): array
    {
        return [
            'audioData' => $this->audioData,
            'chunkIndex' => $this->chunkIndex,
            'isFinal' => $this->isFinal,
        ];
    }
}
