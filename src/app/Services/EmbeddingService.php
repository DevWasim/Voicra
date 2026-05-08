<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * EmbeddingService
 *
 * Generates 1536-dimension vector embeddings using OpenAI's text-embedding-3-small model.
 * Used for both indexing memory chunks and embedding user queries for RAG retrieval.
 */
class EmbeddingService
{
    private ?string $apiKey;
    private string $model;
    private string $baseUrl = 'https://api.openai.com/v1';

    public function __construct(ApiKeyResolver $keys)
    {
        $this->apiKey = $keys->openaiKey();
        $this->model = config('voicra.openai.embedding_model', 'text-embedding-3-small');
    }

    /**
     * Generate embedding for a single text input.
     *
     * @param  string $text
     * @return array  1536-float vector
     *
     * @throws \RuntimeException
     */
    public function embed(string $text): array
    {
        if (!$this->apiKey || str_contains($this->apiKey, 'your-openai')) {
            Log::info('EmbeddingService: Using mock embedding (no API key)');
            return array_fill(0, 1536, 0.0);
        }

        $response = Http::withHeaders([
            'Authorization' => "Bearer {$this->apiKey}",
            'Content-Type' => 'application/json',
        ])->timeout(30)->post("{$this->baseUrl}/embeddings", [
            'model' => $this->model,
            'input' => $text,
        ]);

        if ($response->failed()) {
            Log::error('EmbeddingService: OpenAI API call failed', [
                'status' => $response->status(),
                'body' => $response->body(),
            ]);
            throw new \RuntimeException("Embedding API call failed: {$response->status()}");
        }

        $data = $response->json();

        return $data['data'][0]['embedding'];
    }

    /**
     * Generate embeddings for multiple text inputs in a single batch.
     *
     * @param  array $texts Array of strings
     * @return array Array of 1536-float vectors
     */
    public function embedBatch(array $texts): array
    {
        // OpenAI supports batch embedding — up to 2048 inputs per call
        $chunks = array_chunk($texts, 100);
        $embeddings = [];

        foreach ($chunks as $chunk) {
            $response = Http::withHeaders([
                'Authorization' => "Bearer {$this->apiKey}",
                'Content-Type' => 'application/json',
            ])->timeout(60)->post("{$this->baseUrl}/embeddings", [
                'model' => $this->model,
                'input' => $chunk,
            ]);

            if ($response->failed()) {
                throw new \RuntimeException("Batch embedding failed: {$response->status()}");
            }

            $data = $response->json();

            foreach ($data['data'] as $item) {
                $embeddings[] = $item['embedding'];
            }
        }

        return $embeddings;
    }

    /**
     * Estimate token count for text (rough approximation).
     * OpenAI uses ~4 chars per token for English.
     */
    public static function estimateTokens(string $text): int
    {
        return (int) ceil(mb_strlen($text) / 4);
    }
}
