<?php

namespace Tests\Unit\Console\Commands;

use App\Console\Commands\DataRetentionCommand;
use App\Models\ApiUsageLog;
use App\Models\AudioSample;
use App\Models\Conversation;
use App\Models\Persona;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataRetentionCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_shows_records_to_delete(): void
    {
        $this->artisan('voicra:data-retention')
            ->assertSuccessful()
            ->expectsOutput('Dry-run mode. Use --force to execute.');
    }

    public function test_dry_run_does_not_delete_records(): void
    {
        $user = User::factory()->create();

        ApiUsageLog::create([
            'user_id' => $user->id,
            'service' => 'openai',
            'operation' => 'embed',
            'created_at' => now()->subMonths(30),
        ]);

        $this->artisan('voicra:data-retention');

        $this->assertEquals(1, ApiUsageLog::count());
    }

    public function test_force_delete_removes_old_api_logs(): void
    {
        $user = User::factory()->create();

        ApiUsageLog::create([
            'user_id' => $user->id,
            'service' => 'openai',
            'operation' => 'embed',
            'created_at' => now()->subMonths(30),
        ]);

        ApiUsageLog::create([
            'user_id' => $user->id,
            'service' => 'openai',
            'operation' => 'embed',
            'created_at' => now()->subMonths(10),
        ]);

        $this->artisan('voicra:data-retention', ['--force' => true])
            ->assertSuccessful()
            ->expectsOutput('Starting data retention purge');

        $this->assertEquals(1, ApiUsageLog::count());
    }

    public function test_abandoned_audio_samples_are_deleted(): void
    {
        $user = User::factory()->create();

        AudioSample::create([
            'persona_id' => 'deleted-persona-id',
            'storage_path' => 'test/sample.mp3',
            'status' => 'transcribed',
            'created_at' => now()->subMonths(25),
        ]);

        AudioSample::create([
            'persona_id' => 'another-deleted-id',
            'storage_path' => 'test/sample2.mp3',
            'status' => 'transcribed',
            'created_at' => now()->subMonths(30),
        ]);

        $this->artisan('voicra:data-retention', ['--force' => true]);

        $this->assertEquals(0, AudioSample::count());
    }

    public function test_active_audio_samples_are_preserved(): void
    {
        $user = User::factory()->create();
        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'Test',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        AudioSample::create([
            'persona_id' => $persona->id,
            'storage_path' => 'test/sample.mp3',
            'status' => 'transcribed',
            'created_at' => now()->subMonths(5),
        ]);

        $this->artisan('voicra:data-retention', ['--force' => true]);

        $this->assertEquals(1, AudioSample::count());
    }

    public function test_soft_deleted_personas_force_deleted_after_6_months(): void
    {
        $user = User::factory()->create();

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'Deleted Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $persona->delete();

        $this->artisan('voicra:data-retention', ['--force' => true]);

        $this->assertNull(Persona::withTrashed()->find($persona->id));
    }

    public function test_recently_soft_deleted_personas_preserved(): void
    {
        $user = User::factory()->create();

        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'Recently Deleted',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $persona->delete();

        $this->artisan('voicra:data-retention', ['--force' => true]);

        $this->assertNotNull(Persona::withTrashed()->find($persona->id));
    }

    public function test_abandoned_conversations_deleted(): void
    {
        Conversation::create([
            'user_id' => 999,
            'persona_id' => 'deleted-persona-id',
            'started_at' => now()->subMonths(26),
            'session_number' => 1,
        ]);

        $this->artisan('voicra:data-retention', ['--force' => true]);

        $this->assertEquals(0, Conversation::count());
    }

    public function test_conversation_with_active_persona_preserved(): void
    {
        $user = User::factory()->create();
        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'Active Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        Conversation::create([
            'user_id' => $user->id,
            'persona_id' => $persona->id,
            'started_at' => now()->subMonths(20),
            'session_number' => 1,
        ]);

        $this->artisan('voicra:data-retention', ['--force' => true]);

        $this->assertEquals(1, Conversation::count());
    }
}