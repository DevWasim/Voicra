<?php

namespace Tests\Unit\Services;

use App\Services\WhisperService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class WhisperServiceTest extends TestCase
{
    use RefreshDatabase;

    private WhisperService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new WhisperService();
    }

    public function test_transcribe_returns_text_and_confidence(): void
    {
        Http::fake([
            'whisper:9000/transcribe' => Http::response([
                'text' => 'Hello world',
                'confidence' => 0.85,
                'duration' => 2.5,
            ], 200),
        ]);

        $result = $this->service->transcribe('test.wav', 'test.wav', 'base.en', 'en');

        $this->assertEquals('Hello world', $result['text']);
        $this->assertEquals(0.85, $result['confidence']);
        $this->assertEquals(2.5, $result['duration']);
    }

    public function test_transcribe_calculates_confidence_from_segments(): void
    {
        Http::fake([
            'whisper:9000/transcribe' => Http::response([
                'text' => 'Hello world',
                'segments' => [
                    ['avg_logprob' => -0.5],
                    ['avg_logprob' => -0.3],
                ],
            ], 200),
        ]);

        $result = $this->service->transcribe('test.wav', 'test.wav');

        $this->assertGreaterThan(0.5, $result['confidence']);
        $this->assertLessThanOrEqual(1.0, $result['confidence']);
    }

    public function test_transcribe_handles_api_failure(): void
    {
        Http::fake([
            'whisper:9000/transcribe' => Http::response(['error' => 'Server error'], 500),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Whisper transcription failed');

        $this->service->transcribe('test.wav', 'test.wav');
    }

    public function test_transcribe_from_stream_creates_and_cleans_temp_file(): void
    {
        Http::fake([
            'whisper:9000/transcribe' => Http::response([
                'text' => 'Transcribed from stream',
                'confidence' => 0.9,
            ], 200),
        ]);

        $audioData = str_repeat('FAKE_AUDIO', 1000);

        $result = $this->service->transcribeFromStream($audioData, 'audio.webm');

        $this->assertEquals('Transcribed from stream', $result['text']);
    }

    public function test_store_audio_returns_minio_path(): void
    {
        Storage::fake('s3');

        $tempPath = tempnam(sys_get_temp_dir(), 'test_audio_');
        file_put_contents($tempPath, 'fake audio content');

        $result = $this->service->storeAudio($tempPath, 'user-123', 'voice-notes');

        $this->assertStringContainsString('voice-notes/user-123/', $result);
        $this->assertStringEndsWith('.tmp', $result);

        Storage::disk('s3')->assertExists($result);

        @unlink($tempPath);
    }

    public function test_store_audio_from_bytes(): void
    {
        Storage::fake('s3');

        $audioBytes = str_repeat('AUDIO_DATA', 500);

        $result = $this->service->storeAudioFromBytes($audioBytes, 'user-456', 'test.mp3', 'audio-processing');

        $this->assertStringContainsString('audio-processing/user-456/', $result);
        Storage::disk('s3')->assertExists($result);
    }

    public function test_download_to_temp_returns_local_path(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio.mp3', 'test audio content');

        $tempPath = $this->service->downloadToTemp('test/audio.mp3');

        $this->assertFileExists($tempPath);
        $this->assertEquals('test audio content', file_get_contents($tempPath));

        @unlink($tempPath);
    }

    public function test_download_to_temp_throws_for_missing_file(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('File not found in Minio');

        $this->service->downloadToTemp('nonexistent/file.mp3');
    }

    public function test_delete_audio_removes_from_minio(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio.mp3', 'content');

        $result = $this->service->deleteAudio('test/audio.mp3');

        $this->assertTrue($result);
        Storage::disk('s3')->assertMissing('test/audio.mp3');
    }

    public function test_delete_audio_returns_false_for_missing_file(): void
    {
        $result = $this->service->deleteAudio('nonexistent/audio.mp3');

        $this->assertFalse($result);
    }

    public function test_is_healthy_returns_true_when_service_available(): void
    {
        Http::fake([
            'whisper:9000/health' => Http::response(['status' => 'ok'], 200),
        ]);

        $this->assertTrue($this->service->isHealthy());
    }

    public function test_is_healthy_returns_false_when_service_unavailable(): void
    {
        Http::fake([
            'whisper:9000/health' => Http::response([], 500),
        ]);

        $this->assertFalse($this->service->isHealthy());
    }

    public function test_is_healthy_returns_false_on_connection_error(): void
    {
        Http::fake(function () {
            throw new \Exception('Connection refused');
        });

        $this->assertFalse($this->service->isHealthy());
    }

    public function test_transcribe_uses_default_language(): void
    {
        Http::fakeSequence()
            ->whenServing(function ($request) {
                $this->assertStringContainsString('language', $request->body());
                return Http::response(['text' => 'test', 'confidence' => 0.8], 200);
            });

        $result = $this->service->transcribe('test.wav', 'test.wav');

        $this->assertIsArray($result);
    }

    public function test_transcribe_from_minio_downloads_and_transcribes(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('test/audio.mp3', 'fake audio content');

        Http::fake([
            'whisper:9000/transcribe' => Http::response([
                'text' => 'Transcribed from Minio',
                'confidence' => 0.88,
            ], 200),
        ]);

        $result = $this->service->transcribeFromMinio('test/audio.mp3', 'audio.mp3');

        $this->assertEquals('Transcribed from Minio', $result['text']);
        $this->assertEquals(0.88, $result['confidence']);
    }

    public function test_transcribe_normalizes_missing_confidence(): void
    {
        Http::fake([
            'whisper:9000/transcribe' => Http::response([
                'text' => 'test',
            ], 200),
        ]);

        $result = $this->service->transcribe('test.wav', 'test.wav');

        $this->assertEquals(0.75, $result['confidence']);
    }

    public function test_upload_and_transcribe_stores_and_transcribes(): void
    {
        Storage::fake('s3');

        Http::fake([
            'whisper:9000/transcribe' => Http::response([
                'text' => 'Voice note content',
                'confidence' => 0.85,
                'duration' => 5.0,
            ], 200),
        ]);

        $tempPath = tempnam(sys_get_temp_dir(), 'voice_');
        file_put_contents($tempPath, 'voice audio data');

        $result = $this->service->uploadAndTranscribe($tempPath, 'user-789', 'persona-123');

        $this->assertEquals('Voice note content', $result['text']);
        $this->assertEquals(0.85, $result['confidence']);
        $this->assertStringContainsString('voice-notes/user-789/', $result['minio_path']);
        $this->assertTrue($result['meets_threshold']);

        @unlink($tempPath);
    }
}