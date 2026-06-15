<?php

namespace App\Jobs;

use App\Models\AudioSample;
use App\Services\Contracts\TranscriptionService;
use App\Services\VoiceCloneProgressTracker;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class TranscribeAudioJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public int $timeout = 900;

    public function __construct(
        private AudioSample $audioSample
    ) {
        $this->onQueue('transcription');
    }

    public function handle(TranscriptionService $transcriber, VoiceCloneProgressTracker $progress): void
    {
        Log::info("TranscribeAudioJob: Starting", ['sample_id' => $this->audioSample->id]);

        $personaId = (string) $this->audioSample->persona_id;

        try {
            // Stage 1: fetch audio (feeds the build progress bar / ETA)
            $progress->set($personaId, 5, 'Preparing audio…');

            // Download audio from Minio to temp file
            $content = Storage::disk('s3')->get($this->audioSample->storage_path);
            $tempPath = tempnam(sys_get_temp_dir(), 'voicra_audio_');
            file_put_contents($tempPath, $content);

            // Stage 2: transcribing via the active driver (Whisper or Deepgram)
            $progress->set($personaId, 15, 'Transcribing audio…');
            $result = $transcriber->transcribe($tempPath, $this->audioSample->original_filename);

            // Quality check
            $confidence = $result['confidence'] ?? 0;
            $duration = $result['duration'] ?? 0;
            $minConfidence = config('voicra.whisper.min_confidence', 0.60);
            $minDuration = config('voicra.whisper.min_duration', 10);

            $qualityScore = 'clean';
            if ($duration < $minDuration) {
                $qualityScore = 'too_short';
            } elseif ($confidence < $minConfidence) {
                $qualityScore = 'noisy';
            }

            $status = ($qualityScore === 'clean') ? 'transcribed' : 'failed';

            $this->audioSample->update([
                'transcription_text' => $result['text'] ?? '',
                'whisper_confidence' => $confidence,
                'duration_seconds' => $duration,
                'quality_score' => $qualityScore,
                'status' => $status,
                'error_message' => ($qualityScore !== 'clean')
                    ? "Audio quality check failed: {$qualityScore}. " .
                      ($qualityScore === 'too_short'
                          ? "Duration {$duration}s is below minimum {$minDuration}s. Please upload a longer recording."
                          : "Confidence {$confidence} is below minimum {$minConfidence}. Please upload cleaner audio without background noise.")
                    : null,
            ]);

            if ($status === 'transcribed') {
                $progress->set($personaId, 20, 'Transcription complete…');
                \App\Jobs\CloneVoiceJob::dispatch($this->audioSample->persona);
            } else {
                $progress->set($personaId, 100, 'Audio quality too low');
            }

            Log::info("TranscribeAudioJob: Complete", [
                'sample_id' => $this->audioSample->id,
                'quality' => $qualityScore,
                'confidence' => $confidence,
                'duration' => $duration,
            ]);
        } catch (\Exception $e) {
            $this->audioSample->update([
                'status' => 'failed',
                'error_message' => "Transcription error: {$e->getMessage()}",
            ]);
            $progress->set($personaId, 100, 'Transcription failed');
            throw $e;
        } finally {
            if (isset($tempPath) && file_exists($tempPath)) {
                unlink($tempPath);
            }
        }
    }
}
