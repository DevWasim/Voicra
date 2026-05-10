<?php

namespace Tests\Unit\Console\Commands;

use App\Console\Commands\CleanupTempAudioCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class CleanupTempAudioCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_dry_run_does_not_delete_files(): void
    {
        Storage::fake('s3');
        Storage::disk('s3')->put('temp/voice-notes/user1/old-file.mp3', 'old content');

        $this->artisan('voicra:cleanup-temp-audio', ['--dry-run' => true])
            ->assertSuccessful();

        Storage::disk('s3')->assertExists('temp/voice-notes/user1/old-file.mp3');
    }

    public function test_deletes_old_voice_note_files(): void
    {
        Storage::fake('s3');

        Storage::disk('s3')->put('temp/voice-notes/user1/old-file.mp3', 'old content');
        Storage::disk('s3')->put('temp/voice-notes/user1/new-file.mp3', 'new content');

        $this->artisan('voicra:cleanup-temp-audio')
            ->assertSuccessful();

        Storage::disk('s3')->assertMissing('temp/voice-notes/user1/old-file.mp3');
        Storage::disk('s3')->assertExists('temp/voice-notes/user1/new-file.mp3');
    }

    public function test_deletes_old_audio_processing_files(): void
    {
        Storage::fake('s3');

        Storage::disk('s3')->put('temp/audio-processing/user1/old.wav', 'old content');

        $this->artisan('voicra:cleanup-temp-audio')
            ->assertSuccessful();

        Storage::disk('s3')->assertMissing('temp/audio-processing/user1/old.wav');
    }

    public function test_deletes_old_transcription_files(): void
    {
        Storage::fake('s3');

        Storage::disk('s3')->put('temp/transcriptions/user1/old.mp3', 'old content');

        $this->artisan('voicra:cleanup-temp-audio')
            ->assertSuccessful();

        Storage::disk('s3')->assertMissing('temp/transcriptions/user1/old.mp3');
    }

    public function test_preserves_files_under_24_hours(): void
    {
        Storage::fake('s3');

        Storage::disk('s3')->put('temp/voice-notes/user1/recent.mp3', 'recent content');

        $this->artisan('voicra:cleanup-temp-audio')
            ->assertSuccessful();

        Storage::disk('s3')->assertExists('temp/voice-notes/user1/recent.mp3');
    }

    public function test_handles_empty_directories(): void
    {
        Storage::fake('s3');

        $this->artisan('voicra:cleanup-temp-audio')
            ->assertSuccessful();
    }

    public function test_output_shows_cleanup_summary(): void
    {
        Storage::fake('s3');

        $this->artisan('voicra:cleanup-temp-audio')
            ->expectsOutput('Cleanup complete:')
            ->assertSuccessful();
    }

    public function test_deletes_from_multiple_paths(): void
    {
        Storage::fake('s3');

        Storage::disk('s3')->put('temp/voice-notes/user1/old1.mp3', 'content');
        Storage::disk('s3')->put('temp/audio-processing/user1/old2.wav', 'content');
        Storage::disk('s3')->put('temp/transcriptions/user1/old3.mp3', 'content');

        $this->artisan('voicra:cleanup-temp-audio')
            ->assertSuccessful();

        Storage::disk('s3')->assertMissing('temp/voice-notes/user1/old1.mp3');
        Storage::disk('s3')->assertMissing('temp/audio-processing/user1/old2.wav');
        Storage::disk('s3')->assertMissing('temp/transcriptions/user1/old3.mp3');
    }

    public function test_preserves_non_temp_files(): void
    {
        Storage::fake('s3');

        Storage::disk('s3')->put('voice-notes/user1/permanent.mp3', 'permanent content');

        $this->artisan('voicra:cleanup-temp-audio')
            ->assertSuccessful();

        Storage::disk('s3')->assertExists('voice-notes/user1/permanent.mp3');
    }
}