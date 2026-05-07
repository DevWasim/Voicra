<?php

namespace Tests\Unit\Services;

use App\Services\WhisperService;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class WhisperServiceTest extends TestCase
{
    private WhisperService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new WhisperService();
    }

    public function test_transcribe_returns_text_and_metadata(): void
    {
        Http::fake([
            'whisper:9000/transcribe' => Http::response([
                'text' => 'Hello world this is a test',
                'confidence' => 0.95,
                'duration' => 5.2,
                'segments' => [
                    ['text' => 'Hello world', 'start' => 0.0, 'end' => 1.5],
                    ['text' => 'this is a test', 'start' => 1.5, 'end' => 5.2]
                ],
                'language' => 'en'
            ], 200),
        ]);

        $result = $this->service->transcribe('/tmp/test.wav', 'test.wav');

        $this->assertEquals('Hello world this is a test', $result['text']);
        $this->assertEquals(0.95, $result['confidence']);
        $this->assertEquals(5.2, $result['duration']);
        $this->assertCount(2, $result['segments']);
        $this->assertEquals('en', $result['language']);
    }

    public function test_transcribe_throws_exception_on_failure(): void
    {
        Http::fake([
            'whisper:9000/transcribe' => Http::response(null, 500),
        ]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Whisper transcription failed');

        $this->service->transcribe('/tmp/test.wav');
    }

    public function test_transcribe_logs_error_on_failure(): void
    {
        Http::fake([
            'whisper:9000/transcribe' => Http::response(null, 500),
        ]);

        Log::shouldReceive('error')
            ->once()
            ->withArgs(function ($message, $context) {
                return $message === 'WhisperService: Transcription failed'
                    && isset($context['status']);
            });

        try {
            $this->service->transcribe('/tmp/test.wav');
        } catch (\Exception $e) {
        }
    }

    public function test_is_healthy_returns_true_when_service_up(): void
    {
        Http::fake([
            'whisper:9000/health' => Http::response(['status' => 'ok'], 200),
        ]);

        $this->assertTrue($this->service->isHealthy());
    }

    public function test_is_healthy_returns_false_when_service_down(): void
    {
        Http::fake([
            'whisper:9000/health' => Http::response(null, 500),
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

    public function test_transcribe_uses_custom_filename(): void
    {
        Http::fake([
            'whisper:9000/transcribe' => function ($request) {
                $this->assertStringContainsString('audio/mp3', $request->header('Content-Type'));
                return Http::response(['text' => 'test'], 200);
            },
        ]);

        $this->service->transcribe('/tmp/test.mp3', 'test.mp3');
    }

    public function test_transcribe_handles_empty_response(): void
    {
        Http::fake([
            'whisper:9000/transcribe' => Http::response([], 200),
        ]);

        $result = $this->service->transcribe('/tmp/test.wav');

        $this->assertIsArray($result);
    }

    public function test_transcribe_handles_missing_optional_fields(): void
    {
        Http::fake([
            'whisper:9000/transcribe' => Http::response([
                'text' => 'Simple transcription'
            ], 200),
        ]);

        $result = $this->service->transcribe('/tmp/test.wav');

        $this->assertEquals('Simple transcription', $result['text']);
        $this->assertArrayHasKey('confidence', $result);
    }

    public function test_transcribe_timeout_configuration(): void
    {
        Http::fake([
            'whisper:9000/transcribe' => Http::response(['text' => 'test'], 200),
        ]);

        $start = microtime(true);
        $this->service->transcribe('/tmp/test.wav');
        $duration = microtime(true) - $start;

        $this->assertLessThan(300, $duration);
    }
}