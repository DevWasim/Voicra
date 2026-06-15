<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

/**
 * AudioPreprocessorService
 *
 * Cleans and compresses an audio file in a single ffmpeg pass before it is sent to
 * ElevenLabs Instant Voice Cloning. The pipeline:
 *   - downmixes to mono
 *   - resamples to 22050 Hz
 *   - encodes to 128 kbps MP3
 *   - strips leading/trailing silence (silenceremove, -50dB threshold, 0.3s min)
 *   - normalises loudness (loudnorm)
 *
 * Everything runs in one ffmpeg invocation via Symfony Process, matching the
 * conventions already used by {@see AudioSplitterService}. On any failure (or when
 * preprocessing is disabled / ffmpeg is unavailable) the original path is returned
 * so the caller can proceed unchanged — a clone with un-optimised audio is far
 * better than a failed clone. All activity is logged to the `voice_pipeline` channel.
 */
class AudioPreprocessorService
{
    private string $ffmpeg;
    private bool $enabled;
    private int $sampleRate;
    private int $channels;
    private string $bitrate;
    private string $silenceThreshold;
    private string $silenceMinDuration;
    private int $timeout;
    private string $disk;
    private string $workDir;

    public function __construct()
    {
        $pipeline = (array) config('voicra.voice_pipeline');
        $pre = (array) ($pipeline['preprocess'] ?? []);

        $this->ffmpeg = (string) ($pipeline['ffmpeg_binary'] ?? 'ffmpeg');
        $this->enabled = (bool) ($pre['enabled'] ?? true);
        $this->sampleRate = (int) ($pre['sample_rate'] ?? 22050);
        $this->channels = (int) ($pre['channels'] ?? 1);
        $this->bitrate = (string) ($pre['bitrate'] ?? '128k');
        $this->silenceThreshold = (string) ($pre['silence_threshold_db'] ?? '-50dB');
        $this->silenceMinDuration = (string) ($pre['silence_min_duration'] ?? '0.3');
        $this->timeout = (int) ($pipeline['process_timeout'] ?? 120);
        $this->disk = (string) ($pipeline['split_disk'] ?? 'local');
        $this->workDir = (string) ($pre['work_dir'] ?? 'voice-preprocess');
    }

    /**
     * Preprocess a local audio file and return the absolute path to the cleaned MP3.
     *
     * @param  string  $absoluteSourcePath  Absolute path to a local audio file.
     * @param  string  $personaUuid         Used to namespace the working directory.
     * @return string  Absolute path to the processed file, or the original on fallback.
     */
    public function process(string $absoluteSourcePath, string $personaUuid): string
    {
        if (! $this->enabled) {
            return $absoluteSourcePath;
        }

        if (! is_file($absoluteSourcePath)) {
            $this->log('warning', 'Preprocess source missing; using original path', [
                'path' => $absoluteSourcePath,
            ]);

            return $absoluteSourcePath;
        }

        $relativeDir = trim($this->workDir, '/') . '/' . $personaUuid;
        Storage::disk($this->disk)->makeDirectory($relativeDir);
        $absoluteDir = Storage::disk($this->disk)->path($relativeDir);
        $output = $absoluteDir . '/' . Str::uuid()->toString() . '.mp3';

        try {
            $this->run([
                $this->ffmpeg, '-y',
                '-i', $absoluteSourcePath,
                // Single combined audio filter chain.
                '-af', $this->buildFilterChain(),
                '-ac', (string) $this->channels,
                '-ar', (string) $this->sampleRate,
                '-codec:a', 'libmp3lame',
                '-b:a', $this->bitrate,
                $output,
            ]);

            if (! is_file($output) || filesize($output) === 0) {
                throw new \RuntimeException('ffmpeg produced an empty output file');
            }

            $this->log('info', 'Audio preprocessed for IVC', [
                'persona_id' => $personaUuid,
                'source' => basename($absoluteSourcePath),
                'output' => basename($output),
                'source_bytes' => filesize($absoluteSourcePath) ?: null,
                'output_bytes' => filesize($output) ?: null,
            ]);

            return $output;
        } catch (\Throwable $e) {
            $this->log('error', 'Audio preprocessing failed; falling back to original file', [
                'persona_id' => $personaUuid,
                'source' => basename($absoluteSourcePath),
                'error' => $e->getMessage(),
            ]);

            return $absoluteSourcePath;
        }
    }

    /**
     * Remove the per-persona working directory of preprocessed files.
     */
    public function cleanup(string $personaUuid): void
    {
        $relativeDir = trim($this->workDir, '/') . '/' . $personaUuid;

        try {
            Storage::disk($this->disk)->deleteDirectory($relativeDir);
        } catch (\Throwable $e) {
            $this->log('warning', 'Failed to clean up preprocess workdir', [
                'workdir' => $relativeDir,
                'error' => $e->getMessage(),
            ]);
        }
    }

    /**
     * Build the combined silenceremove + loudnorm filter chain.
     *
     * silenceremove is applied to the head, then the stream is reversed and trimmed
     * again to clip the tail, reversed back, and finally loudnorm normalises volume.
     */
    private function buildFilterChain(): string
    {
        $trim = sprintf(
            'start_periods=1:start_duration=%s:start_threshold=%s:'
            . 'stop_periods=1:stop_duration=%s:stop_threshold=%s',
            $this->silenceMinDuration,
            $this->silenceThreshold,
            $this->silenceMinDuration,
            $this->silenceThreshold
        );

        return implode(',', [
            'silenceremove=' . $trim,
            'areverse',
            'silenceremove=' . $trim,
            'areverse',
            'loudnorm=I=-16:TP=-1.5:LRA=11',
        ]);
    }

    private function run(array $command): void
    {
        $process = new Process($command);
        $process->setTimeout($this->timeout);
        $process->run();

        if (! $process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }
    }

    private function log(string $level, string $message, array $context = []): void
    {
        Log::channel('voice_pipeline')->{$level}($message, $context);
    }
}
