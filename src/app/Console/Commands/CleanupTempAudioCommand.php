<?php

namespace App\Console\Commands;

use App\Models\AudioSample;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Log;

/**
 * CleanupTempAudioCommand
 *
 * Removes stale temporary audio files from Minio storage.
 *
 * Nega: Voice notes and audio processing create temporary files that can
 * accumulate over time and consume storage. This command runs hourly to
 * prevent storage bloat.
 *
 * Usage: php artisan voicro:cleanup-temp-audio
 */
class CleanupTempAudioCommand extends Command
{
    protected $signature = 'voicra:cleanup-temp-audio {--dry-run}';

    protected $description = 'Clean up stale temporary audio files from Minio storage';

    private const MAX_AGE_HOURS = 24;
    private const BATCH_SIZE = 100;

    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $cutoff = now()->subHours(self::MAX_AGE_HOURS);

        if ($dryRun) {
            $this->warn('DRY RUN - no files will be deleted');
        }

        $paths = ['temp/voice-notes', 'temp/audio-processing', 'temp/transcriptions'];
        $totalDeleted = 0;
        $totalFreed = 0;

        foreach ($paths as $path) {
            $result = $this->cleanPath($path, $cutoff, $dryRun);
            $totalDeleted += $result['deleted'];
            $totalFreed += $result['freed_mb'];
        }

        $this->info("Cleanup complete: {$totalDeleted} files deleted, " . round($totalFreed, 2) . " MB freed");

        // Now clean up Onboarding AudioSamples
        $this->info('Scanning onboarding audio samples...');
        $samples = AudioSample::where(function ($query) use ($cutoff) {
                $query->whereIn('status', ['cloned', 'failed'])
                      ->orWhere('created_at', '<', $cutoff);
            })
            ->whereNotNull('storage_path')
            ->get();

        $sampleDeleted = 0;
        foreach ($samples as $sample) {
            try {
                if ($disk->exists($sample->storage_path)) {
                    $sizeMb = $disk->size($sample->storage_path) / 1024 / 1024;
                    if (!$dryRun) {
                        $disk->delete($sample->storage_path);
                    }
                    $sampleDeleted++;
                    $totalFreed += $sizeMb;
                }
                if (!$dryRun) {
                    $sample->update(['storage_path' => null]);
                }
            } catch (\Exception $e) {
                Log::error("Failed to clean audio sample {$sample->id}: " . $e->getMessage());
            }
        }

        $this->info("Onboarding cleanup complete: {$sampleDeleted} files deleted.");
        $totalDeleted += $sampleDeleted;

        if (!$dryRun) {
            Log::channel('cleanup')->info('Temp audio cleanup completed', [
                'files_deleted' => $totalDeleted,
                'mb_freed' => round($totalFreed, 2),
            ]);
        }

        return self::SUCCESS;
    }

    private function cleanPath(string $path, \Carbon\Carbon $cutoff, bool $dryRun): array
    {
        $disk = Storage::disk('s3');
        $deleted = 0;
        $freedMb = 0;

        try {
            $files = $disk->files($path);
            $this->info("Scanning {$path}: " . count($files) . " files");

            foreach (array_chunk($files, self::BATCH_SIZE) as $batch) {
                foreach ($batch as $file) {
                    $lastModified = $disk->lastModified($file);

                    if ($lastModified && $lastModified < $cutoff->timestamp) {
                        $sizeMb = $disk->size($file) / 1024 / 1024;

                        if (!$dryRun) {
                            $disk->delete($file);
                        }

                        $deleted++;
                        $freedMb += $sizeMb;
                    }
                }
            }
        } catch (\Exception $e) {
            Log::error("Failed to clean {$path}: " . $e->getMessage());
        }

        return ['deleted' => $deleted, 'freed_mb' => $freedMb];
    }
}