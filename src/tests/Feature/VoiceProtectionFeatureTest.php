<?php

namespace Tests\Feature;

use App\Models\AudioSample;
use App\Models\Persona;
use App\Models\ProtectedVoiceSample;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class VoiceProtectionFeatureTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        \Spatie\Activitylog\Models\Activity::unsetEventDispatcher();
    }

    public function test_voice_cloning_blocked_when_celebrity_voice_detected(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'Deceased Person',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        ProtectedVoiceSample::create([
            'celebrity_name' => 'Famous Celebrity',
            'category' => 'celebrity',
            'storage_path' => 'protected/celebrity.mp3',
            'audio_hash' => hash('sha256', 'celebrity_voice_audio'),
            'voice_embedding' => array_fill(0, 1024, 0.8),
            'is_active' => true,
            'verified_at' => now(),
        ]);

        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio.mp3', 'celebrity_voice_audio');

        AudioSample::create([
            'persona_id' => $persona->id,
            'original_filename' => 'audio.mp3',
            'storage_path' => 'test/audio.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 60,
            'whisper_confidence' => 0.85,
        ]);

        config(['voicra.protection.enabled' => true]);

        Http::fake([
            '*' => Http::response(['embedding' => array_fill(0, 1024, 0.8)], 200),
        ]);

        $response = $this->actingAs($user)->postJson('/api/voice/clone', [
            'persona_id' => $persona->id,
            'audio_paths' => ['test/audio.mp3'],
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'error' => 'voice_protected',
            ]);
    }

    public function test_voice_cloning_allowed_when_no_celebrity_match(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test2@example.com',
            'password' => bcrypt('password'),
        ]);

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'My Loved One',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        Storage::fake('s3');
        Storage::disk('s3')->put('test/my_audio.mp3', 'my_voice_content');

        AudioSample::create([
            'persona_id' => $persona->id,
            'original_filename' => 'my_audio.mp3',
            'storage_path' => 'test/my_audio.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 60,
            'whisper_confidence' => 0.85,
        ]);

        config(['voicra.protection.enabled' => true]);

        Http::fake([
            'api.elevenlabs.io/*' => Http::response(['voice_id' => 'new_voice_123'], 200),
        ]);

        $response = $this->actingAs($user)->postJson('/api/voice/clone', [
            'persona_id' => $persona->id,
            'audio_paths' => ['test/my_audio.mp3'],
        ]);

        $response->assertStatus(200);
        $this->assertNotNull($persona->fresh()->eleven_voice_id);
    }

    public function test_protection_can_be_disabled(): void
    {
        config(['voicra.protection.enabled' => false]);

        $user = User::create([
            'name' => 'Test User',
            'email' => 'test3@example.com',
            'password' => bcrypt('password'),
        ]);

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        Storage::fake('s3');
        Storage::disk('s3')->put('test/any_audio.mp3', 'any_content');

        AudioSample::create([
            'persona_id' => $persona->id,
            'original_filename' => 'any_audio.mp3',
            'storage_path' => 'test/any_audio.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 60,
            'whisper_confidence' => 0.85,
        ]);

        Http::fake([
            'api.elevenlabs.io/*' => Http::response(['voice_id' => 'voice_123'], 200),
        ]);

        $response = $this->actingAs($user)->postJson('/api/voice/clone', [
            'persona_id' => $persona->id,
            'audio_paths' => ['test/any_audio.mp3'],
        ]);

        $response->assertStatus(200);
    }

    public function test_audio_quality_check_prevents_poor_audio(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test4@example.com',
            'password' => bcrypt('password'),
        ]);

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        Storage::fake('s3');
        Storage::disk('s3')->put('test/poor_audio.mp3', 'content');

        AudioSample::create([
            'persona_id' => $persona->id,
            'original_filename' => 'poor_audio.mp3',
            'storage_path' => 'test/poor_audio.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 5,
            'whisper_confidence' => 0.40,
        ]);

        config(['voicra.voice_clone.min_total_duration_seconds' => 30]);

        $response = $this->actingAs($user)->postJson('/api/voice/clone', [
            'persona_id' => $persona->id,
            'audio_paths' => ['test/poor_audio.mp3'],
        ]);

        $response->assertStatus(422)
            ->assertJsonFragment([
                'message' => 'Insufficient audio duration',
            ]);
    }

    public function test_protected_voices_list_accessible_to_admin(): void
    {
        $admin = \App\Models\AdminUser::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
        ]);

        ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => 'celebrity',
            'storage_path' => 'protected/test.mp3',
            'is_active' => true,
            'verified_at' => now(),
        ]);

        $response = $this->actingAs($admin, 'admin')
            ->getJson('/api/admin/protected-voices');

        $response->assertStatus(200)
            ->assertJsonCount(1);
    }

    public function test_non_admin_cannot_access_protected_voices(): void
    {
        $user = User::create([
            'name' => 'Regular User',
            'email' => 'user@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($user)
            ->getJson('/api/admin/protected-voices');

        $response->assertStatus(403);
    }
}