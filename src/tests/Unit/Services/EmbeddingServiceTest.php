<?php

namespace Tests\Unit\Services;

use App\Models\MemoryChunk;
use App\Models\Persona;
use App\Models\User;
use App\Services\EmbeddingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EmbeddingServiceTest extends TestCase
{
    use RefreshDatabase;

    private EmbeddingService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new EmbeddingService();
    }

    public function test_embed_returns_mock_when_no_api_key(): void
    {
        config(['services.openai.key' => null]);

        $result = $this->service->embed('test text');

        $this->assertCount(1536, $result);
        $this->assertEquals(0.0, $result[0]);
    }

    public function test_embed_returns_mock_when_placeholder_key(): void
    {
        config(['services.openai.key' => 'your-openai-key-here']);

        $result = $this->service->embed('test text');

        $this->assertCount(1536, $result);
    }

    public function test_embed_batch_chunks_requests_to_50(): void
    {
        Http::fakeSequence()
            ->push(['data' => array_fill(0, 50, ['embedding' => array_fill(0, 1536, 0.5)])])
            ->push(['data' => array_fill(0, 30, ['embedding' => array_fill(0, 1536, 0.5)])]);

        $texts = array_merge(
            array_fill(0, 50, 'text chunk 1'),
            array_fill(0, 30, 'text chunk 2')
        );

        $embeddings = $this->service->embedBatch($texts);

        $this->assertCount(80, $embeddings);
    }

    public function test_embed_batch_handles_exact_50_items(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'data' => array_fill(0, 50, ['embedding' => array_fill(0, 1536, 0.5)]),
            ], 200),
        ]);

        $texts = array_fill(0, 50, 'test text');
        $embeddings = $this->service->embedBatch($texts);

        $this->assertCount(50, $embeddings);
    }

    public function test_embed_batch_uses_single_call_for_small_batch(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'data' => array_fill(0, 5, ['embedding' => array_fill(0, 1536, 0.5)]),
            ], 200),
        ]);

        $texts = array_fill(0, 5, 'test text');
        $embeddings = $this->service->embedBatch($texts);

        $this->assertCount(5, $embeddings);
    }

    public function test_estimate_tokens_calculation(): void
    {
        $text = str_repeat('a', 400);
        $tokens = EmbeddingService::estimateTokens($text);

        $this->assertEquals(100, $tokens);
    }

    public function test_estimate_tokens_handles_unicode(): void
    {
        $text = str_repeat('ü', 400);
        $tokens = EmbeddingService::estimateTokens($text);

        $this->assertEquals(100, $tokens);
    }

    public function test_embed_batch_throws_on_api_failure(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response(['error' => 'rate_limit'], 429),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Batch embedding failed');

        $this->service->embedBatch(['test text']);
    }

    public function test_embed_returns_correct_dimension(): void
    {
        $embeddingData = ['embedding' => array_fill(0, 1536, 0.75)];
        Http::fake([
            'api.openai.com/*' => Http::response([
                'data' => [$embeddingData],
            ], 200),
        ]);

        $result = $this->service->embed('test');

        $this->assertCount(1536, $result);
        $this->assertEquals(0.75, $result[0]);
    }

    public function test_embed_batch_preserves_order(): void
    {
        $embed1 = ['embedding' => array_fill(0, 1536, 0.1)];
        $embed2 = ['embedding' => array_fill(0, 1536, 0.2)];
        $embed3 = ['embedding' => array_fill(0, 1536, 0.3)];

        Http::fake([
            'api.openai.com/*' => Http::response([
                'data' => [$embed1, $embed2, $embed3],
            ], 200),
        ]);

        $embeddings = $this->service->embedBatch(['first', 'second', 'third']);

        $this->assertEquals(0.1, $embeddings[0][0]);
        $this->assertEquals(0.2, $embeddings[1][0]);
        $this->assertEquals(0.3, $embeddings[2][0]);
    }
}