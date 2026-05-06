<?php

namespace Tests\Unit\Services;

use App\Models\AudioSample;
use App\Models\Persona;
use App\Services\AudioQualityValidationService;
use App\Services\CollectionValidationResult;
use App\Services\ValidationResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AudioQualityValidationServiceTest extends TestCase
{
    use RefreshDatabase;

    private AudioQualityValidationService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AudioQualityValidationService();
    }

    public function test_validate_for_upload_passes_valid_mp3(): void
    {
        $file = [
            'path' => '/tmp/test.mp3',
            'original_name' => 'test.mp3',
            'size' => 1024 * 1024,
        ];

        $result = $this->service->validateForUpload($file);

        $this->assertTrue($result->isPassed());
        $this->assertEmpty($result->getErrors());
    }

    public function test_validate_for_upload_fails_unsupported_format(): void
    {
        $file = [
            'path' => '/tmp/test.exe',
            'original_name' => 'test.exe',
            'size' => 1024,
        ];

        $result = $this->service->validateForUpload($file);

        $this->assertTrue($result->isFailed());
        $this->assertNotEmpty($result->getErrors());
        $this->assertStringContainsString('Unsupported format', $result->getErrors()[0]);
    }

    public function test_validate_for_upload_fails_file_too_large(): void
    {
        $maxSize = config('voicra.audio_upload.max_size_mb', 50) * 1024 * 1024;

        $file = [
            'path' => '/tmp/test.mp3',
            'original_name' => 'test.mp3',
            'size' => $maxSize + 1,
        ];

        $result = $this->service->validateForUpload($file);

        $this->assertTrue($result->isFailed());
        $this->assertStringContainsString('too large', $result->getErrors()[0]);
    }

    public function test_validate_for_upload_fails_file_too_small(): void
    {
        $file = [
            'path' => '/tmp/test.mp3',
            'original_name' => 'test.mp3',
            'size' => 500,
        ];

        $result = $this->service->validateForUpload($file);

        $this->assertTrue($result->isFailed());
        $this->assertStringContainsString('too small', $result->getErrors()[0]);
    }

    public function test_validate_for_upload_warns_unsupported_format_with_small_size(): void
    {
        $file = [
            'path' => '/tmp/test.exe',
            'original_name' => 'test.exe',
            'size' => 500,
        ];

        $result = $this->service->validateForUpload($file);

        $this->assertTrue($result->isFailed());
    }

    public function test_validate_for_transcription_fails_missing_file(): void
    {
        $audioSample = new AudioSample([
            'storage_path' => 'nonexistent/sample.mp3',
            'status' => 'pending',
        ]);

        $result = $this->service->validateForTranscription($audioSample);

        $this->assertTrue($result->isFailed());
        $this->assertStringContainsString('not found', $result->getErrors()[0]);
    }

    public function test_validate_for_transcription_passes_valid_sample(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/sample.mp3', 'fake audio content');

        $audioSample = new AudioSample([
            'storage_path' => 'test/sample.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 60,
            'whisper_confidence' => 0.85,
            'low_confidence_segments' => [],
        ]);

        $result = $this->service->validateForTranscription($audioSample);

        $this->assertTrue($result->isPassed());
    }

    public function test_validate_for_transcription_fails_short_audio(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/sample.mp3', 'fake audio');

        $audioSample = new AudioSample([
            'storage_path' => 'test/sample.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 5,
        ]);

        $result = $this->service->validateForTranscription($audioSample);

        $this->assertTrue($result->isFailed());
        $this->assertStringContainsString('too short', $result->getErrors()[0]);
    }

    public function test_validate_for_transcription_warns_low_confidence(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/sample.mp3', 'fake audio content');

        config(['voicra.whisper.min_confidence' => 0.72]);

        $audioSample = new AudioSample([
            'storage_path' => 'test/sample.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 60,
            'whisper_confidence' => 0.60,
        ]);

        $result = $this->service->validateForTranscription($audioSample);

        $this->assertTrue($result->isPassed());
        $this->assertNotEmpty($result->getWarnings());
    }

    public function test_validate_for_cloning_passes_high_quality_sample(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/sample.mp3', 'fake audio content');

        config(['voicra.voice_clone.min_confidence_for_cloning' => 0.75]);

        $audioSample = new AudioSample([
            'storage_path' => 'test/sample.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 60,
            'whisper_confidence' => 0.90,
            'quality_score' => 'excellent',
            'error_message' => null,
        ]);

        $result = $this->service->validateForCloning($audioSample);

        $this->assertTrue($result->isPassed());
    }

    public function test_validate_for_cloning_fails_low_confidence(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/sample.mp3', 'fake audio content');

        config(['voicra.voice_clone.min_confidence_for_cloning' => 0.75]);

        $audioSample = new AudioSample([
            'storage_path' => 'test/sample.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 60,
            'whisper_confidence' => 0.50,
        ]);

        $result = $this->service->validateForCloning($audioSample);

        $this->assertTrue($result->isFailed());
        $this->assertStringContainsString('Quality too low', $result->getErrors()[0]);
    }

    public function test_validate_for_cloning_fails_with_previous_errors(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/sample.mp3', 'fake audio content');

        $audioSample = new AudioSample([
            'storage_path' => 'test/sample.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 60,
            'whisper_confidence' => 0.90,
            'error_message' => 'Previous processing error',
        ]);

        $result = $this->service->validateForCloning($audioSample);

        $this->assertTrue($result->isFailed());
    }

    public function test_validate_for_cloning_warns_short_audio(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/sample.mp3', 'fake audio content');

        $audioSample = new AudioSample([
            'storage_path' => 'test/sample.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 20,
            'whisper_confidence' => 0.90,
        ]);

        $result = $this->service->validateForCloning($audioSample);

        $this->assertTrue($result->isPassed());
        $this->assertNotEmpty($result->getWarnings());
        $this->assertStringContainsString('Short audio', $result->getWarnings()[0]);
    }

    public function test_validate_collection_passes_with_sufficient_duration(): void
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
            'duration_seconds' => 20,
            'whisper_confidence' => 0.85,
        ]);

        AudioSample::create([
            'persona_id' => $persona->id,
            'storage_path' => 'test/sample2.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 20,
            'whisper_confidence' => 0.80,
        ]);

        $result = $this->service->validateCollectionForCloning($persona);

        $this->assertTrue($result->isPassed());
    }

    public function test_validate_collection_fails_with_no_transcribed_samples(): void
    {
        $persona = Persona::create([
            'user_id' => 1,
            'name' => 'Test Persona',
            'relationship' => 'parent',
            'status' => 'active',
        ]);

        $result = $this->service->validateCollectionForCloning($persona);

        $this->assertTrue($result->isFailed());
        $this->assertStringContainsString('No transcribed', $result->getErrors()[0]);
    }

    public function test_validate_collection_fails_insufficient_total_duration(): void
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
            'whisper_confidence' => 0.85,
        ]);

        config(['voicra.voice_clone.min_total_duration_seconds' => 30]);

        $result = $this->service->validateCollectionForCloning($persona);

        $this->assertTrue($result->isFailed());
        $this->assertStringContainsString('duration insufficient', $result->getErrors()[0]);
    }

    public function test_validate_collection_fails_below_average_confidence(): void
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
            'duration_seconds' => 30,
            'whisper_confidence' => 0.50,
        ]);

        config(['voicra.voice_clone.min_whisper_confidence' => 0.65]);

        $result = $this->service->validateCollectionForCloning($persona);

        $this->assertTrue($result->isPassed());
        $this->assertNotEmpty($result->getWarnings());
    }

    public function test_get_quality_score_returns_excellent_for_high_quality(): void
    {
        $audioSample = new AudioSample([
            'storage_path' => 'test/sample.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 120,
            'whisper_confidence' => 0.92,
            'quality_score' => 'excellent',
        ]);

        $score = $this->service->getQualityScore($audioSample);

        $this->assertEquals(100, $score['score']);
        $this->assertEquals('excellent', $score['label']);
        $this->assertStringContainsString('Excellent', $score['recommendation']);
    }

    public function test_get_quality_score_returns_good_for_moderate_quality(): void
    {
        $audioSample = new AudioSample([
            'storage_path' => 'test/sample.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 60,
            'whisper_confidence' => 0.78,
        ]);

        $score = $this->service->getQualityScore($audioSample);

        $this->assertGreaterThanOrEqual(70, $score['score']);
        $this->assertContains($score['label'], ['good', 'excellent']);
    }

    public function test_get_quality_score_returns_poor_for_low_quality(): void
    {
        $audioSample = new AudioSample([
            'storage_path' => 'test/sample.mp3',
            'status' => 'transcribed',
            'duration_seconds' => 15,
            'whisper_confidence' => 0.40,
        ]);

        $score = $this->service->getQualityScore($audioSample);

        $this->assertLessThan(50, $score['score']);
        $this->assertEquals('poor', $score['label']);
    }

    public function test_validation_result_to_array(): void
    {
        $result = ValidationResult::failed(['Error 1', 'Error 2'], ['Warning 1']);

        $array = $result->toArray();

        $this->assertFalse($array['passed']);
        $this->assertCount(2, $array['errors']);
        $this->assertCount(1, $array['warnings']);
    }

    public function test_collection_validation_result_calculates_total_duration(): void
    {
        $sample1 = new AudioSample(['duration_seconds' => 30]);
        $sample2 = new AudioSample(['duration_seconds' => 45]);

        $result = CollectionValidationResult::passed([$sample1, $sample2]);

        $this->assertEquals(75, $result->getTotalDuration());
    }

    public function test_supported_audio_formats_are_recognized(): void
    {
        $supportedFormats = ['mp3', 'wav', 'm4a', 'ogg', 'flac', 'webm'];

        foreach ($supportedFormats as $format) {
            $file = [
                'path' => "/tmp/test.{$format}",
                'original_name' => "test.{$format}",
                'size' => 1024,
            ];

            $result = $this->service->validateForUpload($file);
            $this->assertTrue(
                $result->isPassed(),
                "Format {$format} should be supported"
            );
        }
    }
}