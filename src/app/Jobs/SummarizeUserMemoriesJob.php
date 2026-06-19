<?php

namespace App\Jobs;

use App\Models\User;
use App\Models\UserMemory;
use App\Services\ApiKeyResolver;
use App\Services\MemoryExtractionService;
use App\Services\MemoryRetrievalService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * SummarizeUserMemoriesJob.
 *
 * Condenses user memories monthly if a user has more than 50 memories for a memorial.
 */
class SummarizeUserMemoriesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /**
     * Number of tries.
     *
     * @var int
     */
    public int $tries = 2;

    /**
     * Timeout in seconds.
     *
     * @var int
     */
    public int $timeout = 600;

    /**
     * Execute the job.
     */
    public function handle(
        ApiKeyResolver $keys,
        MemoryExtractionService $extractionService,
        MemoryRetrievalService $retrievalService
    ): void {
        $groqKey = $keys->groqKey();
        if (empty($groqKey) || str_contains($groqKey, 'your-groq')) {
            Log::warning('SummarizeUserMemoriesJob: Groq API key is missing or invalid.');
            return;
        }

        // SECURITY: Scan users and query memories ensuring `where('user_id', ...)` is always the first where clause.
        $users = User::all();

        foreach ($users as $user) {
            try {
                // Find all memorials for this user with > 50 memories
                $memorialIds = UserMemory::where('user_id', $user->id)
                    ->select('memorial_id')
                    ->groupBy('memorial_id')
                    ->havingRaw('COUNT(*) > 50')
                    ->pluck('memorial_id');

                foreach ($memorialIds as $memorialId) {
                    $this->consolidateUserMemories($user->id, $memorialId, $groqKey, $extractionService, $retrievalService);
                }
            } catch (\Throwable $e) {
                Log::error("SummarizeUserMemoriesJob: Error processing user {$user->id}: " . $e->getMessage());
            }
        }
    }

    /**
     * Consolidate memories for a specific user and memorial.
     */
    private function consolidateUserMemories(
        int $userId,
        $memorialId,
        string $groqKey,
        MemoryExtractionService $extractionService,
        MemoryRetrievalService $retrievalService
    ): void {
        try {
            // SECURITY: Ensure `where('user_id', ...)` is the first where clause
            $memories = UserMemory::where('user_id', $userId)
                ->where('memorial_id', $memorialId)
                ->get();

            if ($memories->count() <= 50) {
                return;
            }

            $factsText = $memories->map(fn($m) => "- [{$m->memory_type}] {$m->content} (importance: {$m->importance})")->implode("\n");

            $systemPrompt = <<<'PROMPT'
You are a memory consolidation engine. Your task is to analyze a list of facts about a user and return a condensed list of 20 or fewer high-importance facts.

RULES:
1. Return at most 20 facts.
2. Group and merge redundant facts (e.g. if the user loves coffee and coffee is their favorite drink, merge into "User loves coffee").
3. Assign an updated importance score between 0.00 and 1.00.
4. Classify each memory into exactly one of: personal_fact, preference, emotional_context, relationship, life_event.

Return ONLY a raw JSON array of objects. No markdown formatting, no code block backticks (like ```json), no preamble, and no explanation.
Each object must have exactly these keys: "type", "content", "importance".
PROMPT;

            $response = Http::withHeaders([
                'Authorization' => "Bearer {$groqKey}",
                'Content-Type' => 'application/json',
            ])->timeout(90)->post('https://api.groq.com/openai/v1/chat/completions', [
                'model' => 'llama-3.3-70b-versatile',
                'messages' => [
                    ['role' => 'system', 'content' => $systemPrompt],
                    ['role' => 'user', 'content' => "Facts:\n{$factsText}"],
                ],
                'temperature' => 0.1,
            ]);

            if ($response->failed()) {
                Log::error('SummarizeUserMemoriesJob: Groq API call failed: ' . $response->body());
                return;
            }

            $rawContent = $response->json('choices.0.message.content', '');
            
            // Clean up code block fences
            $cleaned = trim($rawContent);
            if (str_starts_with($cleaned, '```')) {
                $cleaned = preg_replace('/^```(?:json)?\s*/i', '', $cleaned);
                $cleaned = preg_replace('/\s*```$/', '', $cleaned);
            }
            $cleaned = trim($cleaned);

            $data = json_decode($cleaned, true);

            if (!is_array($data)) {
                Log::error('SummarizeUserMemoriesJob: Invalid JSON: ' . $rawContent);
                return;
            }

            $allowedTypes = ['personal_fact', 'preference', 'emotional_context', 'relationship', 'life_event'];
            $condensedContents = [];

            DB::transaction(function () use ($userId, $memorialId, $data, $allowedTypes, $extractionService, &$condensedContents) {
                foreach ($data as $item) {
                    if (isset($item['type'], $item['content'], $item['importance'])
                        && in_array($item['type'], $allowedTypes, true)
                    ) {
                        $content = trim($item['content']);
                        $condensedContents[] = $content;

                        try {
                            $embedding = $extractionService->generateEmbedding($content);

                            // SECURITY: Ensure `where('user_id', ...)` is the first where clause
                            UserMemory::where('user_id', $userId)
                                ->updateOrCreate(
                                    [
                                        'user_id' => $userId,
                                        'memorial_id' => $memorialId,
                                        'content' => $content,
                                    ],
                                    [
                                        'memory_type' => $item['type'],
                                        'importance' => (float) $item['importance'],
                                        'embedding' => $embedding,
                                    ]
                                );
                        } catch (\Throwable $ex) {
                            Log::error('SummarizeUserMemoriesJob: Failed to save condensed memory: ' . $ex->getMessage());
                        }
                    }
                }

                // Delete replaced low-importance original memories
                if (!empty($condensedContents)) {
                    // SECURITY: Ensure `where('user_id', ...)` is the first where clause
                    UserMemory::where('user_id', $userId)
                        ->where('memorial_id', $memorialId)
                        ->whereNotIn('content', $condensedContents)
                        ->where('importance', '<', 0.60)
                        ->delete();
                }
            });

            // Invalidate cache
            $retrievalService->invalidateCache($userId, $memorialId);
        } catch (\Throwable $e) {
            Log::error("SummarizeUserMemoriesJob: Consolidate exception for user {$userId}, memorial {$memorialId}: " . $e->getMessage());
        }
    }
}
