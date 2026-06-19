<?php

namespace App\Jobs;

use App\Models\Conversation;
use App\Models\UserMemory;
use App\Services\MemoryExtractionService;
use App\Services\MemoryRetrievalService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

/**
 * ExtractConversationMemoriesJob.
 *
 * Extracts and persists memories after a conversation ends.
 */
class ExtractConversationMemoriesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * The number of times the job may be attempted.
     *
     * @var int
     */
    public int $tries = 3;

    /**
     * The conversation instance.
     *
     * @var Conversation
     */
    public Conversation $conversation;

    /**
     * Create a new job instance.
     */
    public function __construct(Conversation $conversation)
    {
        $this->conversation = $conversation;
        $this->onQueue('memories');
    }

    /**
     * Backoff schedule for retries.
     *
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [30, 120, 300];
    }

    /**
     * Execute the job.
     */
    public function handle(
        MemoryExtractionService $extractionService,
        MemoryRetrievalService $retrievalService
    ): void {
        try {
            $user = $this->conversation->user;
            if (!$user || !($user->activePlan?->has_memory_feature ?? false)) {
                return;
            }

            // Get messages in chronological order
            $messages = $this->conversation->messages()
                ->orderBy('created_at', 'asc')
                ->get();

            if ($messages->isEmpty()) {
                return;
            }

            $transcript = $messages->map(fn($msg) => [
                'role' => $msg->role,
                'content' => $msg->content,
            ])->toArray();

            // Extract facts
            $extracted = $extractionService->extractFromTranscript($transcript);

            if (empty($extracted)) {
                return;
            }

            $userId = $this->conversation->user_id;
            $memorialId = $this->conversation->persona_id; // Mapping to memorial_id

            foreach ($extracted as $memory) {
                try {
                    $embedding = $this->generateEmbedding($memory['content']);

                    // SECURITY: Ensure `where('user_id', ...)` is the FIRST clause in database interactions
                    UserMemory::where('user_id', $userId)
                        ->updateOrCreate(
                            [
                                'user_id' => $userId,
                                'memorial_id' => $memorialId,
                                'content' => $memory['content'],
                            ],
                            [
                                'memory_type' => $memory['type'],
                                'importance' => $memory['importance'],
                                'conversation_id' => $this->conversation->id,
                                'embedding' => $embedding,
                            ]
                        );
                } catch (\Throwable $e) {
                    Log::error('ExtractConversationMemoriesJob: Individual memory save failed: ' . $e->getMessage());
                }
            }

            // Invalidate retrieval cache
            $retrievalService->invalidateCache($userId, $memorialId);
        } catch (\Throwable $e) {
            Log::error('ExtractConversationMemoriesJob: Processing failed: ' . $e->getMessage());
        }
    }

    /**
     * Generate an embedding vector.
     *
     * @param string $content
     * @return array<int, float>
     */
    private function generateEmbedding(string $content): array
    {
        return app(MemoryExtractionService::class)->generateEmbedding($content);
    }
}
