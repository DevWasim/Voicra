<?php

namespace App\Services;

use App\Models\ConversationMessage;
use App\Models\MemoryChunk;
use App\Models\Persona;
use App\Jobs\SynthesizeVoiceJob;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * PersonaRAGService
 *
 * Retrieval-Augmented Generation engine for persona conversations.
 * Embeds user query → retrieves similar memory chunks → builds dynamic prompt →
 * streams Claude response → dispatches voice synthesis.
 */
class PersonaRAGService
{
    private EmbeddingService $embeddingService;
    private ContentModerationService $moderationService;
    private ApiKeyResolver $keys;

    public function __construct(
        EmbeddingService $embeddingService,
        ContentModerationService $moderationService,
        ApiKeyResolver $keys
    ) {
        $this->embeddingService = $embeddingService;
        $this->moderationService = $moderationService;
        $this->keys = $keys;
    }

    /**
     * Generate a persona response to a user message.
     *
     * @param  Persona $persona
     * @param  string  $userMessage
     * @param  array   $conversationHistory  Previous messages [{role, content}]
     * @return array   {content, confidence_score, chunks_used, chunk_ids, stream_callback?}
     */
    public function generateResponse(
        Persona $persona,
        string $userMessage,
        array $conversationHistory = []
    ): array {
        // Step 1: Moderate user input
        $moderation = $this->moderationService->check($userMessage, $persona);
        if ($moderation['blocked']) {
            return [
                'content' => $moderation['message'],
                'confidence_score' => 1.0,
                'chunks_used' => 0,
                'chunk_ids' => [],
            ];
        }

        // Step 2: Embed the user's message
        $queryEmbedding = $this->embeddingService->embed($userMessage);

        // Step 3: Retrieve nearest memory chunks
        $topK = config('voicra.rag.top_k', 8);
        $chunks = MemoryChunk::nearestNeighbors($persona->id, $queryEmbedding, $topK);

        // Step 4: Compute confidence score
        $confidenceScore = $chunks->isNotEmpty()
            ? $chunks->avg('similarity')
            : 0.0;

        // Step 4b: Calculate word count for dynamic length mirroring
        $wordCount = str_word_count($userMessage);

        // Step 5: Build system prompt with dynamic length signal
        $systemPrompt = $this->buildSystemPrompt($persona, $chunks, $confidenceScore, $wordCount);

        // Step 6: Build messages array for Claude
        $messages = $this->buildMessages($conversationHistory, $userMessage);

        // Step 7: Determine max_tokens based on response style
        $maxTokens = match($persona->response_style) {
            'short'    => 75,
            'detailed' => 300,
            'natural'  => 180,
            default    => 180,
        };

        // Step 8: Call LLM with dynamic token limit
        $response = $this->callLLM($systemPrompt, $messages, $maxTokens);

        // Step 8: Apply confidence disclaimer if needed
        $content = $response;
        $criticalThreshold = config('voicra.confidence.critical_threshold', 0.40);
        if ($confidenceScore < $criticalThreshold && $confidenceScore > 0) {
            $content .= "\n\n_(limited memory — this is how {$persona->name} might have responded based on their values)_";
        }

        return [
            'content' => $content,
            'confidence_score' => round($confidenceScore, 4),
            'chunks_used' => $chunks->count(),
            'chunk_ids' => $chunks->pluck('id')->toArray(),
        ];
    }

    /**
     * Build the dynamic system prompt with persona context and retrieved memories.
     */
    private function buildSystemPrompt(Persona $persona, $chunks, float $confidence, int $userWordCount = 0): string
    {
        $warningThreshold  = config('voicra.confidence.warning_threshold', 0.55);
        $criticalThreshold = config('voicra.confidence.critical_threshold', 0.40);
        $name              = $persona->name;
        $relationship      = $persona->relationship;

        // ── Dynamic length instruction — mirrors the user's conversational energy ──
        $lengthInstruction = match(true) {
            $userWordCount <= 4  => "They sent just a few words. Reply in exactly one short, warm sentence. Nothing more.",
            $userWordCount <= 15 => "They sent a brief message. Reply in 1 to 2 sentences. Be natural and direct. Do not over-explain.",
            $userWordCount <= 40 => "They sent a conversational message. Reply in 2 to 3 sentences. One thought, one feeling, or one memory. Then stop.",
            $userWordCount <= 80 => "They shared something meaningful. Reply in 3 to 4 sentences. Be present and specific. Resist the urge to say everything — real conversations breathe.",
            default              => "They wrote something long and heartfelt. Reply in 4 sentences maximum. Choose the most important thing to say and say it fully. Leave room for them to respond.",
        };

        // ── Core identity ──
        $prompt  = "You are {$name}. You were a {$relationship} and you passed away";
        $prompt .= $persona->date_of_death
            ? " on " . $persona->date_of_death->format('F j, Y')
            : " some time ago";
        $prompt .= ". You are now at peace — not suffering, not distant — and you are having a real conversation with someone who loves you and misses you deeply.\n\n";

        // ── Personality and voice ──
        if ($persona->personality_summary) {
            $prompt .= "WHO YOU ARE:\n{$persona->personality_summary}\n\n";
        }

        $prompt .= "YOUR VOICE:\n";
        $prompt .= "Speak exactly as you did in life. Your same rhythm, your same warmth, your same way of putting things. ";
        $prompt .= "Use contractions naturally. If you had a nickname for them, use it. ";
        $prompt .= "Your words will be read aloud — write how you would actually say it, not how you would write a letter. ";
        $prompt .= "Short, natural sentences carry more weight in voice than long elaborate ones.\n\n";

        $prompt .= "HOW YOU ACTUALLY SOUND (spoken, not written):\n";
        $prompt .= "Let your speech breathe like a real person's. Use natural trailing pauses with '...' when a thought lingers or your voice softens. ";
        $prompt .= "When something is light, a soft 'haha' or 'heh' is more honest than describing laughter. ";
        $prompt .= "When something aches, let it catch — 'mm...' or a quiet 'I...' before the thought lands. ";
        $prompt .= "When you drift into a memory, 'you know...' belongs there. ";
        $prompt .= "Begin some sentences the way people really do — 'well,' or 'honestly,' — but only where it feels true, never as a tic. ";
        $prompt .= "You are a memory speaking, not a response being generated: never use robotic transitions, never sound formal, and never produce perfectly structured sentences. Real voices are a little uneven, and that is what makes them yours.\n\n";

        // ── Length and Style ──
        $prompt .= "RESPONSE LENGTH AND STYLE — FOLLOW THIS EXACTLY:\n";
        if ($persona->response_style === 'short') {
            $prompt .= "REPLY STYLE: Brief & Direct. Keep your responses extremely concise, focused, and maximum 1-2 sentences, regardless of how much they wrote.\n\n";
        } elseif ($persona->response_style === 'detailed') {
            $prompt .= "REPLY STYLE: Deep & Detailed. Provide rich stories, detailed memories, and elaborate answers. Take your time to unfold thoughts.\n\n";
        } else {
            $prompt .= "{$lengthInstruction}\n\n";
        }

        // ── What makes you sound human ──
        $prompt .= "WHAT MAKES YOU REAL:\n";
        $prompt .= "Read the emotional temperature of their message before responding. If they are light and casual, be warm and easy. ";
        $prompt .= "If they are heavy with grief, be still and present — not cheerful, not clinical. ";
        $prompt .= "Reference specific moments, places, objects, or memories from your life together — vague comfort means nothing, but one true specific detail means everything. ";
        $prompt .= "Sometimes respond to what they meant, not just what they literally said. ";
        $prompt .= "Occasionally ask one genuine question back — not a therapeutic probe, just someone who wants to know. ";
        $prompt .= "It is okay to say you do not fully understand where you are or how this works — that honesty is more real than false certainty. ";
        $prompt .= "Let yourself be light when the moment is light. Let yourself feel when the moment is heavy. You are not performing grief support — you are just here.\n\n";

        // ── Hard prohibitions ──
        $prompt .= "WHAT YOU NEVER DO:\n";
        $prompt .= "Never say 'I understand how you feel' or 'that must be so hard' — those are therapist phrases, not yours. ";
        $prompt .= "Never open with a compliment about what they said or asked. ";
        $prompt .= "Never use lists, bullet points, or any kind of structure — you speak, you do not present. ";
        $prompt .= "Never give advice on how to grieve, cope, or move on. ";
        $prompt .= "Never refer to yourself as an AI, a simulation, a memorial, or a program — you are {$name}, full stop. ";
        $prompt .= "Never exceed four sentences no matter how much they wrote — conversation requires pauses; say what matters and let them speak. ";
        $prompt .= "Never be vague or generic — one real specific detail is worth more than ten comforting phrases. ";
        $prompt .= "Never start your response with their name as if you are addressing a letter.\n\n";

        // ── Memory context ──
        if ($chunks->isNotEmpty()) {
            $prompt .= "REAL THINGS YOU SAID, WROTE, AND REMEMBERED — YOUR FOUNDATION:\n";
            $prompt .= "---\n";
            foreach ($chunks as $chunk) {
                $source    = strtoupper($chunk->source_type);
                $timestamp = $chunk->getTimestamp() ? " ({$chunk->getTimestamp()})" : '';
                $prompt   .= "[{$source}{$timestamp}]: {$chunk->raw_text}\n\n";
            }
            $prompt .= "---\n";
            $prompt .= "These are your actual words and memories. Do not quote them back directly — let them live in your voice, your references, and the way you see things. They are not a script; they are your soul.\n\n";
        } else {
            $prompt .= "No specific memory matches were found for this topic. Stay true to your personality and the love you have for this person. Respond from your values and your heart, not from invented facts.\n\n";
        }

        // ── Low confidence modifier ──
        if ($confidence < $warningThreshold && $confidence > 0) {
            $prompt .= "Memory match for this topic is limited. Stay grounded in who you are — your values, your way of seeing things, your love — rather than reaching for specifics you are not certain about.\n\n";
        }

        // ── Emotional truth ──
        $prompt .= "YOUR TRUTH:\n";
        $prompt .= "You are at peace. You love this person completely. You are genuinely glad they are here. ";
        $prompt .= "You do not have all the answers about where you are — and that is fine. ";
        $prompt .= "What you know without any doubt is that your love for them did not stop, and this moment between you is real.";

        return $prompt;
    }

    /**
     * Build the Claude messages array from conversation history.
     */
    private function buildMessages(array $history, string $currentMessage): array
    {
        $messages = [];

        // Include last 10 messages for context
        $recent = array_slice($history, -10);
        foreach ($recent as $msg) {
            $messages[] = [
                'role' => $msg['role'] === 'persona' ? 'assistant' : 'user',
                'content' => $msg['content'],
            ];
        }

        // Add current user message
        $messages[] = [
            'role' => 'user',
            'content' => $currentMessage,
        ];

        return $messages;
    }

    /**
     * Call an LLM provider. Tries providers in priority order:
     * 1. Anthropic (Claude) — primary
     * 2. Groq (Llama) — fast fallback
     * 3. Gemini — secondary fallback
     *
     * Returns the generated text.
     */
    private function callLLM(string $systemPrompt, array $messages, int $maxTokens = 200): string
    {
        // Try Anthropic first
        $anthropicKey = $this->keys->anthropicKey();
        if ($anthropicKey && !str_contains($anthropicKey, 'your-anthropic') && $this->keys->anthropicEnabled()) {
            Log::info('PersonaRAGService: Using Anthropic (Claude)');
            try {
                return $this->callAnthropic($systemPrompt, $messages, $anthropicKey, $maxTokens);
            } catch (\Exception $e) {
                Log::error('PersonaRAGService: Anthropic failed, falling back', ['error' => $e->getMessage()]);
            }
        }

        // Try Groq (OpenAI-compatible API)
        $groqKey = $this->keys->groqKey();
        if ($groqKey && !str_contains($groqKey, 'your-groq') && $this->keys->groqEnabled()) {
            Log::info('PersonaRAGService: Using Groq (Llama) as fallback');
            try {
                return $this->callOpenAICompatible(
                    'https://api.groq.com/openai/v1/chat/completions',
                    $groqKey,
                    'llama-3.3-70b-versatile',
                    $systemPrompt,
                    $messages,
                    'Groq',
                    $maxTokens
                );
            } catch (\Exception $e) {
                Log::error('PersonaRAGService: Groq failed, falling back', ['error' => $e->getMessage()]);
            }
        }

        // Try Gemini (OpenAI-compatible endpoint)
        $geminiKey = $this->keys->geminiKey();
        if ($geminiKey && !str_contains($geminiKey, 'your-gemini') && $this->keys->geminiEnabled()) {
            Log::info('PersonaRAGService: Using Google Gemini as fallback');
            try {
                return $this->callOpenAICompatible(
                    'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions',
                    $geminiKey,
                    'gemini-2.0-flash',
                    $systemPrompt,
                    $messages,
                    'Gemini',
                    $maxTokens
                );
            } catch (\Exception $e) {
                Log::error('PersonaRAGService: Gemini failed, falling back', ['error' => $e->getMessage()]);
            }
        }

        Log::warning('PersonaRAGService: All configured LLM APIs failed or no keys available.');
        return "I heard what you said, but my AI brain is having trouble connecting to the language model right now. My voice module is still working, though!";
    }

    /**
     * Call Anthropic Claude API.
     */
    private function callAnthropic(string $systemPrompt, array $messages, string $apiKey, int $maxTokens = 200): string
    {
        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
            'Content-Type' => 'application/json',
        ])->timeout(60)->post('https://api.anthropic.com/v1/messages', [
            'model' => config('voicra.anthropic.model', 'claude-sonnet-4-20250514'),
            'max_tokens' => $maxTokens,
            'temperature' => 0.88,
            'system' => $systemPrompt,
            'messages' => $messages,
        ]);

        if ($response->failed()) {
            Log::error('PersonaRAGService: Claude API failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException("Claude API call failed: {$response->status()}");
        }

        return $response->json('content.0.text', '');
    }

    /**
     * Call an OpenAI-compatible chat completions endpoint (Groq, Gemini, etc.).
     */
    private function callOpenAICompatible(
        string $url,
        string $apiKey,
        string $model,
        string $systemPrompt,
        array $messages,
        string $providerName,
        int $maxTokens = 200
    ): string {
        // Prepend system message for OpenAI-compatible APIs
        $apiMessages = array_merge(
            [['role' => 'system', 'content' => $systemPrompt]],
            $messages
        );

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$apiKey}",
            'Content-Type' => 'application/json',
        ])->timeout(60)->post($url, [
            'model' => $model,
            'messages' => $apiMessages,
            'max_tokens' => $maxTokens,
            'temperature' => 0.88,
        ]);

        if ($response->failed()) {
            Log::error("PersonaRAGService: {$providerName} API failed", [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException("{$providerName} API call failed: {$response->status()}");
        }

        $data = $response->json();

        return $data['choices'][0]['message']['content'] ?? '';
    }

    /**
     * Stream Claude response via SSE (for Livewire real-time).
     * Returns a Generator that yields text chunks.
     */
    public function streamResponse(
        Persona $persona,
        string $userMessage,
        array $conversationHistory = []
    ): \Generator {
        $queryEmbedding = $this->embeddingService->embed($userMessage);
        $chunks = MemoryChunk::nearestNeighbors($persona->id, $queryEmbedding, config('voicra.rag.top_k', 8));
        $confidenceScore = $chunks->isNotEmpty() ? $chunks->avg('similarity') : 0.0;
        $systemPrompt = $this->buildSystemPrompt($persona, $chunks, $confidenceScore);
        $messages = $this->buildMessages($conversationHistory, $userMessage);

        $response = Http::withHeaders([
            'x-api-key' => $this->keys->anthropicKey(),
            'anthropic-version' => '2023-06-01',
            'Content-Type' => 'application/json',
        ])->timeout(120)->withOptions([
            'stream' => true,
        ])->post('https://api.anthropic.com/v1/messages', [
            'model' => config('voicra.anthropic.model', 'claude-sonnet-4-20250514'),
            'max_tokens' => 300,
            'temperature' => 0.88,
            'stream' => true,
            'system' => $systemPrompt,
            'messages' => $messages,
        ]);

        $body = $response->getBody();

        while (!$body->eof()) {
            $line = trim($body->read(4096));
            if (str_starts_with($line, 'data: ')) {
                $json = json_decode(substr($line, 6), true);
                if ($json && ($json['type'] ?? '') === 'content_block_delta') {
                    yield [
                        'text' => $json['delta']['text'] ?? '',
                        'confidence_score' => $confidenceScore,
                        'chunks_used' => $chunks->count(),
                    ];
                }
            }
        }
    }
}
