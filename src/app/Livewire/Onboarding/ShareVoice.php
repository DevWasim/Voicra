<?php

namespace App\Livewire\Onboarding;

use App\Jobs\CloneVoiceJob;
use App\Jobs\TranscribeAudioJob;
use App\Models\AudioSample;
use App\Models\Persona;
use App\Services\AudioSplitterService;
use App\Services\SubscriptionQuotaService;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Step 2: Share Their Voice — drag-drop audio upload with Whisper preview.
 */
class ShareVoice extends Component
{
    use WithFileUploads;

    public Persona $persona;
    public $audioFiles = [];
    public array $samples = [];
    public bool $isProcessing = false;
    public ?string $voiceUpgradeMessage = null;

    public function mount(string $personaId): void
    {
        $this->persona = Persona::forUser(Auth::id())->findOrFail($personaId);
        $this->loadSamples();
    }

    public function loadSamples(): void
    {
        $this->samples = $this->persona->audioSamples()
            ->orderBy('created_at', 'desc')
            ->get()
            ->toArray();
    }

    /**
     * Automatically process files as soon as Livewire finishes receiving them.
     * This fires after wire:model="audioFiles" completes the upload.
     */
    public function updatedAudioFiles(): void
    {
        if (empty($this->audioFiles)) {
            return;
        }

        $this->uploadAudio();
    }

    public function uploadAudio(): void
    {
        // Voice cloning is a paid feature. Block uploads when the plan disallows it
        // or the sample limit is reached, and prompt the upgrade modal.
        $quota = app(SubscriptionQuotaService::class)->canUploadAudioSample(Auth::user());
        if (!$quota['allowed']) {
            $this->audioFiles = [];
            $this->voiceUpgradeMessage = $quota['reason'] === 'voice_cloning_not_available'
                ? 'Voice cloning is available on the Remembrance and Eternal plans. Upgrade to hear them again.'
                : "You've reached your plan's voice sample limit. Upgrade for more.";
            $this->dispatch('openBillingModal', slug: 'remembrance', period: 'monthly');
            return;
        }

        $this->validate([
            'audioFiles.*' => 'required|file|max:512000',
        ]);

        foreach ($this->audioFiles as $file) {
            // Best-effort phased split BEFORE the temp upload is discarded. If the
            // sample is over the threshold we keep a local Part1/Part2 working dir
            // and remember it so the build step can run background enhancement.
            $this->maybeSplit($file->getRealPath());

            $path = $file->store("personas/{$this->persona->id}/audio", 's3');

            $sample = AudioSample::create([
                'persona_id' => $this->persona->id,
                'original_filename' => $file->getClientOriginalName(),
                'storage_path' => $path,
                'status' => 'pending',
            ]);

            // Transcription (Whisper) runs for quality scoring + memories, but it
            // is NOT on the clone critical path. Whisper on CPU can take minutes;
            // ElevenLabs Instant Voice Cloning only needs the audio bytes.
            TranscribeAudioJob::dispatch($sample);
        }

        $this->audioFiles = [];
        $this->isProcessing = true;
        $this->loadSamples();

        // Start cloning right away in parallel with transcription. This is the
        // single biggest latency win: the clone no longer waits for Whisper.
        // CloneVoiceJob is idempotent and guarded by WithoutOverlapping, so the
        // building-screen poll re-dispatch remains a safe no-op.
        $workdir = cache()->pull("voicra:split-workdir:{$this->persona->id}");
        CloneVoiceJob::dispatch($this->persona, $workdir);
    }

    /**
     * Run a best-effort ffmpeg split. Never throws into the upload flow: on any
     * failure (or when ffmpeg is unavailable) we simply skip enhancement.
     */
    private function maybeSplit(?string $localPath): void
    {
        if (! $localPath || ! is_file($localPath)) {
            return;
        }

        try {
            $result = app(AudioSplitterService::class)->splitForPersona($this->persona->id, $localPath);

            if (($result['split'] ?? false) && ! empty($result['workdir'])) {
                // Picked up by BuildingMemorial when CloneVoiceJob is dispatched.
                cache()->put("voicra:split-workdir:{$this->persona->id}", $result['workdir'], now()->addDay());
            }
        } catch (\Throwable $e) {
            Log::channel('voice_pipeline')->warning('ShareVoice: split skipped', [
                'persona_id' => $this->persona->id,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function next(): void
    {
        $this->redirect(route('onboarding.words', ['personaId' => $this->persona->id]));
    }

    public function skip(): void
    {
        $this->redirect(route('onboarding.words', ['personaId' => $this->persona->id]));
    }

    public function render()
    {
        $this->loadSamples();
        return view('livewire.onboarding.share-voice')->layout('components.layouts.app');
    }
}
