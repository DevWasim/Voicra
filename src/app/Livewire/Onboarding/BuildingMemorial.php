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
    public string $cloneLabel = 'Preparing\u2026';
    public ?int $cloneEtaSeconds = null;
    public ?string $cloneEtaHuman = null;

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

        // Reliably start cloning once audio has finished transcribing. mount() may
        // have run while samples were still 'pending' (dispatching nothing) and it
        // won't retry after status leaves 'draft'. This poll-driven dispatch is safe
        // to call repeatedly: CloneVoiceJob is idempotent and guarded by
        // WithoutOverlapping, so at most one clone ever runs per persona.
        $hasTranscribed = $audioSamples->contains(fn ($s) => $s->status === 'transcribed');
        if ($hasTranscribed
            && empty($this->persona->eleven_voice_id)
            && $this->persona->voice_status !== Persona::VOICE_CLONING) {
            $workdir = cache()->pull("voicra:split-workdir:{$this->persona->id}");
            CloneVoiceJob::dispatch($this->persona, $workdir);
        }

        // Surface the live clone progress (percent + ETA) the CloneVoiceJob publishes.
        $clone = app(VoiceCloneProgressTracker::class)->get($this->persona->id);
        $this->clonePercent = (int) ($clone['percent'] ?? 0);
        $this->cloneLabel = $clone['label'] ?? 'Preparing\u2026';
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

        if ($allStepsDone && $this->persona->status !== 'ready') {
            $this->persona->update(['status' => 'ready']);
            $this->isReady = true;
        } elseif ($this->persona->status === 'ready') {
            $this->isReady = true;
        }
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
            return 'Estimating\u2026';
        }
        if ($seconds <= 5) {
            return 'Almost done\u2026';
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
