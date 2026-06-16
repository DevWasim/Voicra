<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\ConversationMessage;

/**
 * ConversationService
 *
 * Thin wrapper kept for backwards compatibility. The whole turn now runs
 * synchronously through VoiceChatService (ElevenLabs STT + RAG + cloned-voice
 * TTS), which is the single source of truth for producing a cloned-voice reply.
 */
class ConversationService
{
    public function __construct(
        private VoiceChatService $voiceChat,
    ) {}

    public function processUserMessage(
        Conversation $conversation,
        ?string $userTextContent = null,
        ?string $userAudioPath = null,
        ?int $userAudioDuration = null
    ): ConversationMessage {
        $result = $this->voiceChat->handleTurn(
            conversation: $conversation,
            userAudioPath: $userAudioPath,
            userText: $userTextContent,
        );

        return $result['persona_message'];
    }
}
