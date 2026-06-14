<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

/**
 * AudioSplitterService
 *
 * Detects the precise duration of an uploaded audio sample (ffprobe) and, when it
 * exceeds the configured threshold, splits it into a fast Part 1 (for Instant Voice
 * Cloning) and a Part 2 remainder (for later background enhancement).
 *
 * Every ffmpeg / ffprobe invocation is wrapped so that if the binaries are missing
 * or fail, we fall back gracefully to no-split behaviour and the caller simply uses
 * the original file. Failures are logged to the dedicated `voice_pipeline` channel.
 */
class AudioSplitterService
{
    private string $ffmpeg;
    private string $ffprobe;
    private int $threshold;
    private int $fastPartSeconds;
    private int $timeout;
    private string $disk;
    private string $baseDir;

    public function __construct()
    {
        $this->ffmpeg = (string) config('voicra.voice_pipeline.ffmpeg_binary', 'ffmpeg');
        $this->ffprobe = (string) config('voicra.voice_pipeline.ffprobe_binary', 'ffprobe');
        $this->threshold = (int) config('voicra.voice_pipeline.split_threshold_seconds', 30);
        $this->fastPartSeconds = (int) config('voicra.voice_pipeline.fast_part_seconds', 30);
        $this->timeout = (int) config('voicra.voice_pipeline.process_timeout', 120);
        $this->disk = (string) config('voicra.voice_pipeline.split_disk', 'local');
        $this->baseDir = (string) config('voicra.voice_pipeline.split_dir', 'voice-splits');
    }

    /**
     * Detect duration of a local file in milliseconds, or null if undetectable.
     */
    public function durationMs(string $absolutePath): ?int
    {
        if (! is_file($absolutePath)) {
            return null;
        }

        try {
            $process = new Process([
                $this->ffprobe,
                '-v', 'error',
                '-show_entries', 'format=duration',
                '-of', 'default=noprint_wrappers=1:nokey=1',
                $absolutePath,
            ]);
            $process->setTimeout($this->timeout);
            $process->run();

            if (! $process->isSuccessful()) {
                throw new ProcessFailedException($process);
            }

            $seconds = (float) trim($process->getOutput());
            if ($seconds <= 0) {
                return null;
            }

            return (int) round($seconds * 1000);
        } catch (\Throwable $e) {
            $this->log('warning', 'ffprobe duration detection failed; assuming unknown duration', [
                'path' => $absolutePath,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Split an audio file for a persona.
     *
     * Returns an array describing the outcome:
     *   [
     *     'split'        => bool,    // whether a real split happened
     *     'duration_ms'  => ?int,
     *     'part1_path'   => string,  // absolute local path to use for IVC
     *     'part2_path'   => ?string, // absolute local path, present only when split
     *     'workdir'      => ?string, // disk-relative directory for cleanup
     *   ]
     *
     * On any failure or when ffmpeg is unavailable, `split` is false and `part1_path`
     * points at the original file so the caller can proceed unchanged.
     */
    public function splitForPersona(string $personaUuid, string $absoluteSourcePath): array
    {
        $fallback = [
            'split' => false,
            'duration_ms' => null,
            'part1_path' => $absoluteSourcePath,
            'part2_path' => null,
            'workdir' => null,
        ];

        $durationMs = $this->durationMs($absoluteSourcePath);
        $fallback['duration_ms'] = $durationMs;

        // Unknown duration or under threshold: no split needed.
        if ($durationMs === null || $durationMs <= $this->threshold * 1000) {
            return $fallback;
        }

        $relativeDir = trim($this->baseDir, '/') . '/' . $personaUuid;
        Storage::disk($this->disk)->makeDirectory($relativeDir);
        $absoluteDir = Storage::disk($this->disk)->path($relativeDir);
        $ext = pathinfo($absoluteSourcePath, PATHINFO_EXTENSION) ?: 'mp3';
        $part1 = $absoluteDir . '/part1.' . $ext;
        $part2 = $absoluteDir . '/part2.' . $ext;

        try {
            // Part 1: first N seconds, stream-copied for speed.
            $this->runFfmpeg([
                $this->ffmpeg, '-y',
                '-i', $absoluteSourcePath,
                '-t', (string) $this->fastPartSeconds,
                '-c', 'copy',
                $part1,
            ]);

            // Part 2: the remainder.
            $this->runFfmpeg([
                $this->ffmpeg, '-y',
                '-i', $absoluteSourcePath,
                '-ss', (string) $this->fastPartSeconds,
                '-c', 'copy',
                $part2,
            ]);

            if (! is_file($part1) || ! is_file($part2)) {
                throw new \RuntimeException('ffmpeg produced no output files');
            }

            return [
                'split' => true,
                'duration_ms' => $durationMs,
                'part1_path' => $part1,
                'part2_path' => $part2,
                'workdir' => $relativeDir,
            ];
        } catch (\Throwable $e) {
            $this->log('error', 'ffmpeg split failed; falling back to no-split', [
                'persona' => $personaUuid,
                'error' => $e->getMessage(),
            ]);

            return $fallback;
        }
    }

    /**
     * Concatenate the original parts back into a single file for enhancement.
     * Returns the absolute path on success or null on failure.
     */
    public function concat(string $personaUuid, string $part1, string $part2): ?string
    {
        $relativeDir = trim($this->baseDir, '/') . '/' . $personaUuid;
        Storage::disk($this->disk)->makeDirectory($relativeDir);
        $absoluteDir = Storage::disk($this->disk)->path($relativeDir);
        $ext = pathinfo($part1, PATHINFO_EXTENSION) ?: 'mp3';
        $listFile = $absoluteDir . '/concat.txt';
        $output = $absoluteDir . '/full.' . $ext;

        try {
            file_put_contents(
                $listFile,
                "file '" . str_replace("'", "'\\''", $part1) . "'\n" .
                "file '" . str_replace("'", "'\\''", $part2) . "'\n"
            );

            $this->runFfmpeg([
                $this->ffmpeg, '-y',
                '-f', 'concat',
                '-safe', '0',
                '-i', $listFile,
                '-c', 'copy',
                $output,
            ]);

            return is_file($output) ? $output : null;
        } catch (\Throwable $e) {
            $this->log('error', 'ffmpeg concat failed', [
                'persona' => $personaUuid,
                'error' => $e->getMessage(),
            ]);

            return null;
        }
    }

    /**
     * Remove the working directory for a persona's splits.
     */
    public function cleanup(?string $relativeWorkdir): void
    {
        if (! $relativeWorkdir) {
            return;
        }

        try {
            Storage::disk($this->disk)->deleteDirectory($relativeWorkdir);
        } catch (\Throwable $e) {
            $this->log('warning', 'failed to clean up voice split workdir', [
                'workdir' => $relativeWorkdir,
                'error' => $e->getMessage(),
            ]);
        }
    }

    private function runFfmpeg(array $command): void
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
