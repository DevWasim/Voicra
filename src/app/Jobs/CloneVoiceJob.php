<?php

namespace App\Jobs;

use App\Models\AudioSample;
use App\Models\Persona;
use App\Services\AudioPreprocessorService;
use App\Services\VoiceCloneProgressTracker;
use App\Services\VoiceCloneService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\Middleware\WithoutOverlapping;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class CloneVoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;

    // Fail fast: the ElevenLabs clone call itself is capped at 60s, so a 90s job
    // timeout means a stalled API surfaces as a clean failure quickly rather than
    // leaving the building screen spinning for minutes.
    public int $timeout = 90;

    /**
     * Prevent two clone jobs for the same persona from running at once
     * (e.g. a stray dispatch racing the onboarding kickoff).
     */
    public function middleware(): array
    {
        return [(new WithoutOverlapping('clone-voice:' . $this->persona->id))->dontRelease()];
    }

    /**
     * @param  string|null $enhancementWorkdir  Disk-relative dir holding part1/part2
     *                                           when the source audio was split (>30s).
     */
    public function __construct(
        private Persona $persona,
        private ?string $enhancementWorkdir = null
    ) {
        // Horizon only supervises the 'redis' connection. Without pinning the
        // connection here the job would inherit the app default (database) and
        // never be processed, stalling the build screen at 0%.
        $this->onConnection('redis')->onQueue('synthesis');
    }

    public function handle(
        VoiceCloneService $voiceService,
        VoiceCloneProgressTracker $progress,
        AudioPreprocessorService $preprocessor
    ): void {
        $id = $this->persona->id;
        $startedAt = microtime(true);
        Log::channel('voice_pipeline')->info('CloneVoiceJob: Starting', ['persona_id' => $id]);

        // Idempotency guard: never re-clone a persona that already has a usable
        // voice or is mid-clone. Cloning is expensive (ElevenLabs upload of every
        // sample), so a duplicate dispatch must be a no-op.
        $this->persona->refresh();
        if ($this->persona->hasVoice() || $this->persona->voice_status === Persona::VOICE_CLONING) {
            Log::channel('voice_pipeline')->info('CloneVoiceJob: Skipping, voice already present or in progress', [
                'persona_id' => $id,
                'voice_status' => $this->persona->voice_status,
                'has_voice' => $this->persona->hasVoice(),
            ]);

            // Still chain enhancement if a Part 2 split is waiting and we already have a voice.
            if ($this->persona->hasVoice() && $this->enhancementWorkdir) {
                VoiceEnhancementJob::dispatch($this->persona->fresh(), $this->enhancementWorkdir);
            }
            return;
        }

        // Mark start: resets stale timing + records started_at for ETA seeding.
        $progress->start($id);
        $this->persona->update(['voice_status' => Persona::VOICE_CLONING, 'clone_progress' => 10]);
        $progress->set($id, 10, 'Analyzing audio…');
        // Clone from any uploaded sample that hasn't outright failed. We do NOT
        // wait for Whisper transcription here: ElevenLabs analyses the raw audio
        // itself, and transcription (used for quality scoring / memories) runs in
        // parallel off the critical path. This is what removes the multi-minute
        // wait that previously gated cloning behind CPU Whisper.
        $samples = $this->persona->audioSamples()
            ->where('status', '!=', 'failed')
            ->get();

        if ($samples->isEmpty()) {
            Log::channel('voice_pipeline')->warning('CloneVoiceJob: No usable audio samples', ['persona_id' => $id]);
            $this->persona->update(['voice_status' => Persona::VOICE_FAILED]);
            $progress->set($id, 100, 'No usable audio');
            return;
        }

        $tempFiles = [];

        try {
            // ── 20% — ffmpeg preprocessing of every sample (mono/22050/128k, silence-trim, loudnorm)
            $preparedPaths = [];
            foreach ($samples as $sample) {
                $local = $this->downloadToTemp($sample->storage_path);
                $tempFiles[] = $local;
                $preparedPaths[] = $preprocessor->process($local, $id);
            }
            $progress->set($id, 20, 'Optimizing audio quality…');

            // ── 40% — upload to ElevenLabs begins
            $progress->set($id, 40, 'Uploading to voice engine…');
            $voiceId = $voiceService->cloneVoiceFromLocalFiles($this->persona, $preparedPaths);

            // ── 75% — API returned a voice_id
            $progress->set($id, 75, 'Voice model is being built…');

            // Mark samples as cloned, but never clobber a sample still being
            // transcribed (that flips to 'transcribed'/'failed' on its own).
            $samples->each(function ($s) {
                if (! in_array($s->status, ['pending', 'processing'], true)) {
                    $s->update(['status' => 'cloned']);
                }
            });

            // ── 90% — voice_id persisted (cloneVoiceFromLocalFiles already saved it)
            $this->persona->update(['clone_progress' => 90]);
            $progress->set($id, 90, 'Saving your memorial…');

            // ── 100% — voice ready
            $this->persona->update([
                'voice_status' => Persona::VOICE_READY_BASIC,
                'clone_progress' => 100,
            ]);
            $progress->set($id, 100, 'Memorial is ready ✓');

            // Record this clone's duration into the rolling average (window of last 20).
            $progress->recordCompletedDuration($id, (int) round((microtime(true) - $startedAt) * 1000));

            Log::channel('voice_pipeline')->info('CloneVoiceJob: Voice cloned', [
                'persona_id' => $id,
                'voice_id' => $voiceId,
                'samples_used' => $samples->count(),
            ]);

            // Kick off background enhancement only when a Part 2 split exists.
            if ($this->enhancementWorkdir) {
                VoiceEnhancementJob::dispatch($this->persona->fresh(), $this->enhancementWorkdir);
            }
        } catch (\Exception $e) {
            // Mark samples as failed so UI doesn't get stuck
            $samples->each(fn ($s) => $s->update([
                'status' => 'failed',
                'error_message' => 'Voice cloning failed: ' . $e->getMessage(),
            ]));

            $this->persona->update(['voice_status' => Persona::VOICE_FAILED]);
            $progress->set($id, 100, 'Voice unavailable');

            Log::channel('voice_pipeline')->error('CloneVoiceJob: Failed', [
                'persona_id' => $id,
                'error' => $e->getMessage(),
            ]);
            // Don't rethrow, let the job complete as failed cleanly so UI proceeds
        } finally {
            foreach ($tempFiles as $tmp) {
                if (is_file($tmp)) {
                    @unlink($tmp);
                }
            }
            $preprocessor->cleanup($id);
        }
    }

    /**
     * Pull an s3-stored sample down to a local temp file for ffmpeg processing.
     */
    private function downloadToTemp(string $storagePath): string
    {
        $ext = pathinfo($storagePath, PATHINFO_EXTENSION) ?: 'mp3';
        $tmp = sys_get_temp_dir() . '/voicra_' . Str::uuid()->toString() . '.' . $ext;

        $contents = Storage::disk('s3')->get($storagePath);
        if ($contents === null) {
            throw new \RuntimeException("Audio sample not found in storage: {$storagePath}");
        }

        file_put_contents($tmp, $contents);

        return $tmp;
    }

    /**
     * Last-resort safety net. Runs if the job times out or exhausts retries
     * (e.g. ElevenLabs unreachable). Guarantees the persona reaches a terminal
     * state so the building screen stops polling forever and the user can move on.
     */
    public function failed(?Throwable $e): void
    {
        $progress = app(VoiceCloneProgressTracker::class);

        $this->persona->refresh();

        // If a previous attempt already produced a voice, leave it intact.
        if ($this->persona->hasVoice()) {
            return;
        }

        $this->persona->update(['voice_status' => Persona::VOICE_FAILED, 'clone_progress' => 100]);
        $progress->set($this->persona->id, 100, 'Voice unavailable');

        Log::channel('voice_pipeline')->error('CloneVoiceJob: terminal failure', [
            'persona_id' => $this->persona->id,
            'error' => $e?->getMessage(),
        ]);
    }
}
