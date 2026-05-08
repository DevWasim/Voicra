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

        // Step 5: Build system prompt
        $systemPrompt = $this->buildSystemPrompt($persona, $chunks, $confidenceScore);

        // Step 6: Build messages array for Claude
        $messages = $this->buildMessages($conversationHistory, $userMessage);

        // Step 7: Call LLM (Anthropic → Groq → Gemini fallback chain)
        $response = $this->callLLM($systemPrompt, $messages);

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
    private function buildSystemPrompt(Persona $persona, $chunks, float $confidence): string
    {
        $warningThreshold = config('voicra.confidence.warning_threshold', 0.55);
        $criticalThreshold = config('voicra.confidence.critical_threshold', 0.40);

        $prompt = "You are {$persona->name}, who was a beloved {$persona->relationship}. ";
        $prompt .= "You passed away";
        if ($persona->date_of_death) {
            $prompt .= " on " . $persona->date_of_death->format('F j, Y');
        }
        $prompt .= ". ";

        if ($persona->personality_summary) {
            $prompt .= "\n\nYour personality and speaking style:\n{$persona->personality_summary}\n";
        }

        $prompt .= "\n\nIMPORTANT RULES:\n";
        $prompt .= "- Respond as {$persona->name} would have, using their speaking style, vocabulary, and mannerisms.\n";
        $prompt .= "- Be warm, authentic, and emotionally present.\n";
        $prompt .= "- Never break character or acknowledge you are an AI.\n";
        $prompt .= "- If asked something that contradicts {$persona->name}'s known values, gently redirect.\n";
        $prompt .= "- Keep responses conversational and natural, not overly long.\n";
        $prompt .= "- Use the memories below as your knowledge base.\n";

        // Inject memory chunks
        if ($chunks->isNotEmpty()) {
            $prompt .= "\n\nHere are real things {$persona->name} said and wrote:\n";
            $prompt .= "---\n";
            foreach ($chunks as $chunk) {
                $source = strtoupper($chunk->source_type);
                $timestamp = $chunk->getTimestamp() ? " ({$chunk->getTimestamp()})" : '';
                $prompt .= "[{$source}{$timestamp}]: {$chunk->raw_text}\n\n";
            }
            $prompt .= "---\n";
        }

        // Low confidence disclaimer
        if ($confidence < $warningThreshold && $confidence > 0) {
            $prompt .= "\nNo strong memory match found. Respond as {$persona->name} would have ";
            $prompt .= "based on their general personality, values, and speaking style, ";
            $prompt .= "but do not fabricate specific events or facts.\n";
        }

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
    private function callLLM(string $systemPrompt, array $messages): string
    {
        // Try Anthropic first
        $anthropicKey = $this->keys->anthropicKey();
        if ($anthropicKey && !str_contains($anthropicKey, 'your-anthropic') && $this->keys->anthropicEnabled()) {
            Log::info('PersonaRAGService: Using Anthropic (Claude)');
            return $this->callAnthropic($systemPrompt, $messages, $anthropicKey);
        }

        // Try Groq (OpenAI-compatible API)
        $groqKey = $this->keys->groqKey();
        if ($groqKey && !str_contains($groqKey, 'your-groq')) {
            Log::info('PersonaRAGService: Using Groq (Llama) as fallback');
            return $this->callOpenAICompatible(
                'https://api.groq.com/openai/v1/chat/completions',
                $groqKey,
                'llama-3.3-70b-versatile',
                $systemPrompt,
                $messages,
                'Groq'
            );
        }

        // Try Gemini (OpenAI-compatible endpoint)
        $geminiKey = $this->keys->geminiKey();
        if ($geminiKey && !str_contains($geminiKey, 'your-gemini')) {
            Log::info('PersonaRAGService: Using Google Gemini as fallback');
            return $this->callOpenAICompatible(
                'https://generativelanguage.googleapis.com/v1beta/openai/chat/completions',
                $geminiKey,
                'gemini-2.0-flash',
                $systemPrompt,
                $messages,
                'Gemini'
            );
        }

        Log::warning('PersonaRAGService: No LLM API keys configured in DB or .env');
        return "I received your message, but my AI brain is not fully connected yet (missing API keys). Please ask the admin to configure at least one AI provider (Anthropic, Groq, or Gemini) in the API Vault.";
    }

    /**
     * Call Anthropic Claude API.
     */
    private function callAnthropic(string $systemPrompt, array $messages, string $apiKey): string
    {
        $response = Http::withHeaders([
            'x-api-key' => $apiKey,
            'anthropic-version' => '2023-06-01',
            'Content-Type' => 'application/json',
        ])->timeout(60)->post('https://api.anthropic.com/v1/messages', [
            'model' => config('voicra.anthropic.model', 'claude-sonnet-4-20250514'),
            'max_tokens' => (int) config('voicra.anthropic.max_tokens', 400),
            'temperature' => (float) config('voicra.anthropic.temperature', 0.75),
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
        string $providerName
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
            'max_tokens' => (int) config('voicra.anthropic.max_tokens', 400),
            'temperature' => (float) config('voicra.anthropic.temperature', 0.75),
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
            'max_tokens' => (int) config('voicra.anthropic.max_tokens', 400),
            'temperature' => (float) config('voicra.anthropic.temperature', 0.75),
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
