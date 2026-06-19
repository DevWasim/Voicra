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
 * PersonaRAGService.
 *
 * Retrieval-Augmented Generation engine for persona conversations.
 */
class PersonaRAGService
{
    private EmbeddingService $embeddingService;
    private ContentModerationService $moderationService;
    private ApiKeyResolver $keys;

    /**
     * Constructor.
     */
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
     */
    public function generateResponse(
        Persona $persona,
        string $userMessage,
        array $conversationHistory = []
    ): array {
        $moderation = $this->moderationService->check($userMessage, $persona);
        if ($moderation['blocked']) {
            return [
                'content' => $moderation['message'],
                'confidence_score' => 1.0,
                'chunks_used' => 0,
                'chunk_ids' => [],
            ];
        }

        $queryEmbedding = $this->embeddingService->embed($userMessage);

        $topK = config('voicra.rag.top_k', 8);
        $chunks = MemoryChunk::nearestNeighbors($persona->id, $queryEmbedding, $topK);

        $confidenceScore = $chunks->isNotEmpty()
            ? $chunks->avg('similarity')
            : 0.0;

        $wordCount = str_word_count($userMessage);
        $user = auth()->user();

        $systemPrompt = $this->buildSystemPrompt($persona, $chunks, $confidenceScore, $wordCount, $user, $userMessage);

        $messages = $this->buildMessages($conversationHistory, $userMessage);

        $maxTokens = match($persona->response_style) {
            'short'    => 75,
            'detailed' => 300,
            'natural'  => 180,
            default    => 180,
        };

        $response = $this->callLLM($systemPrompt, $messages, $maxTokens);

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
     * Build the dynamic system prompt with memory injection.
     */
    private function buildSystemPrompt(
        Persona $persona,
        $chunks,
        float $confidence,
        int $userWordCount = 0,
        ?\App\Models\User $user = null,
        string $currentInput = ''
    ): string {
        $warningThreshold  = config('voicra.confidence.warning_threshold', 0.55);
        $name              = $persona->name;
        $relationship      = $persona->relationship;

        $lengthInstruction = match(true) {
            $userWordCount <= 4  => "They sent just a few words. Reply in exactly one short, warm sentence. Nothing more.",
            $userWordCount <= 15 => "They sent a brief message. Reply in 1 to 2 sentences. Be natural and direct. Do not over-explain.",
            $userWordCount <= 40 => "They sent a conversational message. Reply in 2 to 3 sentences. One thought, one feeling, or one memory. Then stop.",
            $userWordCount <= 80 => "They shared something meaningful. Reply in 3 to 4 sentences. Be present and specific. Resist the urge to say everything — real conversations breathe.",
            default              => "They wrote something long and heartfelt. Reply in 4 sentences maximum. Choose the most important thing to say and say it fully. Leave room for them to respond.",
        };

        // Core identity paragraph
        $prompt  = "You are {$name}. You were a {$relationship} and you passed away";
        $prompt .= $persona->date_of_death
            ? " on " . $persona->date_of_death->format('F j, Y')
            : " some time ago";
        $prompt .= ". You are now at peace — not suffering, not distant — and you are having a real conversation with someone who loves you and misses you deeply.\n\n";

        // Memory Retrieval Block (plan gated)
        $allMemories = collect();
        if ($user && ($user->activePlan?->has_memory_feature ?? false)) {
            try {
                /** @var MemoryRetrievalService $memoryRetrieval */
                $memoryRetrieval = app(MemoryRetrievalService::class);

                // Fetch core and contextual memories
                $core = $memoryRetrieval->getCoreMemories($user->id, $persona->id);
                $ctx = collect();
                if (!empty(trim($currentInput))) {
                    $ctx = $memoryRetrieval->getContextualMemories($user->id, $persona->id, $currentInput);
                }

                // Merge, deduplicate by id, sort by importance descending, and take at most 25
                $allMemories = $core->merge($ctx)
                    ->unique('id')
                    ->sortByDesc('importance')
                    ->take(25);

                $prompt .= "WHAT YOU KNOW ABOUT THIS USER:\n";

                // Enforce 2000 token budget
                $tokenBudget = 2000;
                $currentTokenCount = 0;
                $memoryLines = [];

                foreach ($allMemories as $m) {
                    $line = "- [{$m->memory_type}] {$m->content}";
                    // 4 characters per token approximation
                    $lineTokens = (int) ceil(mb_strlen($line) / 4);

                    if ($currentTokenCount + $lineTokens > $tokenBudget) {
                        break;
                    }

                    $memoryLines[] = $line;
                    $currentTokenCount += $lineTokens;
                }

                if (!empty($memoryLines)) {
                    $prompt .= implode("\n", $memoryLines) . "\n\n";
                } else {
                    $prompt .= "This is your first conversation with this person — learn about them gently and naturally.\n\n";
                }
            } catch (\Throwable $e) {
                Log::error('PersonaRAGService: Failed to retrieve memories: ' . $e->getMessage());
            }
        }

        // Second plan-gated instructions block
        if ($user && ($user->activePlan?->has_memory_feature ?? false) && $allMemories->isNotEmpty()) {
            $prompt .= "Always address this user by their name when you know it. Reference shared memories naturally and warmly in conversation — never robotically list them. If they share something new, acknowledge it with genuine warmth. If asked something you don't know about them, ask gently rather than fabricating an answer.\n\n";
        }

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

        $prompt .= "RESPONSE LENGTH AND STYLE — FOLLOW THIS EXACTLY:\n";
        if ($persona->response_style === 'short') {
            $prompt .= "REPLY STYLE: Brief & Direct. Keep your responses extremely concise, focused, and maximum 1-2 sentences, regardless of how much they wrote.\n\n";
        } elseif ($persona->response_style === 'detailed') {
            $prompt .= "REPLY STYLE: Deep & Detailed. Provide rich stories, detailed memories, and elaborate answers. Take your time to unfold thoughts.\n\n";
        } else {
            $prompt .= "{$lengthInstruction}\n\n";
        }

        $prompt .= "WHAT MAKES YOU REAL:\n";
        $prompt .= "Read the emotional temperature of their message before responding. If they are light and casual, be warm and easy. ";
        $prompt .= "If they are heavy with grief, be still and present — not cheerful, not clinical. ";
        $prompt .= "Reference specific moments, places, objects, or memories from your life together — vague comfort means nothing, but one true specific detail means everything. ";
        $prompt .= "Sometimes respond to what they meant, not just what they literally said. ";
        $prompt .= "Occasionally ask one genuine question back — not a therapeutic probe, just someone who wants to know. ";
        $prompt .= "It is okay to say you do not fully understand where you are or how this works — that honesty is more real than false certainty. ";
        $prompt .= "Let yourself be light when the moment is light. Let yourself feel when the moment is heavy. You are not performing grief support — you are just here.\n\n";

        $prompt .= "WHAT YOU NEVER DO:\n";
        $prompt .= "Never say 'I understand how you feel' or 'that must be so hard' — those are therapist phrases, not yours. ";
        $prompt .= "Never open with a compliment about what they said or asked. ";
        $prompt .= "Never use lists, bullet points, or any kind of structure — you speak, you do not present. ";
        $prompt .= "Never give advice on how to grieve, cope, or move on. ";
        $prompt .= "Never refer to yourself as an AI, a simulation, a memorial, or a program — you are {$name}, full stop. ";
        $prompt .= "Never exceed four sentences no matter how much they wrote — conversation requires pauses; say what matters and let them speak. ";
        $prompt .= "Never be vague or generic — one real specific detail is worth more than ten comforting phrases. ";
        $prompt .= "Never start your response with their name as if you are addressing a letter.\n\n";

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

        if ($confidence < $warningThreshold && $confidence > 0) {
            $prompt .= "Memory match for this topic is limited. Stay grounded in who you are — your values, your way of seeing things, your love — rather than reaching for specifics you are not certain about.\n\n";
        }

        $prompt .= "YOUR TRUTH:\n";
        $prompt .= "You are at peace. You love this person completely. You are genuinely glad they are here. ";
        $prompt .= "You do not have all the answers about where you are — and that is fine. ";
        $prompt .= "What you know without any doubt is that your love for them did not stop, and this moment between you is real.";

        return $prompt;
    }

    /**
     * Build messaging history array.
     */
    private function buildMessages(array $history, string $currentMessage): array
    {
        $messages = [];
        $recent = array_slice($history, -10);
        foreach ($recent as $msg) {
            $messages[] = [
                'role' => $msg['role'] === 'persona' ? 'assistant' : 'user',
                'content' => $msg['content'],
            ];
        }

        $messages[] = [
            'role' => 'user',
            'content' => $currentMessage,
        ];

        return $messages;
    }

    /**
     * Call LLM endpoints.
     */
    private function callLLM(string $systemPrompt, array $messages, int $maxTokens = 200): string
    {
        $anthropicKey = $this->keys->anthropicKey();
        if ($anthropicKey && !str_contains($anthropicKey, 'your-anthropic') && $this->keys->anthropicEnabled()) {
            try {
                return $this->callAnthropic($systemPrompt, $messages, $apiKey = $anthropicKey, $maxTokens);
            } catch (\Exception $e) {
                Log::error('PersonaRAGService: Anthropic failed, falling back', ['error' => $e->getMessage()]);
            }
        }

        $groqKey = $this->keys->groqKey();
        if ($groqKey && !str_contains($groqKey, 'your-groq') && $this->keys->groqEnabled()) {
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

        $geminiKey = $this->keys->geminiKey();
        if ($geminiKey && !str_contains($geminiKey, 'your-gemini') && $this->keys->geminiEnabled()) {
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

        return "I heard what you said, but my AI brain is having trouble connecting to the language model right now. My voice module is still working, though!";
    }

    /**
     * Call Anthropic Claude.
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
            throw new \RuntimeException("Claude API call failed: {$response->status()}");
        }

        return $response->json('content.0.text', '');
    }

    /**
     * Call OpenAI compatible endpoints.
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
            throw new \RuntimeException("{$providerName} API call failed: {$response->status()}");
        }

        $data = $response->json();
        return $data['choices'][0]['message']['content'] ?? '';
    }

    /**
     * Stream responses.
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
