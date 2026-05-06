<?php

namespace App\Services;

use App\Models\ProtectedVoiceSample;
use App\Models\AudioSample;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Http;
use InvalidArgumentException;

class CelebrityVoiceProtectionService
{
    private const CACHE_TTL = 3600;
    private const BATCH_SIZE = 50;
    private const HASH_CACHE_PREFIX = 'voice_hash:';
    private const SIMILARITY_CACHE_PREFIX = 'voice_similarity:';

    private ?string $embeddingApiKey = null;
    private ?string $embeddingApiUrl = null;

    public function __construct()
    {
        $this->embeddingApiKey = config('voicra.embedding.api_key');
        $this->embeddingApiUrl = config('voicra.embedding.api_url', 'https://api.elevenlabs.io/v1/voices/embeddings');
    }

    public function checkProtection(AudioSample $audioSample): ProtectionResult
    {
        $startTime = microtime(true);

        $storagePath = $audioSample->storage_path;

        if (!Storage::disk('s3')->exists($storagePath)) {
            Log::warning('ProtectedVoiceCheck: Audio file not found', [
                'audio_sample_id' => $audioSample->id,
                'storage_path' => $storagePath,
            ]);
            return ProtectionResult::safe();
        }

        $audioHash = $this->computeAudioHash($storagePath);
        $cacheKey = self::SIMILARITY_CACHE_PREFIX . $audioHash;

        if ($cached = Cache::get($cacheKey)) {
            Log::info('ProtectedVoiceCheck: Cache hit', [
                'audio_sample_id' => $audioSample->id,
                'cached_result' => $cached->isBlocked(),
            ]);
            return $cached;
        }

        $exactMatchResult = $this->checkExactHashMatch($audioHash);

        if ($exactMatchResult->isBlocked()) {
            Cache::put($cacheKey, $exactMatchResult, self::CACHE_TTL);
            return $exactMatchResult;
        }

        $embeddingResult = $this->checkEmbeddingSimilarity($audioSample, $storagePath);

        Cache::put($cacheKey, $embeddingResult, self::CACHE_TTL);

        $duration = round((microtime(true) - $startTime) * 1000, 2);
        Log::info('ProtectedVoiceCheck: Completed', [
            'audio_sample_id' => $audioSample->id,
            'duration_ms' => $duration,
            'blocked' => $embeddingResult->isBlocked(),
            'similarity' => $embeddingResult->getMaxSimilarity(),
            'matched_celebrity' => $embeddingResult->getMatchedCelebrity(),
        ]);

        return $embeddingResult;
    }

    public function checkBeforeClone(array $storagePaths): ProtectionResult
    {
        if (empty($storagePaths)) {
            return ProtectionResult::safe();
        }

        $results = [];
        $blockedResults = [];

        foreach ($storagePaths as $path) {
            $hash = $this->computeAudioHash($path);
            $result = $this->checkExactHashMatch($hash);

            if ($result->isBlocked()) {
                $blockedResults[] = $result;
            } else {
                $results[] = $hash;
            }
        }

        if (!empty($blockedResults)) {
            return $blockedResults[0];
        }

        $embeddingResult = $this->checkMultipleAudioHashes($results);

        if ($embeddingResult->isBlocked()) {
            return $embeddingResult;
        }

        return ProtectionResult::safe();
    }

    private function computeAudioHash(string $storagePath): string
    {
        $cacheKey = self::HASH_CACHE_PREFIX . $storagePath;

        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($storagePath) {
            $audioContent = Storage::disk('s3')->get($storagePath);
            return hash('sha256', $audioContent);
        });
    }

    private function checkExactHashMatch(string $audioHash): ProtectionResult
    {
        $exactMatch = ProtectedVoiceSample::where('audio_hash', $audioHash)
            ->where('is_active', true)
            ->first();

        if ($exactMatch) {
            Log::warning('ProtectedVoiceCheck: Exact hash match found', [
                'audio_hash' => $audioHash,
                'celebrity' => $exactMatch->celebrity_name,
                'category' => $exactMatch->category,
            ]);

            return ProtectionResult::blocked(
                'Exact voice match detected with protected celebrity',
                1.0,
                $exactMatch->celebrity_name,
                $exactMatch->category,
                'exact_hash_match'
            );
        }

        return ProtectionResult::safe();
    }

    private function checkEmbeddingSimilarity(AudioSample $audioSample, string $storagePath): ProtectionResult
    {
        try {
            $embedding = $this->generateEmbedding($storagePath);
        } catch (\Exception $e) {
            Log::error('ProtectedVoiceCheck: Failed to generate embedding', [
                'audio_sample_id' => $audioSample->id,
                'error' => $e->getMessage(),
            ]);
            return ProtectionResult::safe();
        }

        $protectedSamples = ProtectedVoiceSample::getActiveSamples()
            ->select(['id', 'celebrity_name', 'category', 'voice_embedding', 'similarity_threshold'])
            ->cursor();

        $highestSimilarity = 0.0;
        $matchedSample = null;

        foreach ($protectedSamples as $sample) {
            if (empty($sample->voice_embedding)) {
                continue;
            }

            $similarity = $this->cosineSimilarity($embedding, $sample->voice_embedding);

            if ($similarity > $highestSimilarity) {
                $highestSimilarity = $similarity;
                $matchedSample = $sample;
            }

            if ($similarity >= $sample->similarity_threshold) {
                Log::warning('ProtectedVoiceCheck: Similarity threshold exceeded', [
                    'audio_sample_id' => $audioSample->id,
                    'celebrity' => $sample->celebrity_name,
                    'similarity' => $similarity,
                    'threshold' => $sample->similarity_threshold,
                ]);

                return ProtectionResult::blocked(
                    'Voice similarity exceeds allowed threshold',
                    $similarity,
                    $sample->celebrity_name,
                    $sample->category,
                    'embedding_similarity'
                );
            }
        }

        if ($matchedSample && $highestSimilarity > 0.7) {
            Log::info('ProtectedVoiceCheck: Partial similarity warning', [
                'audio_sample_id' => $audioSample->id,
                'celebrity' => $matchedSample->celebrity_name,
                'similarity' => $highestSimilarity,
            ]);
        }

        return ProtectionResult::safe();
    }

    private function checkMultipleAudioHashes(array $hashes): ProtectionResult
    {
        $protectedSamples = ProtectedVoiceSample::getActiveSamples()
            ->whereIn('audio_hash', $hashes)
            ->get();

        if ($protectedSamples->isNotEmpty()) {
            $sample = $protectedSamples->first();
            return ProtectionResult::blocked(
                'One or more audio files match protected celebrity voices',
                1.0,
                $sample->celebrity_name,
                $sample->category,
                'batch_hash_match'
            );
        }

        return ProtectionResult::safe();
    }

    private function generateEmbedding(string $storagePath): array
    {
        $audioContent = Storage::disk('s3')->get($storagePath);

        $response = Http::withHeaders([
            'xi-api-key' => $this->embeddingApiKey,
        ])->timeout(30)
            ->attach('file', $audioContent, basename($storagePath))
            ->post($this->embeddingApiUrl);

        if ($response->failed()) {
            throw new \RuntimeException("Embedding API failed: {$response->status()} - {$response->body()}");
        }

        $embedding = $response->json('embedding');

        if (empty($embedding)) {
            throw new \RuntimeException('Empty embedding returned from API');
        }

        return $embedding;
    }

    private function cosineSimilarity(array $a, array $b): float
    {
        if (count($a) !== count($b)) {
            return 0.0;
        }

        $dotProduct = 0.0;
        $normA = 0.0;
        $normB = 0.0;

        for ($i = 0; $i < count($a); $i++) {
            $dotProduct += $a[$i] * $b[$i];
            $normA += $a[$i] * $a[$i];
            $normB += $b[$i] * $b[$i];
        }

        if ($normA === 0.0 || $normB === 0.0) {
            return 0.0;
        }

        return $dotProduct / (sqrt($normA) * sqrt($normB));
    }

    public function computeAndStoreEmbedding(ProtectedVoiceSample $sample): bool
    {
        if (!Storage::disk('s3')->exists($sample->storage_path)) {
            Log::error('ProtectedVoiceSample: File not found for embedding', [
                'sample_id' => $sample->id,
                'storage_path' => $sample->storage_path,
            ]);
            return false;
        }

        try {
            $embedding = $this->generateEmbedding($sample->storage_path);
            $audioContent = Storage::disk('s3')->get($sample->storage_path);
            $audioHash = hash('sha256', $audioContent);

            $sample->update([
                'voice_embedding' => $embedding,
                'audio_hash' => $audioHash,
            ]);

            Log::info('ProtectedVoiceSample: Embedding computed and stored', [
                'sample_id' => $sample->id,
                'embedding_dimensions' => count($embedding),
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error('ProtectedVoiceSample: Failed to compute embedding', [
                'sample_id' => $sample->id,
                'error' => $e->getMessage(),
            ]);
            return false;
        }
    }

    public function getProtectionStats(): array
    {
        return [
            'total_samples' => ProtectedVoiceSample::count(),
            'active_samples' => ProtectedVoiceSample::where('is_active', true)->count(),
            'verified_samples' => ProtectedVoiceSample::whereNotNull('verified_at')->count(),
            'by_category' => ProtectedVoiceSample::selectRaw('category, COUNT(*) as count')
                ->groupBy('category')
                ->pluck('count', 'category')
                ->toArray(),
        ];
    }
}

class ProtectionResult
{
    private bool $blocked;
    private float $similarity;
    private ?string $celebrityName;
    private ?string $category;
    private string $reason;
    private string $detectionMethod;

    private function __construct(
        bool $blocked,
        float $similarity,
        ?string $celebrityName,
        ?string $category,
        string $reason,
        string $detectionMethod
    ) {
        $this->blocked = $blocked;
        $this->similarity = $similarity;
        $this->celebrityName = $celebrityName;
        $this->category = $category;
        $this->reason = $reason;
        $this->detectionMethod = $detectionMethod;
    }

    public static function safe(): self
    {
        return new self(false, 0.0, null, null, '', 'none');
    }

    public static function blocked(
        string $reason,
        float $similarity,
        string $celebrityName,
        string $category,
        string $detectionMethod
    ): self {
        return new self(true, $similarity, $celebrityName, $category, $reason, $detectionMethod);
    }

    public function isBlocked(): bool
    {
        return $this->blocked;
    }

    public function getMaxSimilarity(): float
    {
        return $this->similarity;
    }

    public function getMatchedCelebrity(): ?string
    {
        return $this->celebrityName;
    }

    public function getCategory(): ?string
    {
        return $this->category;
    }

    public function getReason(): string
    {
        return $this->reason;
    }

    public function getDetectionMethod(): string
    {
        return $this->detectionMethod;
    }

    public function toArray(): array
    {
        return [
            'blocked' => $this->blocked,
            'similarity' => $this->similarity,
            'celebrity_name' => $this->celebrityName,
            'category' => $this->category,
            'reason' => $this->reason,
            'detection_method' => $this->detectionMethod,
        ];
    }
}