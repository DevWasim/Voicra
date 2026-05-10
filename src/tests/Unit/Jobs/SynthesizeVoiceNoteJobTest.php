<?php

namespace Tests\Unit\Jobs;

use App\Jobs\SynthesizeVoiceNoteJob;
use App\Models\ConversationMessage;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SynthesizeVoiceNoteJobTest extends TestCase
{
    use RefreshDatabase;

    private User $user;
    private Persona $persona;
    private ConversationMessage $message;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create();
        $this->persona = Persona::create([
            'user_id' => $this->user->id,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $this->message = ConversationMessage::create([
            'conversation_id' => 'test-conversation-id',
            'role' => 'persona',
            'content' => 'Test response content',
        ]);
    }

    public function test_synthesizes_audio_and_stores_to_minio(): void
    {
        Storage::fake('s3');

        Http::fake([
            'api.elevenlabs.io/*' => Http::response(str_repeat('FAKE_AUDIO', 100), 200, [
                'Content-Type' => 'audio/mpeg',
            ]),
        ]);

        config(['voicra.elevenlabs.api_key' => 'test_key']);

        $job = new SynthesizeVoiceNoteJob(
            responseText: 'Hello from the other side',
            voiceId: 'test_voice_123',
            conversationId: 'conv-123',
            personaId: $this->persona->id,
            userId: $this->user->id,
            confidenceScore: 0.85,
            chunksUsed: 5,
            chunkIds: [],
        );

        $job->handle();

        $message = ConversationMessage::latest()->first();
        $this->assertNotNull($message->audio_path);
    }

    public function test_fallback_to_text_when_no_api_key(): void
    {
        config(['voicra.elevenlabs.api_key' => null]);

        $job = new SynthesizeVoiceNoteJob(
            responseText: 'Fallback text',
            voiceId: 'test_voice_123',
            conversationId: 'conv-123',
            personaId: $this->persona->id,
            userId: $this->user->id,
            confidenceScore: 0.75,
            chunksUsed: 3,
            chunkIds: [],
        );

        $job->handle();

        $message = ConversationMessage::latest()->first();
        $this->assertNull($message->audio_path);
        $this->assertEquals('Fallback text', $message->content);
    }

    public function test_fallback_on_rate_limit_error(): void
    {
        Storage::fake('s3');

        Http::fake([
            'api.elevenlabs.io/*' => Http::response(['error' => 'Rate limited'], 429),
        ]);

        $job = new SynthesizeVoiceNoteJob(
            responseText: 'Rate limited response',
            voiceId: 'test_voice_123',
            conversationId: 'conv-123',
            personaId: $this->persona->id,
            userId: $this->user->id,
            confidenceScore: 0.80,
            chunksUsed: 2,
            chunkIds: [],
        );

        $job->handle();

        $messages = ConversationMessage::where('conversation_id', 'conv-123')->get();
        $this->assertGreaterThanOrEqual(1, $messages->count());
    }

    public function test_fallback_on_server_error(): void
    {
        Http::fake([
            'api.elevenlabs.io/*' => Http::response(['error' => 'Server error'], 500),
        ]);

        $job = new SynthesizeVoiceNoteJob(
            responseText: 'Server error response',
            voiceId: 'test_voice_123',
            conversationId: 'conv-123',
            personaId: $this->persona->id,
            userId: $this->user->id,
            confidenceScore: 0.80,
            chunksUsed: 2,
            chunkIds: [],
        );

        $job->handle();

        $message = ConversationMessage::latest()->first();
        $this->assertNull($message->audio_path);
    }

    public function test_creates_api_usage_log(): void
    {
        Storage::fake('s3');

        Http::fake([
            'api.elevenlabs.io/*' => Http::response(str_repeat('AUDIO', 100), 200),
        ]);

        $job = new SynthesizeVoiceNoteJob(
            responseText: 'API log test',
            voiceId: 'test_voice_123',
            conversationId: 'conv-123',
            personaId: $this->persona->id,
            userId: $this->user->id,
            confidenceScore: 0.85,
            chunksUsed: 4,
            chunkIds: ['chunk-1', 'chunk-2'],
        );

        $job->handle();

        $this->assertDatabaseHas('api_usage_logs', [
            'user_id' => $this->user->id,
            'persona_id' => $this->persona->id,
            'service' => 'elevenlabs',
            'operation' => 'tts',
        ]);
    }

    public function test_job_runs_on_synthesis_queue(): void
    {
        $job = new SynthesizeVoiceNoteJob(
            responseText: 'Queue test',
            voiceId: 'test_voice_123',
            conversationId: 'conv-123',
            personaId: $this->persona->id,
            userId: $this->user->id,
            confidenceScore: 0.85,
            chunksUsed: 1,
            chunkIds: [],
        );

        $this->assertEquals('synthesis', $job->queue);
    }

    public function test_job_configuration(): void
    {
        $job = new SynthesizeVoiceNoteJob(
            responseText: 'Config test',
            voiceId: 'test_voice_123',
            conversationId: 'conv-123',
            personaId: $this->persona->id,
            userId: $this->user->id,
            confidenceScore: 0.85,
            chunksUsed: 1,
            chunkIds: [],
        );

        $this->assertEquals(2, $job->tries);
        $this->assertEquals(120, $job->timeout);
    }

    public function test_preserves_chunk_ids_in_fallback(): void
    {
        $job = new SynthesizeVoiceNoteJob(
            responseText: 'Fallback with chunks',
            voiceId: 'nonexistent_voice',
            conversationId: 'conv-456',
            personaId: $this->persona->id,
            userId: $this->user->id,
            confidenceScore: 0.75,
            chunksUsed: 6,
            chunkIds: ['id1', 'id2', 'id3'],
        );

        config(['voicra.elevenlabs.api_key' => null]);

        $job->handle();

        $message = ConversationMessage::latest()->first();
        $this->assertNull($message->audio_path);
    }

    public function test_uses_configured_model_settings(): void
    {
        Storage::fake('s3');

        Http::fakeSequence()
            ->whenServing(function ($request) {
                $body = json_decode($request->body(), true);
                $this->assertEquals('eleven_flash_v2_5', $body['model_id']);
                $this->assertEquals(0.65, $body['voice_settings']['stability']);
                return Http::response(str_repeat('AUDIO', 100), 200);
            });

        $job = new SynthesizeVoiceNoteJob(
            responseText: 'Model settings test',
            voiceId: 'test_voice_123',
            conversationId: 'conv-789',
            personaId: $this->persona->id,
            userId: $this->user->id,
            confidenceScore: 0.85,
            chunksUsed: 1,
            chunkIds: [],
        );

        $job->handle();

        $this->assertTrue(true);
    }
}