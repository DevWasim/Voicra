<?php

namespace Tests\Unit\Services;

use App\Models\AudioSample;
use App\Models\Persona;
use App\Services\AudioQualityException;
use App\Services\CelebrityProtectionException;
use App\Services\VoiceCloneService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Mockery;
use Tests\TestCase;

class VoiceCloneServiceTest extends TestCase
{
    use RefreshDatabase;

    private VoiceCloneService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new VoiceCloneService();
    }

    protected function tearDown(): void
    {
        Mockery::close();
        parent::tearDown();
    }

    public function test_clone_voice_throws_exception_when_no_audio_files(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('No audio files provided');

        $this->service->cloneVoice($persona, []);
    }

    public function test_clone_voice_throws_exception_for_too_many_files(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        config(['voicra.voice_clone.max_audio_files' => 5]);

        $files = array_fill(0, 10, 'test/audio.mp3');

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Too many audio files');

        $this->service->cloneVoice($persona, $files);
    }

    public function test_clone_voice_throws_exception_when_file_not_found(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Audio file not found');

        $this->service->cloneVoice($persona, ['nonexistent/audio.mp3']);
    }

    public function test_clone_voice_throws_exception_when_file_too_large(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio.mp3', 'small content');

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        config(['voicra.voice_clone.max_file_size_mb' => 0.001]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Audio file too large');

        $this->service->cloneVoice($persona, ['test/audio.mp3']);
    }

    public function test_clone_voice_blocks_celebrity_voice(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio1.mp3', 'fake audio content');

        config(['voicra.protection.enabled' => true]);

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        $this->expectException(CelebrityProtectionException::class);

        try {
            $this->service->cloneVoice($persona, ['test/audio1.mp3']);
        } catch (CelebrityProtectionException $e) {
            $this->assertNotEmpty($e->getCelebrityName());
            $this->assertNotEmpty($e->getDetectionMethod());
            throw $e;
        }
    }

    public function test_clone_voice_throws_exception_insufficient_duration(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio.mp3', 'fake audio content');

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        AudioSample::create([
            'persona_id' => $persona->id,
            'storage_path' => 'test/sample1.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 10,
            'whisper_confidence' => 0.80,
        ]);

        config(['voicra.voice_clone.min_total_duration_seconds' => 30]);

        $this->expectException(AudioQualityException::class);
        $this->expectExceptionMessage('Insufficient audio duration');

        $this->service->cloneVoice($persona, ['test/audio.mp3']);
    }

    public function test_clone_voice_throws_exception_low_confidence(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio.mp3', 'fake audio content');

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        AudioSample::create([
            'persona_id' => $persona->id,
            'storage_path' => 'test/sample1.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 60,
            'whisper_confidence' => 0.40,
        ]);

        config(['voicra.voice_clone.min_whisper_confidence' => 0.65]);

        $this->expectException(AudioQualityException::class);
        $this->expectExceptionMessage('Audio quality too low');

        $this->service->cloneVoice($persona, ['test/audio.mp3']);
    }

    public function test_clone_voice_success_with_valid_inputs(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio.mp3', 'fake audio content');

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        AudioSample::create([
            'persona_id' => $persona->id,
            'storage_path' => 'test/sample1.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 60,
            'whisper_confidence' => 0.85,
        ]);

        Http::fake([
            'api.elevenlabs.io/v1/voices/add' => Http::response([
                'voice_id' => 'test_voice_123',
            ], 200),
        ]);

        $voiceId = $this->service->cloneVoice($persona, ['test/audio.mp3']);

        $this->assertEquals('test_voice_123', $voiceId);

        $persona->refresh();
        $this->assertEquals('test_voice_123', $persona->eleven_voice_id);
    }

    public function test_clone_voice_handles_api_failure(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio.mp3', 'fake audio content');

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        AudioSample::create([
            'persona_id' => $persona->id,
            'storage_path' => 'test/sample1.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 60,
            'whisper_confidence' => 0.85,
        ]);

        Http::fake([
            'api.elevenlabs.io/v1/voices/add' => Http::response([
                'error' => 'Invalid API key',
            ], 401),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Voice cloning failed');

        $this->service->cloneVoice($persona, ['test/audio.mp3']);
    }

    public function test_delete_voice_returns_true_on_success(): void
    {
        Http::fake([
            'api.elevenlabs.io/v1/voices/*' => Http::response(null, 200),
        ]);

        $result = $this->service->deleteVoice('test_voice_123');

        $this->assertTrue($result);
    }

    public function test_delete_voice_returns_false_on_failure(): void
    {
        Http::fake([
            'api.elevenlabs.io/v1/voices/*' => Http::response(null, 500),
        ]);

        $result = $this->service->deleteVoice('test_voice_123');

        $this->assertFalse($result);
    }

    public function test_synthesize_returns_audio_bytes(): void
    {
        Http::fake([
            'api.elevenlabs.io/v1/text-to-speech/*' => Http::response('fake_audio_data', 200),
        ]);

        $audio = $this->service->synthesize('test_voice_123', 'Hello world');

        $this->assertEquals('fake_audio_data', $audio);
    }

    public function test_synthesize_handles_api_failure(): void
    {
        Http::fake([
            'api.elevenlabs.io/v1/text-to-speech/*' => Http::response(null, 500),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Voice synthesis failed');

        $this->service->synthesize('test_voice_123', 'Hello world');
    }

    public function test_can_proceed_with_cloning_returns_can_clone_true(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        AudioSample::create([
            'persona_id' => $persona->id,
            'storage_path' => 'test/sample1.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 60,
            'whisper_confidence' => 0.85,
        ]);

        $result = $this->service->canProceedWithCloning($persona);

        $this->assertTrue($result['can_clone']);
        $this->assertEmpty($result['issues']);
        $this->assertEquals(60, $result['total_duration']);
    }

    public function test_can_proceed_with_cloning_returns_issues(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        AudioSample::create([
            'persona_id' => $persona->id,
            'storage_path' => 'test/sample1.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 10,
            'whisper_confidence' => 0.40,
        ]);

        $result = $this->service->canProceedWithCloning($persona);

        $this->assertFalse($result['can_clone']);
        $this->assertNotEmpty($result['issues']);
    }

    public function test_clone_voice_skips_protection_when_disabled(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio.mp3', 'fake audio content');

        config(['voicra.protection.enabled' => false]);

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        AudioSample::create([
            'persona_id' => $persona->id,
            'storage_path' => 'test/sample1.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 60,
            'whisper_confidence' => 0.85,
        ]);

        Http::fake([
            'api.elevenlabs.io/v1/voices/add' => Http::response([
                'voice_id' => 'test_voice_123',
            ], 200),
        ]);

        $voiceId = $this->service->cloneVoice($persona, ['test/audio.mp3']);

        $this->assertEquals('test_voice_123', $voiceId);
    }

    public function test_celebrity_protection_exception_has_correct_properties(): void
    {
        $exception = new CelebrityProtectionException(
            'Voice similarity exceeds allowed threshold',
            'Famous Celebrity',
            'celebrity',
            'embedding_similarity'
        );

        $this->assertEquals('Voice similarity exceeds allowed threshold', $exception->getMessage());
        $this->assertEquals('Famous Celebrity', $exception->getCelebrityName());
        $this->assertEquals('celebrity', $exception->getCategory());
        $this->assertEquals('embedding_similarity', $exception->getDetectionMethod());
    }

    public function test_audio_quality_exception_basic(): void
    {
        $exception = new AudioQualityException('Audio quality too low');

        $this->assertEquals('Audio quality too low', $exception->getMessage());
    }

    public function test_clone_voice_logs_successful_clone(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio.mp3', 'fake audio content');

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        AudioSample::create([
            'persona_id' => $persona->id,
            'storage_path' => 'test/sample1.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 60,
            'whisper_confidence' => 0.85,
        ]);

        Http::fake([
            'api.elevenlabs.io/v1/voices/add' => Http::response([
                'voice_id' => 'test_voice_123',
            ], 200),
        ]);

        Log::shouldReceive('info')
            ->once()
            ->withArgs(function ($message, $context) use ($persona) {
                return $message === 'VoiceCloneService: Voice cloned successfully'
                    && $context['persona_id'] === $persona->id;
            });

        $this->service->cloneVoice($persona, ['test/audio.mp3']);
    }

    public function test_clone_voice_logs_protection_block(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio1.mp3', 'fake audio content');

        config(['voicra.protection.enabled' => true]);

        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        Log::shouldReceive('warning')
            ->once()
            ->withArgs(function ($message, $context) {
                return $message === 'VoiceCloneService: Celebrity protection triggered';
            });

        try {
            $this->service->cloneVoice($persona, ['test/audio1.mp3']);
        } catch (CelebrityProtectionException $e) {
        }
    }
}