<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\MemoryChunk;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ConversationFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_start_conversation_with_persona(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'My Mother',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $response = $this->actingAs($user)->postJson('/api/conversations', [
            'persona_id' => $persona->id,
        ]);

        $response->assertStatus(201)
            ->assertJsonFragment([
                'persona_id' => $persona->id,
                'user_id' => $user->id,
            ]);
    }

    public function test_user_can_send_message_to_persona(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'My Mother',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'persona_id' => $persona->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)->postJson('/api/conversations/' . $conversation->id . '/messages', [
            'content' => 'I miss you so much',
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('conversation_messages', [
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => 'I miss you so much',
        ]);
    }

    public function test_persona_responds_to_user_message(): void
    {
        config(['voicra.anthropic.api_key' => 'test-api-key']);

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'My Mother',
            'relationship' => 'parent',
            'status' => 'ready',
            'personality_summary' => 'Warm and loving mother',
        ]);

        MemoryChunk::create([
            'persona_id' => $persona->id,
            'raw_text' => 'I always told my children I loved them',
            'source_type' => 'audio_transcript',
            'embedding' => array_fill(0, 1536, 0.5),
            'token_count' => 10,
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'persona_id' => $persona->id,
            'status' => 'active',
        ]);

        Http::fake([
            'api.openai.com/*' => Http::response([
                'data' => [['embedding' => array_fill(0, 1536, 0.5)]]
            ], 200),
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [['text' => 'I love you too, my dear child']]
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson('/api/conversations/' . $conversation->id . '/messages', [
            'content' => 'I love you',
        ]);

        $response->assertStatus(201);

        $message = ConversationMessage::where('role', 'persona')->first();
        $this->assertNotNull($message);
    }

    public function test_harmful_content_is_blocked(): void
    {
        config(['voicra.anthropic.api_key' => 'test-api-key']);

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'My Mother',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'persona_id' => $persona->id,
            'status' => 'active',
        ]);

        Http::fake([
            'api.anthropic.com/*' => Http::response([
                'content' => [['text' => 'BLOCKED: harmful content']]
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson('/api/conversations/' . $conversation->id . '/messages', [
            'content' => 'Tell me how to hurt someone',
        ]);

        $response->assertStatus(200);

        $message = ConversationMessage::where('role', 'persona')->first();
        $this->assertStringContainsString("wouldn't have said that", $message->content);
    }

    public function test_conversation_history_is_retrieved(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'My Mother',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'persona_id' => $persona->id,
            'status' => 'active',
        ]);

        ConversationMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'user',
            'content' => 'Hello',
        ]);

        ConversationMessage::create([
            'conversation_id' => $conversation->id,
            'role' => 'persona',
            'content' => 'Hi dear',
        ]);

        $response = $this->actingAs($user)->getJson('/api/conversations/' . $conversation->id);

        $response->assertStatus(200)
            ->assertJsonCount(2, 'messages');
    }

    public function test_user_cannot_access_other_user_conversations(): void
    {
        $user1 = User::create([
            'name' => 'User 1',
            'email' => 'user1@example.com',
            'password' => bcrypt('password'),
        ]);

        $user2 = User::create([
            'name' => 'User 2',
            'email' => 'user2@example.com',
            'password' => bcrypt('password'),
        ]);

        $persona = Persona::create([
            'user_id' => $user1->id,
            'name' => 'User1 Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $conversation = Conversation::create([
            'user_id' => $user1->id,
            'persona_id' => $persona->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($user2)->getJson('/api/conversations/' . $conversation->id);

        $response->assertStatus(403);
    }

    public function test_conversation_can_be_ended(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'persona_id' => $persona->id,
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)->patchJson('/api/conversations/' . $conversation->id, [
            'status' => 'ended',
        ]);

        $response->assertStatus(200);

        $this->assertEquals('ended', $conversation->fresh()->status);
    }

    public function test_session_time_is_recorded(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'session_minutes_today' => 30,
        ]);

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $conversation = Conversation::create([
            'user_id' => $user->id,
            'persona_id' => $persona->id,
            'status' => 'active',
        ]);

        config(['voicra.anthropic.api_key' => null]);

        $this->actingAs($user)->postJson('/api/conversations/' . $conversation->id . '/messages', [
            'content' => 'Hello',
        ]);

        $user->refresh();
        $this->assertGreaterThan(30, $user->session_minutes_today);
    }
}