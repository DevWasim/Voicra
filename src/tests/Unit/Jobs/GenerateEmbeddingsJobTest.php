<?php

namespace Tests\Unit\Jobs;

use App\Jobs\GenerateEmbeddingsJob;
use App\Models\Persona;
use App\Models\User;
use App\Services\EmbeddingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

class GenerateEmbeddingsJobTest extends TestCase
{
    use RefreshDatabase;

    private Persona $persona;
    private array $chunks;

    protected function setUp(): void
    {
        parent::setUp();

        $this->persona = Persona::create([
            'user_id' => User::factory()->create()->id,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'ready',
        ]);

        $this->chunks = [
            ['raw_text' => 'Memory chunk 1', 'token_count' => 50, 'metadata' => ['source' => 'whatsapp']],
            ['raw_text' => 'Memory chunk 2', 'token_count' => 60, 'metadata' => ['source' => 'messenger']],
        ];
    }

    public function test_embeds_and_stores_chunks(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'data' => [
                    ['embedding' => array_fill(0, 1536, 0.5)],
                    ['embedding' => array_fill(0, 1536, 0.6)],
                ],
            ], 200),
        ]);

        $job = new GenerateEmbeddingsJob($this->persona, $this->chunks, 'whatsapp');
        $job->handle(new EmbeddingService());

        $chunks = DB::table('memory_chunks')->where('persona_id', $this->persona->id)->get();

        $this->assertEquals(2, $chunks->count());
        $this->assertEquals('Memory chunk 1', $chunks->first()->raw_text);
    }

    public function test_chunks_larger_than_50_are_batched(): void
    {
        Http::fakeSequence()
            ->push(['data' => array_fill(0, 50, ['embedding' => array_fill(0, 1536, 0.5)])])
            ->push(['data' => array_fill(0, 50, ['embedding' => array_fill(0, 1536, 0.5)])])
            ->push(['data' => array_fill(0, 20, ['embedding' => array_fill(0, 1536, 0.5)])]);

        $largeChunks = [];
        for ($i = 0; $i < 120; $i++) {
            $largeChunks[] = [
                'raw_text' => "Memory {$i}",
                'token_count' => 50,
                'metadata' => ['index' => $i],
            ];
        }

        $job = new GenerateEmbeddingsJob($this->persona, $largeChunks, 'whatsapp');
        $job->handle(new EmbeddingService());

        $count = DB::table('memory_chunks')->where('persona_id', $this->persona->id)->count();

        $this->assertEquals(120, $count);
    }

    public function test_exactly_50_chunks_single_batch(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'data' => array_fill(0, 50, ['embedding' => array_fill(0, 1536, 0.5)]),
            ], 200),
        ]);

        $chunks = array_fill(0, 50, [
            'raw_text' => 'Test chunk',
            'token_count' => 50,
            'metadata' => [],
        ]);

        $job = new GenerateEmbeddingsJob($this->persona, $chunks, 'whatsapp');
        $job->handle(new EmbeddingService());

        $count = DB::table('memory_chunks')->where('persona_id', $this->persona->id)->count();

        $this->assertEquals(50, $count);
    }

    public function test_stores_source_type(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'data' => [
                    ['embedding' => array_fill(0, 1536, 0.5)],
                ],
            ], 200),
        ]);

        $job = new GenerateEmbeddingsJob($this->persona, [$this->chunks[0]], 'messenger');
        $job->handle(new EmbeddingService());

        $chunk = DB::table('memory_chunks')->where('persona_id', $this->persona->id)->first();

        $this->assertEquals('messenger', $chunk->source_type);
    }

    public function test_stores_metadata(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'data' => [
                    ['embedding' => array_fill(0, 1536, 0.5)],
                ],
            ], 200),
        ]);

        $chunkWithMetadata = [
            'raw_text' => 'Test with metadata',
            'token_count' => 30,
            'metadata' => ['sender' => 'John', 'platform' => 'whatsapp'],
        ];

        $job = new GenerateEmbeddingsJob($this->persona, [$chunkWithMetadata], 'whatsapp');
        $job->handle(new EmbeddingService());

        $stored = DB::table('memory_chunks')->where('persona_id', $this->persona->id)->first();

        $this->assertStringContainsString('John', $stored->metadata);
        $this->assertStringContainsString('whatsapp', $stored->metadata);
    }

    public function test_stores_token_count(): void
    {
        Http::fake([
            'api.openai.com/*' => Http::response([
                'data' => [
                    ['embedding' => array_fill(0, 1536, 0.5)],
                ],
            ], 200),
        ]);

        $chunk = [
            'raw_text' => 'Token count test',
            'token_count' => 125,
            'metadata' => [],
        ];

        $job = new GenerateEmbeddingsJob($this->persona, [$chunk], 'whatsapp');
        $job->handle(new EmbeddingService());

        $stored = DB::table('memory_chunks')->where('persona_id', $this->persona->id)->first();

        $this->assertEquals(125, $stored->token_count);
    }

    public function test_empty_chunks_array_handled(): void
    {
        $job = new GenerateEmbeddingsJob($this->persona, [], 'whatsapp');
        $job->handle(new EmbeddingService());

        $count = DB::table('memory_chunks')->where('persona_id', $this->persona->id)->count();

        $this->assertEquals(0, $count);
    }

    public function test_jobs_are_retryable(): void
    {
        $job = new GenerateEmbeddingsJob($this->persona, $this->chunks, 'whatsapp');

        $this->assertEquals(3, $job->tries);
        $this->assertEquals(300, $job->timeout);
    }

    public function test_job_runs_on_embeddings_queue(): void
    {
        $job = new GenerateEmbeddingsJob($this->persona, $this->chunks, 'whatsapp');

        $this->assertEquals('embeddings', $job->queue);
    }
}