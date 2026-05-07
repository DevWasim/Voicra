<?php

namespace Tests\Feature;

use App\Models\AudioSample;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AudioUploadFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_upload_audio(): void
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

        Storage::fake('s3');
        $content = str_repeat('fake_audio_data', 1000);

        $response = $this->actingAs($user)->postJson('/api/audio/upload', [
            'persona_id' => $persona->id,
            'audio' => base64_encode($content),
            'filename' => 'voice_message.mp3',
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('audio_samples', [
            'persona_id' => $persona->id,
            'status' => 'pending',
        ]);
    }

    public function test_audio_file_size_validation(): void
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

        config(['voicra.audio_upload.max_size_mb' => 1]);

        $largeContent = str_repeat('x', 2 * 1024 * 1024);

        $response = $this->actingAs($user)->postJson('/api/audio/upload', [
            'persona_id' => $persona->id,
            'audio' => base64_encode($largeContent),
            'filename' => 'large.mp3',
        ]);

        $response->assertStatus(422)
            ->assertJsonFragment(['File too large']);
    }

    public function test_unsupported_audio_format_rejected(): void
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

        $response = $this->actingAs($user)->postJson('/api/audio/upload', [
            'persona_id' => $persona->id,
            'audio' => base64_encode('test'),
            'filename' => 'test.exe',
        ]);

        $response->assertStatus(422);
    }

    public function test_audio_is_transcribed_after_upload(): void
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

        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio.mp3', 'audio_content');

        Http::fake([
            'whisper:9000/*' => Http::response([
                'text' => 'This is a transcribed message',
                'confidence' => 0.92,
                'duration' => 15.5,
                'segments' => [],
                'language' => 'en',
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson('/api/audio/upload', [
            'persona_id' => $persona->id,
            'audio' => base64_encode('audio_content'),
            'filename' => 'audio.mp3',
        ]);

        $response->assertStatus(201);

        $sample = AudioSample::where('persona_id', $persona->id)->first();
        $this->assertEquals('transcribed', $sample->status);
        $this->assertEquals('This is a transcribed message', $sample->transcription_text);
    }

    public function test_audio_upload_creates_memory_chunk(): void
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

        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio.mp3', 'audio_content');

        Http::fake([
            'whisper:9000/*' => Http::response([
                'text' => 'Transcribed text',
                'confidence' => 0.9,
                'duration' => 10,
            ], 200),
        ]);

        $this->actingAs($user)->postJson('/api/audio/upload', [
            'persona_id' => $persona->id,
            'audio' => base64_encode('audio_content'),
            'filename' => 'audio.mp3',
        ]);

        $this->assertDatabaseHas('memory_chunks', [
            'persona_id' => $persona->id,
            'source_type' => 'audio_transcript',
        ]);
    }

    public function test_user_cannot_upload_to_other_user_persona(): void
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

        Storage::fake('s3');

        $response = $this->actingAs($user2)->postJson('/api/audio/upload', [
            'persona_id' => $persona->id,
            'audio' => base64_encode('test'),
            'filename' => 'test.mp3',
        ]);

        $response->assertStatus(403);
    }

    public function test_audio_quality_is_checked(): void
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

        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio.mp3', 'audio_content');

        Http::fake([
            'whisper:9000/*' => Http::response([
                'text' => 'Low quality audio',
                'confidence' => 0.50,
                'duration' => 5,
            ], 200),
        ]);

        $response = $this->actingAs($user)->postJson('/api/audio/upload', [
            'persona_id' => $persona->id,
            'audio' => base64_encode('audio_content'),
            'filename' => 'audio.mp3',
        ]);

        $sample = AudioSample::where('persona_id', $persona->id)->first();
        $this->assertEquals(0.50, $sample->whisper_confidence);
    }

    public function test_audio_samples_list_for_persona(): void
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

        AudioSample::create([
            'persona_id' => $persona->id,
            'storage_path' => 'test/1.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 30,
            'whisper_confidence' => 0.85,
        ]);

        AudioSample::create([
            'persona_id' => $persona->id,
            'storage_path' => 'test/2.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 45,
            'whisper_confidence' => 0.90,
        ]);

        $response = $this->actingAs($user)->getJson('/api/personas/' . $persona->id . '/audio-samples');

        $response->assertStatus(200)
            ->assertJsonCount(2);
    }

    public function test_audio_can_be_deleted(): void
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

        $sample = AudioSample::create([
            'persona_id' => $persona->id,
            'storage_path' => 'test/to_delete.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 30,
        ]);

        $response = $this->actingAs($user)
            ->deleteJson('/api/audio-samples/' . $sample->id);

        $response->assertStatus(204);

        $this->assertSoftDeleted('audio_samples', ['id' => $sample->id]);
    }

    public function test_voice_protection_check_on_audio_upload(): void
    {
        \App\Models\ProtectedVoiceSample::create([
            'celebrity_name' => 'Famous Voice',
            'category' => 'celebrity',
            'storage_path' => 'protected/famous.mp3',
            'audio_hash' => hash('sha256', 'famous_voice_data'),
            'voice_embedding' => array_fill(0, 1024, 0.9),
            'is_active' => true,
            'verified_at' => now(),
        ]);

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

        Storage::fake('s3');
        Storage::disk('s3')->put('test/suspicious.mp3', 'famous_voice_data');

        Http::fake([
            'api.elevenlabs.io/*' => Http::response(['embedding' => array_fill(0, 1024, 0.9)], 200),
        ]);

        config(['voicra.protection.enabled' => true]);

        $response = $this->actingAs($user)->postJson('/api/audio/upload', [
            'persona_id' => $persona->id,
            'audio' => base64_encode('famous_voice_data'),
            'filename' => 'suspicious.mp3',
        ]);

        $response->assertStatus(403)
            ->assertJsonFragment(['error' => 'voice_protected']);
    }
}