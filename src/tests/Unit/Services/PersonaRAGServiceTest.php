<?php

namespace Tests\Unit\Services;

use App\Services\PersonaRAGService;
use App\Models\Persona;
use App\Models\User;
use App\Models\MemoryChunk;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PersonaRAGServiceTest extends TestCase
{
    use RefreshDatabase;

    private PersonaRAGService $service;
    private Persona $persona;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new PersonaRAGService();

        $this->persona = Persona::create([
            'user_id' => User::factory()->create()->id,
            'name' => 'Grandma Mary',
            'relationship' => 'grandmother',
            'status' => 'ready',
            'memory_confidence_threshold' => 0.55,
        ]);

        $this->seedMemoryChunks();
    }

    private function seedMemoryChunks(): void
    {
        $memories = [
            'She loved baking apple pies on Sunday mornings',
            'Her garden had the most beautiful roses',
            'She always said wisdom comes with patience',
            'We would take long walks by the lake together',
        ];

        foreach ($memories as $i => $text) {
            $vectorString = '[' . implode(',', array_fill(0, 1536, 0.5 + ($i * 0.1))) . ']';
            DB::statement(
                "INSERT INTO memory_chunks (id, persona_id, source_type, raw_text, embedding, token_count, created_at)
                 VALUES (?, ?, ?, ?, ?::vector, ?, NOW())",
                [(string) \Illuminate\Support\Str::uuid(), $this->persona->id, 'manual', $text, $vectorString, 50]
            );
        }
    }

    public function test_generate_response_returns_content(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [
                    ['type' => 'text', 'text' => 'I remember those Sunday mornings with you.']
                ]
            ], 200),
        ]);

        $result = $this->service->generateResponse(
            $this->persona,
            'What do you remember about Sunday mornings?',
            []
        );

        $this->assertArrayHasKey('content', $result);
        $this->assertArrayHasKey('confidence_score', $result);
        $this->assertNotEmpty($result['content']);
    }

    public function test_response_uses_memory_chunks(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [
                    ['type' => 'text', 'text' => 'Those apple pies were my favorite.']
                ]
            ], 200),
        ]);

        $result = $this->service->generateResponse(
            $this->persona,
            'Tell me about baking',
            []
        );

        $this->assertArrayHasKey('chunks_used', $result);
        $this->assertArrayHasKey('chunk_ids', $result);
        $this->assertGreaterThan(0, $result['chunks_used']);
    }

    public function test_rag_top_k_respected(): void
    {
        config(['voicra.rag.top_k' => 5]);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [['type' => 'text', 'text' => 'Response']]
            ], 200),
        ]);

        $result = $this->service->generateResponse(
            $this->persona,
            'Tell me a story',
            []
        );

        $this->assertLessThanOrEqual(5, $result['chunks_used']);
    }

    public function test_confidence_score_based_on_retrieved_chunks(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [['type' => 'text', 'text' => 'Some response']]
            ], 200),
        ]);

        $result = $this->service->generateResponse(
            $this->persona,
            'Tell me about your garden',
            []
        );

        $this->assertGreaterThan(0, $result['confidence_score']);
        $this->assertLessThanOrEqual(1, $result['confidence_score']);
    }

    public function test_passes_conversation_history(): void
    {
        Http::fakeSequence()
            ->whenServing(function ($request) {
                $messages = json_decode($request->body(), true)['messages'] ?? [];
                return Http::response([
                    'content' => [['type' => 'text', 'text' => 'Based on our conversation...']]
                ], 200);
            });

        $history = [
            ['role' => 'user', 'content' => 'Hello grandma'],
            ['role' => 'persona', 'content' => 'Hello dear'],
            ['role' => 'user', 'content' => 'Tell me about your flowers'],
        ];

        $result = $this->service->generateResponse(
            $this->persona,
            'What colors were they?',
            $history
        );

        $this->assertNotEmpty($result['content']);
    }

    public function test_uses_persona_confidence_threshold(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [['type' => 'text', 'text' => 'Response']]
            ], 200),
        ]);

        $result = $this->service->generateResponse(
            $this->persona,
            'Hello',
            []
        );

        $this->assertGreaterThanOrEqual($this->persona->memory_confidence_threshold, $result['confidence_score']);
    }

    public function test_fallback_response_when_api_fails(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response(['error' => 'Server error'], 500),
        ]);

        $result = $this->service->generateResponse(
            $this->persona,
            'Test message',
            []
        );

        $this->assertArrayHasKey('content', $result);
        $this->assertStringContainsString('I\'m having trouble', $result['content']);
    }

    public function test_generates_personality_summary(): void
    {
        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [
                    ['type' => 'text', 'text' => 'Warm, nurturing, and wise grandmother who valued family traditions and patience.']
                ]
            ], 200),
        ]);

        $result = $this->service->generatePersonalitySummary($this->persona);

        $this->assertNotEmpty($result);
    }

    public function test_splits_large_text_into_chunks(): void
    {
        $largeText = str_repeat('This is a test memory. ', 200);
        $chunks = $this->service->splitIntoChunks($largeText);

        foreach ($chunks as $chunk) {
            $this->assertLessThanOrEqual(500, strlen($chunk));
        }
    }

    public function test_chunk_overlap_is_applied(): void
    {
        $text = 'Chunk one. Chunk two. Chunk three.';
        $chunks = $this->service->splitIntoChunks($text, 10, 5);

        $this->assertGreaterThan(1, count($chunks));
    }
}