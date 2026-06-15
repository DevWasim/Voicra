<?php

namespace App\Jobs;

use App\Models\MemoryChunk;
use App\Models\Persona;
use App\Services\EmbeddingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GenerateEmbeddingsJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 300;

    /**
     * @param Persona $persona
     * @param array   $chunks  Array of {raw_text, token_count, metadata}
     * @param string  $sourceType  whatsapp|messenger|sms|letter|audio_transcript|manual
     */
    public function __construct(
        private Persona $persona,
        private array $chunks,
        private string $sourceType
    ) {
        $this->onConnection('redis')->onQueue('embeddings');
    }

    /**
     * OpenAI batch embedding limit — qat'iy 50 item.
     * Nega: OpenAI API rate limiting, cost control, memory management.
     */
    private const OPENAI_BATCH_LIMIT = 50;

    public function handle(EmbeddingService $embeddingService): void
    {
        Log::info("GenerateEmbeddingsJob: Processing {$this->sourceType}", [
            'persona_id' => $this->persona->id,
            'chunk_count' => count($this->chunks),
        ]);

        $batches = array_chunk($this->chunks, self::OPENAI_BATCH_LIMIT);
        $totalInserted = 0;

        foreach ($batches as $batchIndex => $batch) {
            Log::info("GenerateEmbeddingsJob: Processing batch", [
                'persona_id' => $this->persona->id,
                'batch' => $batchIndex + 1,
                'size' => count($batch),
            ]);

            $texts = array_column($batch, 'raw_text');
            $embeddings = $embeddingService->embedBatch($texts);

            DB::transaction(function () use ($embeddings, $batch) {
                foreach ($batch as $index => $chunk) {
                    $vectorString = '[' . implode(',', $embeddings[$index]) . ']';

                    DB::statement(
                        "INSERT INTO memory_chunks (id, persona_id, source_type, raw_text, embedding, metadata, token_count, created_at, updated_at)
                         VALUES (?, ?, ?, ?, ?::vector, ?::jsonb, ?, NOW(), NOW())",
                        [
                            (string) Str::uuid(),
                            $this->persona->id,
                            $this->sourceType,
                            $chunk['raw_text'],
                            $vectorString,
                            json_encode($chunk['metadata'] ?? []),
                            $chunk['token_count'] ?? 0,
                        ]
                    );
                    $totalInserted++;
                }
            });

            usleep(100000);
        }

        Log::info("GenerateEmbeddingsJob: Complete", [
            'persona_id' => $this->persona->id,
            'chunks_stored' => $totalInserted,
        ]);
    }
}
