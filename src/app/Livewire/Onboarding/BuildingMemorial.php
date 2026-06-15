<?php

namespace App\Livewire\Onboarding;

use App\Jobs\CloneVoiceJob;
use App\Jobs\GeneratePersonalitySummaryJob;
use App\Models\Persona;
use App\Services\VoiceCloneProgressTracker;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

/**
 * Step 5: Building Your Memorial — live progress screen with polling.
 */
class BuildingMemorial extends Component
{
    public Persona $persona;
    public array $progress = [];
    public bool $isReady = false;

    // Live voice-clone progress (sourced from VoiceCloneProgressTracker / Redis).
    public int $clonePercent = 0;
    public string $cloneLabel = 'Preparing...';
    public ?int $cloneEtaSeconds = null;
    public ?string $cloneEtaHuman = null;

    /** Live overall progress for the bar. */
    public int $percent = 0;
    public string $stageLabel = 'Preparing…';
    public ?int $etaSeconds = null;
    public bool $hasFailed = false;

    public function mount(string $personaId): void
    {
        $this->persona = Persona::forUser(Auth::id())->findOrFail($personaId);

        // Kick off build if not already processing
        if ($this->persona->status === 'draft') {
            $this->persona->update(['status' => 'processing']);

            if ($this->persona->audioSamples()->where('status', 'transcribed')->exists()) {
                // If ShareVoice produced an over-threshold split, hand the working
                // directory to CloneVoiceJob so background enhancement can follow.
                $workdir = cache()->pull("voicra:split-workdir:{$this->persona->id}");
                CloneVoiceJob::dispatch($this->persona, $workdir);
            }

            if ($this->persona->memoryChunks()->exists()) {
                GeneratePersonalitySummaryJob::dispatch($this->persona);
            }
        }

        $this->checkProgress();
    }

    public function checkProgress(): void
    {
        $this->persona->refresh();

        $audioSamples = $this->persona->audioSamples;
        $hasAudio = $audioSamples->isNotEmpty();
        $allAudioFailed = $hasAudio && $audioSamples->every(fn($s) => $s->status === 'failed');

        // Hard wall-clock safety net: if cloning has not produced a voice within
        // the configured window, stop waiting and mark the voice step failed so
        // the screen always releases the user, even if the queue worker never ran.
        $this->enforceBuildTimeout($hasAudio);
        $allAudioFailed = $allAudioFailed || $this->hasFailed;

        // Reliably start cloning once audio has finished transcribing. mount() may
        // have run while samples were still 'pending' (dispatching nothing) and it
        // won't retry after status leaves 'draft'. This poll-driven dispatch is safe
        // to call repeatedly: CloneVoiceJob is idempotent and guarded by
        // WithoutOverlapping, so at most one clone ever runs per persona.
        // ElevenLabs Instant Voice Cloning analyses the raw audio itself and does
        // NOT need a Whisper/Deepgram transcript first. Kick off cloning as soon
        // as any usable (non-failed) sample exists so the clone never waits on a
        // slow/stalled transcription. CloneVoiceJob is idempotent and guarded by
        // WithoutOverlapping, so repeated poll dispatches are a safe no-op.
        $hasUsableAudio = $audioSamples->contains(fn ($s) => $s->status !== 'failed');
        if ($hasUsableAudio
            && empty($this->persona->eleven_voice_id)
            && $this->persona->voice_status !== Persona::VOICE_CLONING
            && $this->persona->voice_status !== Persona::VOICE_FAILED) {
            $workdir = cache()->pull("voicra:split-workdir:{$this->persona->id}");
            CloneVoiceJob::dispatch($this->persona, $workdir);
        }

        // Surface the live clone progress (percent + ETA) the CloneVoiceJob publishes.
        $clone = app(VoiceCloneProgressTracker::class)->get($this->persona->id);
        $this->clonePercent = (int) ($clone['percent'] ?? 0);
        $this->cloneLabel = $clone['label'] ?? 'Preparing...';
        $this->cloneEtaSeconds = isset($clone['eta_seconds']) ? (int) $clone['eta_seconds'] : null;
        if ($this->persona->eleven_voice_id) {
            $this->clonePercent = 100;
        }
        $this->cloneEtaHuman = $this->humanizeEta($this->cloneEtaSeconds, $this->clonePercent);

        $memoryCount = $this->persona->memoryChunks()->count();
        $hasMemories = $memoryCount > 0;

        $voiceCloningStatus = 'processing';
        $voiceCloningDetail = 'Cloning voice...';

        if (!$hasAudio) {
            $voiceCloningStatus = 'skipped';
            $voiceCloningDetail = 'No audio uploaded';
        } elseif ($this->persona->eleven_voice_id) {
            $voiceCloningStatus = 'complete';
            $voiceCloningDetail = 'Voice ready';
        } elseif ($allAudioFailed) {
            $voiceCloningStatus = 'failed';
            $voiceCloningDetail = 'Audio quality too low (failed)';
        }

        $this->progress = [
            'voice_cloning' => [
                'label' => 'Voice Cloning (ElevenLabs)',
                'status' => $voiceCloningStatus,
                'detail' => $voiceCloningDetail,
            ],
            'memory_processing' => [
                'label' => 'Memory Processing (Whisper + Embeddings)',
                'status' => !$hasMemories ? 'skipped' : 'complete',
                'detail' => $hasMemories ? "{$memoryCount} memories indexed" : 'No memories uploaded — you can add them later',
            ],
            'personality_analysis' => [
                'label' => 'Personality Analysis (Claude)',
                'status' => !$hasMemories ? 'skipped'
                    : ($this->persona->personality_summary ? 'complete' : 'processing'),
                'detail' => $this->persona->personality_summary
                    ? 'Personality profile ready'
                    : (!$hasMemories ? 'Needs memories to analyze' : 'Analyzing personality...'),
            ],
            'confidence_score' => [
                'label' => 'Confidence Score',
                'status' => !$hasMemories ? 'skipped'
                    : ($memoryCount > 5 ? 'complete' : 'processing'),
                'detail' => !$hasMemories ? 'Add memories to improve accuracy'
                    : ($memoryCount > 5 ? 'Retrieval quality: Good' : 'Building confidence baseline...'),
            ],
        ];

        // Check if all actionable steps are done (skipped or failed counts as done)
        $allStepsDone = collect($this->progress)->every(
            fn ($step) => in_array($step['status'], ['complete', 'skipped', 'failed'])
        );

        // Pull the live percent / label / ETA written by the transcription and
        // cloning jobs. This drives the real progress bar in the view.
        $this->refreshLiveProgress($hasAudio, $voiceCloningStatus, $allStepsDone);

        if ($allStepsDone && $this->persona->status !== 'ready') {
            $this->persona->update(['status' => 'ready']);
            $this->isReady = true;
        } elseif ($this->persona->status === 'ready') {
            $this->isReady = true;
        }
    }

    /**
     * Stop the build screen from spinning forever. When no voice has been
     * produced after build_timeout_seconds since the persona started processing,
     * flip the voice to FAILED so the steps reach a terminal state and the user
     * can move on. Runs only while a clone is still pending.
     */
    private function enforceBuildTimeout(bool $hasAudio): void
    {
        if (! $hasAudio || $this->persona->eleven_voice_id || $this->persona->voice_status === Persona::VOICE_FAILED) {
            return;
        }

        $timeout = (int) config('voicra.voice_pipeline.build_timeout_seconds', 180);
        $startedAt = $this->persona->updated_at ?? $this->persona->created_at;

        if ($startedAt && $startedAt->diffInSeconds(now()) >= $timeout) {
            $this->persona->update(['voice_status' => Persona::VOICE_FAILED, 'clone_progress' => 100]);
            $this->persona->audioSamples()
                ->whereNotIn('status', ['transcribed', 'cloned', 'failed'])
                ->update([
                    'status' => 'failed',
                    'error_message' => 'Voice cloning timed out. Please try re-uploading a clearer recording.',
                ]);
        }
    }

    /**
     * Read the Redis-backed progress tracker and normalise it for the bar.
     * Always safe: falls back to sensible defaults when no data exists yet.
     */
    private function refreshLiveProgress(bool $hasAudio, string $voiceCloningStatus, bool $allStepsDone): void
    {
        $tracker = app(VoiceCloneProgressTracker::class);
        $live = $tracker->get((string) $this->persona->id);

        $percent = (int) ($live['percent'] ?? 0);
        $label = (string) ($live['label'] ?? 'Preparing…');
        $eta = $live['eta_seconds'] ?? null;

        $this->hasFailed = $voiceCloningStatus === 'failed';

        if ($this->hasFailed) {
            $this->percent = 100;
            $this->stageLabel = 'Audio quality too low — you can re-upload a clearer recording';
            $this->etaSeconds = 0;
            return;
        }

        // When everything is finished, pin the bar to 100% regardless of timing.
        if ($allStepsDone || $voiceCloningStatus === 'complete' || $this->persona->status === 'ready') {
            $this->percent = 100;
            $this->stageLabel = 'Ready';
            $this->etaSeconds = 0;
            return;
        }

        // No audio at all: progress is driven by the other (memory) steps only.
        if (! $hasAudio) {
            $percent = max($percent, 50);
            $label = 'Processing memories…';
        }

        $this->percent = max(0, min(99, $percent));
        $this->stageLabel = $label;
        $this->etaSeconds = is_numeric($eta) ? (int) $eta : null;
    }

    /**
     * Human-friendly ETA string for the view, e.g. "~45s remaining".
     */
    public function getEtaLabelProperty(): ?string
    {
        if ($this->etaSeconds === null) {
            return null;
        }

        if ($this->etaSeconds <= 0) {
            return 'Almost done…';
        }

        if ($this->etaSeconds < 60) {
            return "~{$this->etaSeconds}s remaining";
        }

        $minutes = (int) ceil($this->etaSeconds / 60);

        return "~{$minutes} min remaining";
    }

    public function startConversation(): void
    {
        $this->redirect(route('chat', ['personaId' => $this->persona->id]));
    }

    /**
     * Turn an ETA in seconds into friendly copy for the progress bar.
     */
    private function humanizeEta(?int $seconds, int $percent): ?string
    {
        if ($percent >= 100) {
            return null;
        }
        if ($seconds === null) {
            return 'Estimating...';
        }
        if ($seconds <= 5) {
            return 'Almost done...';
        }
        if ($seconds < 60) {
            return "About {$seconds}s remaining";
        }

        $minutes = (int) ceil($seconds / 60);
        return "About {$minutes} min remaining";
    }

    public function render()
    {
        $this->checkProgress();
        return view('livewire.onboarding.building-memorial')->layout('components.layouts.app');
    }
}
