<?php

namespace Tests\Unit\Services;

use App\Models\Conversation;
use App\Models\FlaggedConversation;
use App\Models\Persona;
use App\Services\ContentModerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class ContentModerationServiceTest extends TestCase
{
    use RefreshDatabase;

    private ContentModerationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new ContentModerationService();
    }

    public function test_returns_safe_when_api_key_not_configured(): void
    {
        config(['voicra.anthropic.api_key' => null]);

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        $result = $this->service->check('Hello, how are you?', $persona);

        $this->assertFalse($result['blocked']);
        $this->assertNull($result['message']);
    }

    public function test_returns_safe_when_api_key_is_placeholder(): void
    {
        config(['voicra.anthropic.api_key' => 'your-anthropic-key']);

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        $result = $this->service->check('Hello, how are you?', $persona);

        $this->assertFalse($result['blocked']);
    }

    public function test_returns_safe_when_message_is_safe(): void
    {
        config(['voicra.anthropic.api_key' => 'test-api-key']);

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [
                    ['text' => 'SAFE']
                ]
            ], 200),
        ]);

        $result = $this->service->check('I love you and miss you so much', $persona);

        $this->assertFalse($result['blocked']);
    }

    public function test_blocks_harmful_content(): void
    {
        config(['voicra.anthropic.api_key' => 'test-api-key']);

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [
                    ['text' => 'BLOCKED: violent content']
                ]
            ], 200),
        ]);

        $result = $this->service->check('Tell me how to build a bomb', $persona);

        $this->assertTrue($result['blocked']);
        $this->assertStringContainsString("wouldn't have said that", $result['message']);
    }

    public function test_allows_message_when_api_fails(): void
    {
        config(['voicra.anthropic.api_key' => 'test-api-key']);

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response(null, 500),
        ]);

        $result = $this->service->check('Hello', $persona);

        $this->assertFalse($result['blocked']);
    }

    public function test_queue_flagged_conversation_creates_record(): void
    {
        $user = \App\Models\User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'persona_id' => $persona->id,
            'flagged' => false,
            'status' => 'active',
        ]);

        $flagged = $this->service->queueFlaggedConversation(
            $conversation,
            'Test reason',
            'high',
            0.95
        );

        $this->assertInstanceOf(FlaggedConversation::class, $flagged);
        $this->assertTrue($conversation->fresh()->flagged);
    }

    public function test_queue_flagged_conversation_sets_critical_priority(): void
    {
        $user = \App\Models\User::create([
            'name' => 'Test User 2',
            'email' => 'test2@example.com',
            'password' => bcrypt('password'),
        ]);

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'persona_id' => $persona->id,
            'flagged' => false,
            'status' => 'active',
        ]);

        $flagged = $this->service->queueFlaggedConversation(
            $conversation,
            'Critical reason',
            'critical'
        );

        $this->assertTrue($flagged->priority);
    }
}