<?php

namespace Tests\Unit\Services;

use App\Services\AudioWatermarkService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AudioWatermarkServiceTest extends TestCase
{
    use RefreshDatabase;

    private AudioWatermarkService $service;
    private string $testAudioPath;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new AudioWatermarkService();
        $this->testAudioPath = tempnam(sys_get_temp_dir(), 'voicra_test_');
        file_put_contents($this->testAudioPath, str_repeat('FAKE_AUDIO_DATA_', 100));
    }

    protected function tearDown(): void
    {
        @unlink($this->testAudioPath);
        parent::tearDown();
    }

    public function test_returns_false_when_getid3_not_installed(): void
    {
        $result = $this->service->embedWatermark($this->testAudioPath, 'user-123', 'persona-456');

        $this->assertFalse($result);
    }

    public function test_verify_watermark_returns_null_when_getid3_not_installed(): void
    {
        $result = $this->service->verifyWatermark($this->testAudioPath);

        $this->assertNull($result);
    }

    public function test_verify_watermark_returns_null_when_no_watermark(): void
    {
        if (!file_exists(base_path('vendor/james-heinrich/getid3/getid3.php'))) {
            $this->markTestSkipped('getID3 not installed');
        }

        $result = $this->service->verifyWatermark($this->testAudioPath);

        $this->assertNull($result);
    }

    public function test_embed_watermark_handles_invalid_file_path(): void
    {
        $result = $this->service->embedWatermark('/nonexistent/path.mp3', 'user-123', 'persona-456');

        $this->assertFalse($result);
    }

    public function test_verify_watermark_handles_invalid_file_path(): void
    {
        $result = $this->service->verifyWatermark('/nonexistent/path.mp3');

        $this->assertNull($result);
    }
}