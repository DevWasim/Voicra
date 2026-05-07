<?php

namespace Tests\Feature;

use App\Models\AudioSample;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PersonaFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_persona(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($user)->postJson('/api/personas', [
            'name' => 'My Mother',
            'relationship' => 'parent',
            'date_of_birth' => '1960-01-01',
            'date_of_death' => '2023-01-01',
        ]);

        $response->assertStatus(201)
            ->assertJsonFragment([
                'name' => 'My Mother',
                'relationship' => 'parent',
            ]);

        $this->assertDatabaseHas('personas', [
            'user_id' => $user->id,
            'name' => 'My Mother',
        ]);
    }

    public function test_user_can_upload_audio_for_persona(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test2@example.com',
            'password' => bcrypt('password'),
        ]);

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'My Father',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        Storage::fake('s3');

        $response = $this->actingAs($user)->postJson('/api/personas/' . $persona->id . '/audio', [
            'audio' => 'data:audio/mp3;base64,test_content',
        ]);

        $response->assertStatus(201);

        $this->assertDatabaseHas('audio_samples', [
            'persona_id' => $persona->id,
        ]);
    }

    public function test_user_can_only_own_personas(): void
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

        $response = $this->actingAs($user2)->getJson('/api/personas/' . $persona->id);

        $response->assertStatus(403);
    }

    public function test_persona_list_only_shows_user_personas(): void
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

        Persona::create([
            'user_id' => $user1->id,
            'name' => 'User1 Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        Persona::create([
            'user_id' => $user2->id,
            'name' => 'User2 Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $response = $this->actingAs($user1)->getJson('/api/personas');

        $response->assertStatus(200)
            ->assertJsonCount(1)
            ->assertJsonFragment(['name' => 'User1 Persona']);
    }

    public function test_user_can_delete_own_persona(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'To Delete',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $response = $this->actingAs($user)->deleteJson('/api/personas/' . $persona->id);

        $response->assertStatus(204);

        $this->assertSoftDeleted('personas', [
            'id' => $persona->id,
        ]);
    }

    public function test_persona_requires_valid_relationship(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        $response = $this->actingAs($user)->postJson('/api/personas', [
            'name' => 'Test',
            'relationship' => 'invalid_relationship',
        ]);

        $response->assertStatus(422);
    }

    public function test_persona_with_audio_samples_can_be_cloned(): void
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
            'storage_path' => 'test/audio1.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 60,
            'whisper_confidence' => 0.85,
        ]);

        $this->assertTrue($persona->audioSamples()->count() > 0);
        $this->assertTrue($persona->hasVoice());
    }

    public function test_persona_can_have_profile_photo(): void
    {
        $user = User::create([
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
        ]);

        Storage::fake('public');

        $response = $this->actingAs($user)->postJson('/api/personas', [
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'photo' => 'data:image/jpeg;base64,test',
        ]);

        $response->assertStatus(201);
    }
}