<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\ConversationMessage;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class ConversationService
{
    public function processUserMessage(Conversation $conversation, string $userTextContent = null, string $userAudioPath = null, int $userAudioDuration = null): ConversationMessage
    {
        ConversationMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => $userTextContent,
            'audio_path' => $userAudioPath ? Storage::disk('s3')->url($userAudioPath) : null,
            'duration_seconds' => $userAudioDuration,
            'is_read' => true,
        ]);

        $memorial = $conversation->memorial;
        $systemPrompt = $this->buildSystemPrompt($memorial);
        
        $messages = $conversation->messages()
            ->orderBy('created_at', 'asc')
            ->get()
            ->map(function ($msg) {
                return [
                    'role' => $msg->role === 'user' ? 'user' : 'assistant',
                    'content' => $msg->content,
                ];
            })->toArray();

        $claudeResponse = Http::withHeaders([
            'x-api-key' => config('services.claude.key'),
            'anthropic-version' => '2023-06-01',
            'content-type' => 'application/json',
        ])->post('https://api.anthropic.com/v1/messages', [
            'model' => 'claude-3-opus-20240229',
            'max_tokens' => 1024,
            'system' => $systemPrompt,
            'messages' => $messages,
        ]);

        $aiTextContent = $claudeResponse->json('content.0.text') ?? 'I am here with you.';

        $voiceId = $memorial->voice_id ?? config('services.elevenlabs.default_voice_id');
        $elevenLabsResponse = Http::withHeaders([
            'xi-api-key' => config('services.elevenlabs.key'),
            'Content-Type' => 'application/json',
        ])->post("https://api.elevenlabs.io/v1/text-to-speech/{$voiceId}", [
            'text' => $aiTextContent,
            'model_id' => 'eleven_monolingual_v1',
            'voice_settings' => [
                'stability' => 0.5,
                'similarity_boost' => 0.5,
            ]
        ]);

        $audioContent = $elevenLabsResponse->body();
        // Store the relative storage key (NOT a full URL). The /audio-stream proxy
        // streams the file with Storage::exists/get($path), which only works with a
        // relative key. This also keeps audio_path consistent with the job pipeline.
        $filename = 'audio/conversations/' . $conversation->id . '/' . Str::uuid() . '.mp3';
        Storage::disk('s3')->put($filename, $audioContent, 'private');

        $aiMessage = ConversationMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'persona',
            'content' => $aiTextContent,
            'audio_path' => $filename,
            'duration_seconds' => null,
            'is_read' => false,
        ]);

        return $aiMessage;
    }

    private function buildSystemPrompt($memorial): string
    {
        $traits = is_array($memorial->traits) ? implode(', ', $memorial->traits) : ($memorial->traits ?? 'warm, loving');
        return "You are roleplaying as {$memorial->name}, a deceased loved one. " .
               "Your personality traits are: {$traits}. " .
               "Keep responses concise, warm, and natural as if spoken in a conversation. " .
               "Never break character or acknowledge you are an AI.";
    }
}
