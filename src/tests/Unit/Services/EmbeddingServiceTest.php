<?php

namespace Tests\Unit\Services;

use App\Services\EmbeddingService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EmbeddingServiceTest extends TestCase
{
    private EmbeddingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new EmbeddingService();
    }

    public function test_embed_returns_mock_embedding_when_no_api_key(): void
    {
        config(['voicra.openai.api_key' => null]);

        $embedding = $this->service->embed('Hello world');

        $this->assertCount(1536, $embedding);
        $this->assertContainsOnly('float', $embedding);
    }

    public function test_embed_returns_mock_embedding_for_placeholder_key(): void
    {
        config(['voicra.openai.api_key' => 'your-openai-key']);

        $embedding = $this->service->embed('Test text');

        $this->assertCount(1536, $embedding);
    }

    public function test_embed_returns_embedding_from_api(): void
    {
        config(['voicra.openai.api_key' => 'test-openai-key']);

        Http::fake([
            'api.openai.com/*' => Http::response([
                'data' => [
                    ['embedding' => array_fill(0, 1536, 0.5)]
                ]
            ], 200),
        ]);

        $embedding = $this->service->embed('Hello world');

        $this->assertCount(1536, $embedding);
        $this->assertEquals(0.5, $embedding[0]);
    }

    public function test_embed_throws_exception_on_api_failure(): void
    {
        config(['voicra.openai.api_key' => 'test-openai-key']);

        Http::fake([
            'api.openai.com/*' => Http::response(null, 500),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Embedding API call failed');

        $this->service->embed('Test');
    }

    public function test_embed_batch_returns_multiple_embeddings(): void
    {
        config(['voicra.openai.api_key' => 'test-openai-key']);

        Http::fake([
            'api.openai.com/*' => Http::response([
                'data' => [
                    ['embedding' => array_fill(0, 1536, 0.1)],
                    ['embedding' => array_fill(0, 1536, 0.2)],
                    ['embedding' => array_fill(0, 1536, 0.3)],
                ]
            ], 200),
        ]);

        $embeddings = $this->service->embedBatch(['text1', 'text2', 'text3']);

        $this->assertCount(3, $embeddings);
        $this->assertCount(1536, $embeddings[0]);
        $this->assertCount(1536, $embeddings[1]);
        $this->assertCount(1536, $embeddings[2]);
    }

    public function test_embed_batch_chunks_large_inputs(): void
    {
        config(['voicra.openai.api_key' => 'test-openai-key']);

        $texts = array_fill(0, 150, 'test text');

        Http::fake([
            'api.openai.com/*' => Http::response([
                'data' => array_map(fn($i) => ['embedding' => array_fill(0, 1536, 0.1)], range(0, 99))
            ], 200),
        ]);

        $embeddings = $this->service->embedBatch($texts);

        $this->assertCount(150, $embeddings);
    }

    public function test_embed_batch_throws_exception_on_failure(): void
    {
        config(['voicra.openai.api_key' => 'test-openai-key']);

        Http::fake([
            'api.openai.com/*' => Http::response(null, 400),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Batch embedding failed');

        $this->service->embedBatch(['text1', 'text2']);
    }

    public function test_estimate_tokens_returns_integer(): void
    {
        $tokens = EmbeddingService::estimateTokens('Hello world');

        $this->assertIsInt($tokens);
        $this->assertEquals(3, $tokens);
    }

    public function test_estimate_tokens_handles_long_text(): void
    {
        $longText = str_repeat('a', 400);
        $tokens = EmbeddingService::estimateTokens($longText);

        $this->assertEquals(100, $tokens);
    }

    public function test_estimate_tokens_handles_unicode(): void
    {
        $unicodeText = 'Salom dunyo 😊';
        $tokens = EmbeddingService::estimateTokens($unicodeText);

        $this->assertGreaterThan(0, $tokens);
    }

    public function test_embed_uses_configured_model(): void
    {
        config([
            'voicra.openai.api_key' => 'test-openai-key',
            'voicra.openai.embedding_model' => 'text-embedding-3-large'
        ]);

        Http::fake([
            'api.openai.com/*' => function ($request) {
                $body = json_decode($request->body(), true);
                $this->assertEquals('text-embedding-3-large', $body['model']);
                return Http::response([
                    'data' => [
                        ['embedding' => array_fill(0, 1536, 0.5)]
                    ]
                ], 200);
            },
        ]);

        $this->service->embed('Test');
    }

    public function test_embed_batch_empty_array_returns_empty(): void
    {
        $result = $this->service->embedBatch([]);

        $this->assertEmpty($result);
    }
}