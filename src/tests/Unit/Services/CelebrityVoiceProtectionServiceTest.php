<?php

namespace Tests\Unit\Services;

use App\Models\AudioSample;
use App\Models\ProtectedVoiceSample;
use App\Services\CelebrityVoiceProtectionService;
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
        \Spatie\Activitylog\Models\Activity::unsetEventDispatcher();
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

        $stats = $this->service->getProtectionStats();

        $this->assertEquals(3, $stats['total_samples']);
        $this->assertEquals(1, $stats['active_samples']);
        $this->assertEquals(2, $stats['verified_samples']);
    }

    public function test_cache_is_used_for_repeated_checks(): void
    {
        $cachedResult = Mockery::mock(\App\Services\ProtectionResult::class);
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
