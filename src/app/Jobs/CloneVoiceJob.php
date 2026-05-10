<?php

namespace App\Jobs;

use App\Models\AudioSample;
use App\Models\Persona;
use App\Services\VoiceCloneService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class CloneVoiceJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 2;
    public int $timeout = 180;

    public function __construct(
        private Persona $persona
    ) {
        $this->onQueue('synthesis');
    }

    public function handle(VoiceCloneService $voiceService): void
    {
        Log::info("CloneVoiceJob: Starting", ['persona_id' => $this->persona->id]);

        // Get all transcribed audio samples that passed quality checks
        $samples = $this->persona->audioSamples()
            ->where('status', 'transcribed')
            ->where('quality_score', 'clean')
            ->get();

        if ($samples->isEmpty()) {
            Log::warning("CloneVoiceJob: No clean audio samples", ['persona_id' => $this->persona->id]);
            return;
        }

        $audioPaths = $samples->pluck('storage_path')->toArray();

        try {
            $voiceId = $voiceService->cloneVoice($this->persona, $audioPaths);

            // Mark all samples as cloned
            $samples->each(fn($s) => $s->update(['status' => 'cloned']));

            Log::info("CloneVoiceJob: Voice cloned", [
                'persona_id' => $this->persona->id,
                'voice_id' => $voiceId,
                'samples_used' => $samples->count(),
            ]);
        } catch (\Exception $e) {
            // Mark samples as failed so UI doesn't get stuck
            $samples->each(fn($s) => $s->update([
                'status' => 'failed',
                'error_message' => "Voice cloning failed: " . $e->getMessage()
            ]));

            Log::error("CloneVoiceJob: Failed", [
                'persona_id' => $this->persona->id,
                'error' => $e->getMessage(),
            ]);
            // Don't rethrow, let the job complete as failed cleanly so UI proceeds
        }
    }
}
