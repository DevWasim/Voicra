<?php

namespace Tests\Unit\Services;

use App\Models\AudioSample;
use App\Models\ProtectedVoiceSample;
use App\Services\CelebrityVoiceProtectionService;
use App\Services\ProtectionResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class CelebrityVoiceProtectionServiceTest extends TestCase
{
    use RefreshDatabase;

    private CelebrityVoiceProtectionService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new CelebrityVoiceProtectionService();
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_safe_result_returned_when_no_protected_samples(): void
    {
        $audioSample = new AudioSample([
            'storage_path' => 'test/audio/sample1.mp3',
            'status' => 'transcribed',
        ]);

        $result = $this->service->checkProtection($audioSample);

        $this->assertFalse($result->isBlocked());
        $this->assertEquals(0.0, $result->getMaxSimilarity());
    }

    public function test_exact_hash_match_blocks_voice(): void
    {
        $audioHash = 'abc123def456';

        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio/sample1.mp3', 'fake audio content');

        ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/test.mp3',
            'audio_hash' => $audioHash,
            'is_active' => true,
            'verified_at' => now(),
            'voice_embedding' => [0.1, 0.2, 0.3],
        ]);

        Cache::shouldReceive('get')
            ->andReturn(null)
            ->once();

        Cache::shouldReceive('put')
            ->andReturn(true)
            ->once();

        $audioSample = new AudioSample([
            'storage_path' => 'test/audio/sample1.mp3',
            'status' => 'transcribed',
        ]);

        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('computeAudioHash');
        $method->setAccessible(true);

        Cache::put('voice_hash:test/audio/sample1.mp3', $audioHash, 3600);

        $result = $this->service->checkProtection($audioSample);

        $this->assertTrue($result->isBlocked());
        $this->assertEquals('Test Celebrity', $result->getMatchedCelebrity());
        $this->assertEquals('exact_hash_match', $result->getDetectionMethod());
    }

    public function test_embedding_similarity_detection(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio/sample1.mp3', 'fake audio content');

        $protectedSample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Famous Person',
            'category' => ProtectedVoiceSample::CATEGORY_POLITICIAN,
            'storage_path' => 'protected/politician.mp3',
            'audio_hash' => 'different_hash',
            'is_active' => true,
            'verified_at' => now(),
            'similarity_threshold' => 0.85,
            'voice_embedding' => array_fill(0, 1024, 0.5),
        ]);

        Http::fake([
            '*' => Http::response(['embedding' => array_fill(0, 1024, 0.5)], 200),
        ]);

        $audioSample = new AudioSample([
            'storage_path' => 'test/audio/sample1.mp3',
            'status' => 'transcribed',
            'id' => 'test-sample-id',
        ]);

        Cache::shouldReceive('get')
            ->andReturnUsing(function ($key) {
                if (str_contains($key, 'voice_hash:')) {
                    return 'different_hash';
                }
                return null;
            });

        Cache::shouldReceive('put')->andReturn(true);

        $result = $this->service->checkProtection($audioSample);

        $this->assertTrue($result->isBlocked());
        $this->assertEquals('Famous Person', $result->getMatchedCelebrity());
        $this->assertEquals('embedding_similarity', $result->getDetectionMethod());
    }

    public function test_check_before_clone_returns_safe_for_empty_paths(): void
    {
        $result = $this->service->checkBeforeClone([]);

        $this->assertFalse($result->isBlocked());
    }

    public function test_cosine_similarity_calculation(): void
    {
        $embedding1 = [1.0, 0.0, 0.0];
        $embedding2 = [1.0, 0.0, 0.0];
        $embedding3 = [0.0, 1.0, 0.0];

        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('cosineSimilarity');
        $method->setAccessible(true);

        $identicalSimilarity = $method->invoke($this->service, $embedding1, $embedding2);
        $this->assertEqualsWithDelta(1.0, $identicalSimilarity, 0.001);

        $orthogonalSimilarity = $method->invoke($this->service, $embedding1, $embedding3);
        $this->assertEqualsWithDelta(0.0, $orthogonalSimilarity, 0.001);
    }

    public function test_cosine_similarity_handles_mismatched_dimensions(): void
    {
        $embedding1 = [1.0, 0.0];
        $embedding2 = [1.0, 0.0, 0.0];

        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('cosineSimilarity');
        $method->setAccessible(true);

        $similarity = $method->invoke($this->service, $embedding1, $embedding2);
        $this->assertEquals(0.0, $similarity);
    }

    public function test_protection_disabled_config_returns_safe(): void
    {
        config(['voicra.protection.enabled' => false]);

        $audioSample = new AudioSample([
            'storage_path' => 'test/audio/sample1.mp3',
            'status' => 'transcribed',
        ]);

        $result = $this->service->checkProtection($audioSample);

        $this->assertFalse($result->isBlocked());
    }

    public function test_get_protection_stats_returns_correct_counts(): void
    {
        ProtectedVoiceSample::create([
            'celebrity_name' => 'Celebrity 1',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/1.mp3',
            'audio_hash' => 'hash1',
            'is_active' => true,
            'verified_at' => now(),
            'voice_embedding' => [0.1],
        ]);

        ProtectedVoiceSample::create([
            'celebrity_name' => 'Celebrity 2',
            'category' => ProtectedVoiceSample::CATEGORY_POLITICIAN,
            'storage_path' => 'protected/2.mp3',
            'audio_hash' => 'hash2',
            'is_active' => false,
            'verified_at' => now(),
            'voice_embedding' => [0.2],
        ]);

        ProtectedVoiceSample::create([
            'celebrity_name' => 'Celebrity 3',
            'category' => ProtectedVoiceSample::CATEGORY_MUSICIAN,
            'storage_path' => 'protected/3.mp3',
            'audio_hash' => 'hash3',
            'is_active' => true,
            'verified_at' => null,
            'voice_embedding' => [0.3],
        ]);

        $stats = $this->service->getProtectionStats();

        $this->assertEquals(3, $stats['total_samples']);
        $this->assertEquals(1, $stats['active_samples']);
        $this->assertEquals(2, $stats['verified_samples']);
        $this->assertArrayHasKey('celebrity', $stats['by_category']);
        $this->assertArrayHasKey('politician', $stats['by_category']);
        $this->assertArrayHasKey('musician', $stats['by_category']);
    }

    public function test_compute_and_store_embedding_updates_sample(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('protected/test.mp3', 'fake audio content');

        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/test.mp3',
            'voice_embedding' => null,
        ]);

        Http::fake([
            '*' => Http::response(['embedding' => [0.1, 0.2, 0.3]], 200),
        ]);

        $result = $this->service->computeAndStoreEmbedding($sample);

        $this->assertTrue($result);

        $sample->refresh();
        $this->assertNotNull($sample->voice_embedding);
        $this->assertNotNull($sample->audio_hash);
    }

    public function test_compute_embedding_fails_for_missing_file(): void
    {
        $sample = ProtectedVoiceSample::create([
            'celebrity_name' => 'Test Celebrity',
            'category' => ProtectedVoiceSample::CATEGORY_CELEBRITY,
            'storage_path' => 'protected/nonexistent.mp3',
            'voice_embedding' => null,
        ]);

        $result = $this->service->computeAndStoreEmbedding($sample);

        $this->assertFalse($result);
    }

    public function test_cache_is_used_for_repeated_checks(): void
    {
        $cachedResult = Mockery::mock(ProtectionResult::class);
        $cachedResult->shouldReceive('isBlocked')->andReturn(false);

        Cache::put('voice_similarity:abc123', $cachedResult, 3600);

        $audioSample = new AudioSample([
            'storage_path' => 'test/audio/sample1.mp3',
            'status' => 'transcribed',
        ]);

        $reflection = new \ReflectionClass($this->service);
        $method = $reflection->getMethod('computeAudioHash');
        $method->setAccessible(true);

        Cache::put('voice_hash:test/audio/sample1.mp3', 'abc123', 3600);

        $result = $this->service->checkProtection($audioSample);

        $this->assertFalse($result->isBlocked());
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

    public function __construct(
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