<?php

namespace App\Services;

use App\Models\UserMemory;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * MemoryRetrievalService.
 *
 * Handles retrieval of user memories, combining cached core memories
 * and semantic pgvector contextual search.
 */
class MemoryRetrievalService
{
    private MemoryExtractionService $extractionService;

    /**
     * Constructor.
     */
    public function __construct(MemoryExtractionService $extractionService)
    {
        $this->extractionService = $extractionService;
    }

    /**
     * Get core user memories (importance >= 0.80) with Redis caching.
     *
     * @return Collection<int, UserMemory>
     */
    public function getCoreMemories(int $userId, $memorialId): Collection
    {
        $this->verifyUser($userId);

        $cacheKey = "user_memories:{$userId}:{$memorialId}:core";

        return Cache::remember($cacheKey, 300, function () use ($userId, $memorialId) {
            // SECURITY: Ensure `where('user_id', ...)` is the first where clause
            return UserMemory::where('user_id', $userId)
                ->forUser($userId, $memorialId)
                ->where('importance', '>=', 0.80)
                ->orderBy('importance', 'desc')
                ->limit(15)
                ->get();
        });
    }

    /**
     * Get contextual memories via semantic search with pgvector.
     *
     * @return Collection<int, UserMemory>
     */
    public function getContextualMemories(int $userId, $memorialId, string $currentInput, int $limit = 8): Collection
    {
        $this->verifyUser($userId);

        $inputHash = md5($currentInput);
        $cacheKey = "user_memories:{$userId}:{$memorialId}:ctx:{$inputHash}";

        return Cache::remember($cacheKey, 60, function () use ($userId, $memorialId, $currentInput, $limit) {
            try {
                $embedding = $this->extractionService->generateEmbedding($currentInput);

                // If embedding is zero-vector fallback, do not run cosine distance
                $isZero = true;
                foreach ($embedding as $val) {
                    if (abs($val) > 1e-6) {
                        $isZero = false;
                        break;
                    }
                }

                if ($isZero) {
                    return new Collection();
                }

                $vectorString = '[' . implode(',', $embedding) . ']';

                // SECURITY: Ensure `where('user_id', ...)` is the first where clause
                return UserMemory::where('user_id', $userId)
                    ->forUser($userId, $memorialId)
                    ->orderByRaw('embedding <=> ?::vector', [$vectorString])
                    ->limit($limit)
                    ->get();
            } catch (\Throwable $e) {
                Log::error('MemoryRetrievalService: getContextualMemories failure: ' . $e->getMessage());
                return new Collection();
            }
        });
    }

    /**
     * Invalidate cached memories.
     */
    public function invalidateCache(int $userId, $memorialId): void
    {
        Cache::forget("user_memories:{$userId}:{$memorialId}:core");
    }

    /**
     * Verify ownership of memory requests.
     */
    private function verifyUser(int $userId): void
    {
        $authId = auth()->id();
        if ($authId !== null && $authId !== $userId) {
            Log::critical('MemoryRetrievalService: CROSS-USER ACCESS DETECTED!', [
                'authenticated' => $authId,
                'requested' => $userId,
            ]);
            throw new \RuntimeException('Security Exception: Unauthorized memory access.');
        }
    }
}
