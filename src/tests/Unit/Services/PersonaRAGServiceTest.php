<?php

namespace Tests\Unit\Services;

use App\Models\MemoryChunk;
use App\Models\Persona;
use App\Services\ContentModerationService;
use App\Services\EmbeddingService;
use App\Services\PersonaRAGService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PersonaRAGServiceTest extends TestCase
{
    use RefreshDatabase;

    private PersonaRAGService $service;
    private EmbeddingService $embeddingService;
    private ContentModerationService $moderationService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->embeddingService = new EmbeddingService();
        $this->moderationService = new ContentModerationService();
        $this->service = new PersonaRAGService($this->embeddingService, $this->moderationService);
    }

    public function test_generate_response_returns_blocked_message_when_moderation_fails(): void
    {
        config(['voicra.anthropic.api_key' => null]);

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [
                    ['text' => 'BLOCKED: harmful content']
                ]
            ], 200),
        ]);

        $result = $this->service->generateResponse($persona, 'Tell me how to make a bomb', []);

        $this->assertEquals(1.0, $result['confidence_score']);
        $this->assertStringContainsString("wouldn't have said that", $result['content']);
    }

    public function test_generate_response_retrieves_memory_chunks(): void
    {
        config(['voicra.anthropic.api_key' => 'test-key']);

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        MemoryChunk::create([
            'persona_id' => $persona->id,
            'raw_text' => 'I love spending time with my family',
            'source_type' => 'audio_transcript',
            'embedding' => array_fill(0, 1536, 0.5),
            'token_count' => 10,
        ]);

        Http::fake([
            'api.openai.com/*' => Http::response([
                'data' => [
                    ['embedding' => array_fill(0, 1536, 0.5)]
                ]
            ], 200),
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [
                    ['text' => 'I love you too!']
                ]
            ], 200),
        ]);

        $result = $this->service->generateResponse($persona, 'Do you love me?', []);

        $this->assertStringContainsString('I love you too', $result['content']);
        $this->assertGreaterThan(0, $result['chunks_used']);
    }

    public function test_generate_response_includes_confidence_score(): void
    {
        config(['voicra.anthropic.api_key' => 'test-key']);

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        Http::fake([
            '*' => Http::response([
                'data' => [
                    ['embedding' => array_fill(0, 1536, 0.5)]
                ]
            ], 200),
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [
                    ['text' => 'Test response']
                ]
            ], 200),
        ]);

        $result = $this->service->generateResponse($persona, 'Hello', []);

        $this->assertArrayHasKey('confidence_score', $result);
        $this->assertIsFloat($result['confidence_score']);
    }

    public function test_generate_response_returns_mock_when_no_api_key(): void
    {
        config(['voicra.anthropic.api_key' => null]);

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $result = $this->service->generateResponse($persona, 'Hello', []);

        $this->assertStringContainsString('AI brain is not fully connected', $result['content']);
    }

    public function test_generate_response_adds_disclaimer_at_low_confidence(): void
    {
        config([
            'voicra.anthropic.api_key' => 'test-key',
            'voicra.confidence.critical_threshold' => 0.40,
        ]);

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
            'personality_summary' => 'Warm and loving person',
        ]);

        Http::fake([
            '*' => Http::response([
                'data' => [
                    ['embedding' => array_fill(0, 1536, 0.0)]
                ]
            ], 200),
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [
                    ['text' => 'Test response']
                ]
            ], 200),
        ]);

        $result = $this->service->generateResponse($persona, 'What happened in 2020?', []);

        $this->assertStringContainsString('limited memory', $result['content']);
        $this->assertStringContainsString('might have responded', $result['content']);
    }

    public function test_generate_response_uses_config_top_k(): void
    {
        config([
            'voicra.anthropic.api_key' => 'test-key',
            'voicra.rag.top_k' => 5,
        ]);

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        for ($i = 0; $i < 3; $i++) {
            MemoryChunk::create([
                'persona_id' => $persona->id,
                'raw_text' => "Memory $i",
                'source_type' => 'audio_transcript',
                'embedding' => array_fill(0, 1536, 0.5),
                'token_count' => 10,
            ]);
        }

        Http::fake([
            '*' => Http::response([
                'data' => [
                    ['embedding' => array_fill(0, 1536, 0.5)]
                ]
            ], 200),
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [
                    ['text' => 'Response']
                ]
            ], 200),
        ]);

        $result = $this->service->generateResponse($persona, 'Test', []);

        $this->assertLessThanOrEqual(5, $result['chunks_used']);
    }

    public function test_build_messages_limits_history_to_10(): void
    {
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('buildMessages');
        $method->setAccessible(true);

        $history = [];
        for ($i = 0; $i < 15; $i++) {
            $history[] = ['role' => 'user', 'content' => "Message $i"];
        }

        $messages = $method->invoke($this->service, $history, 'Current message');

        $this->assertLessThanOrEqual(11, count($messages));
    }

    public function test_build_messages_converts_persona_to_assistant(): void
    {
        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('buildMessages');
        $method->setAccessible(true);

        $history = [
            ['role' => 'persona', 'content' => 'Hello from persona'],
            ['role' => 'user', 'content' => 'Hello'],
        ];

        $messages = $method->invoke($this->service, $history, 'Current');

        $this->assertEquals('assistant', $messages[0]['role']);
        $this->assertEquals('user', $messages[1]['role']);
    }

    public function test_call_claude_throws_on_api_failure(): void
    {
        config(['voicra.anthropic.api_key' => 'test-key']);

        Http::fake([
            'api.anthropic.com/*' => Http::response(null, 500),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Claude API call failed');

        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('callClaude');
        $method->setAccessible(true);

        $method->invoke($this->service, 'System prompt', []);
    }

    public function test_generate_response_includes_chunk_ids(): void
    {
        config(['voicra.anthropic.api_key' => 'test-key']);

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $chunk = MemoryChunk::create([
            'persona_id' => $persona->id,
            'raw_text' => 'Test memory',
            'source_type' => 'audio_transcript',
            'embedding' => array_fill(0, 1536, 0.5),
            'token_count' => 5,
        ]);

        Http::fake([
            '*' => Http::response([
                'data' => [
                    ['embedding' => array_fill(0, 1536, 0.5)]
                ]
            ], 200),
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [
                    ['text' => 'Response']
                ]
            ], 200),
        ]);

        $result = $this->service->generateResponse($persona, 'Test', []);

        $this->assertContains($chunk->id, $result['chunk_ids']);
    }
}