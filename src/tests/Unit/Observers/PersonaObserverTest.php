<?php

namespace Tests\Unit\Observers;

use App\Models\MemoryChunk;
use App\Models\Persona;
use App\Models\User;
use App\Observers\PersonaObserver;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PersonaObserverTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Persona::observe(PersonaObserver::class);
    }

    public function test_deleted_persona_purges_embeddings(): void
    {
        $user = User::factory()->create();
        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $vectorString = '[' . implode(',', array_fill(0, 1536, 0.5)) . ']';
        DB::statement(
            "INSERT INTO memory_chunks (id, persona_id, source_type, raw_text, embedding, token_count)
             VALUES (?, ?, ?, ?, ?::vector, ?)",
            [(string) \Illuminate\Support\Str::uuid(), $persona->id, 'whatsapp', 'Test memory', $vectorString, 50]
        );

        $this->assertEquals(1, MemoryChunk::where('persona_id', $persona->id)->count());

        $persona->delete();

        $this->assertEquals(0, MemoryChunk::where('persona_id', $persona->id)->count());
    }

    public function test_deleted_persona_purges_multiple_embeddings(): void
    {
        $user = User::factory()->create();
        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $vectorString = '[' . implode(',', array_fill(0, 1536, 0.5)) . ']';
            DB::statement(
                "INSERT INTO memory_chunks (id, persona_id, source_type, raw_text, embedding, token_count)
                 VALUES (?, ?, ?, ?, ?::vector, ?)",
                [(string) \Illuminate\Support\Str::uuid(), $persona->id, 'whatsapp', "Memory {$i}", $vectorString, 50]
            );
        }

        $persona->delete();

        $this->assertEquals(0, MemoryChunk::where('persona_id', $persona->id)->count());
    }

    public function test_soft_deleted_persona_does_not_purge_embeddings(): void
    {
        $user = User::factory()->create();
        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $vectorString = '[' . implode(',', array_fill(0, 1536, 0.5)) . ']';
        DB::statement(
            "INSERT INTO memory_chunks (id, persona_id, source_type, raw_text, embedding, token_count)
             VALUES (?, ?, ?, ?, ?::vector, ?)",
            [(string) \Illuminate\Support\Str::uuid(), $persona->id, 'whatsapp', 'Test memory', $vectorString, 50]
        );

        $personaId = $persona->id;
        $persona->delete();

        $this->assertEquals(1, MemoryChunk::withTrashed()->where('persona_id', $personaId)->count());
    }

    public function test_force_deleted_persona_purges_embeddings(): void
    {
        $user = User::factory()->create();
        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $vectorString = '[' . implode(',', array_fill(0, 1536, 0.5)) . ']';
        DB::statement(
            "INSERT INTO memory_chunks (id, persona_id, source_type, raw_text, embedding, token_count)
             VALUES (?, ?, ?, ?, ?::vector, ?)",
            [(string) \Illuminate\Support\Str::uuid(), $persona->id, 'whatsapp', 'Test memory', $vectorString, 50]
        );

        $personaId = $persona->id;
        $persona->delete();
        Persona::withTrashed()->find($personaId)->forceDelete();

        $this->assertEquals(0, MemoryChunk::withTrashed()->where('persona_id', $personaId)->count());
    }

    public function test_deleted_persona_with_no_embeddings_does_not_error(): void
    {
        $user = User::factory()->create();
        $persona = Persona::create([
            'user_id' => $user->id,
            'name' => 'Empty Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $persona->delete();

        $this->assertTrue(true);
    }
}