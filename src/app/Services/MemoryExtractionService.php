<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * MemoryExtractionService.
 *
 * Handles LLM-based memory extraction using Groq and embedding generation using Gemini.
 */
class MemoryExtractionService
{
    private ApiKeyResolver $keys;

    /**
     * Constructor.
     */
    public function __construct(ApiKeyResolver $keys)
    {
        $this->keys = $keys;
    }

    /**
     * Extract memories from a conversation transcript.
     *
     * @param array<int, array{role: string, content: string}> $transcript
     * @return array<int, array{type: string, content: string, importance: float}>
     */
    public function extractFromTranscript(array $transcript): array
    {
        $transcriptText = '';
        foreach ($transcript as $message) {
            $sender = ($message['role'] === 'user') ? 'USER' : 'MEMORIAL';
            $transcriptText .= "[{$sender}]: " . $message['content'] . "\n";
        }

        if (empty(trim($transcriptText))) {
            return [];
        }

        $apiKey = $this->keys->groqKey();
        if (empty($apiKey) || str_contains($apiKey, 'your-groq')) {
            Log::warning('MemoryExtractionService: Groq API key is missing or invalid.');
            return [];
        }

        $systemPrompt = <<<'PROMPT'
You are a memory extraction engine for a grief-tech memorial platform. Your task is to analyze conversation transcripts and extract atomic facts about the USER.

RULES:
1. Extract ONLY facts shared by the USER about themselves (e.g., name, preferences, feelings, relationships, life events).
2. Do NOT extract facts about the deceased person or things said by the memorial persona.
3. Keep each memory as a single clear English sentence.
4. Classify each memory into one of these types: personal_fact, preference, emotional_context, relationship, life_event.
5. Assign importance scores between 0.00 and 1.00:
   - 1.00: User's name or direct relationship to the deceased.
   - 0.80: Strong personal facts (e.g. occupation, location, family details).
   - 0.60: User preferences and habits.
   - 0.40: Passing mentions, temporary feelings, or moods.

Return ONLY a raw JSON array of objects. No markdown formatting, no code block backticks (like ```json), no preamble, and no explanation.
Each object must have exactly these keys: "type", "content", "importance".
If no facts are found, return an empty array: []
PROMPT;

        try {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$apiKey}",
                'Content-Type' => 'application/json',
            ])->timeout(60)->post('https://api.groq.com/openai/v1/chat/completions', [
                'model' => 'llama-3.3-70b-versatile',
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => "Transcript:\n{$transcriptText}"],
                ],
                'temperature' => 0.1,
            ]);

            if ($response->failed()) {
                Log::error('MemoryExtractionService: Groq API call failed: ' . $response->body());
                return [];
            }

            $rawContent = $response->json('choices.0.message.content', '');
            
            // Clean up code block fences
            $cleaned = trim($rawContent);
            if (str_starts_with($cleaned, '```')) {
                $cleaned = preg_replace('/^```(?:json)?\s*/i', '', $cleaned);
                $cleaned = preg_replace('/\s*```$/', '', $cleaned);
            }
            $cleaned = trim($cleaned);

            $data = json_decode($cleaned, true);

            if (!is_array($data)) {
                Log::error('MemoryExtractionService: Groq returned invalid JSON: ' . $rawContent);
                return [];
            }

            $results = [];
            $allowedTypes = ['personal_fact', 'preference', 'emotional_context', 'relationship', 'life_event'];

            foreach ($data as $item) {
                if (isset($item['type'], $item['content'], $item['importance'])
                    && in_array($item['type'], $allowedTypes, true)
                ) {
                    $results[] = [
                        'type' => $item['type'],
                        'content' => trim($item['content']),
                        'importance' => (float) $item['importance'],
                    ];
                }
            }

            return $results;
        } catch (\Throwable $e) {
            Log::error('MemoryExtractionService: extractFromTranscript exception: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Generate an embedding vector using Gemini's text-embedding-004 model.
     *
     * @param string $text
     * @return array<int, float>
     */
    public function generateEmbedding(string $text): array
    {
        $apiKey = $this->keys->geminiKey();
        if (empty($apiKey) || str_contains($apiKey, 'your-gemini')) {
            Log::warning('MemoryExtractionService: Gemini API key is missing or invalid. Returning zero-vector fallback.');
            return array_fill(0, 1536, 0.0);
        }

        try {
            $response = Http::withHeaders([
                'Content-Type' => 'application/json',
            ])->timeout(30)->post("https://generativelanguage.googleapis.com/v1beta/models/text-embedding-004:embedContent?key={$apiKey}", [
                'model' => 'models/text-embedding-004',
                'content' => [
                    'parts' => [
                        ['text' => $text]
                    ]
                ],
                'outputDimensionality' => 1536,
            ]);

            if ($response->failed()) {
                Log::error('MemoryExtractionService: Gemini Embedding API call failed: ' . $response->body());
                return array_fill(0, 1536, 0.0);
            }

            $vector = $response->json('embedding.values');
            if (is_array($vector) && count($vector) === 1536) {
                return $vector;
            }

            Log::error('MemoryExtractionService: Gemini returned invalid embedding dimension.');
            return array_fill(0, 1536, 0.0);
        } catch (\Throwable $e) {
            Log::error('MemoryExtractionService: generateEmbedding exception: ' . $e->getMessage());
            return array_fill(0, 1536, 0.0);
        }
    }
}
