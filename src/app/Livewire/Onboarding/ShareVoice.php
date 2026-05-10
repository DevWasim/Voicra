<?php

namespace App\Livewire\Onboarding;

use App\Jobs\TranscribeAudioJob;
use App\Models\AudioSample;
use App\Models\Persona;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;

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
        $this->validate([
            'audioFiles.*' => 'required|file|max:512000|mimes:mp3,m4a,wav,ogg,opus,webm',
        ]);

        foreach ($this->audioFiles as $file) {
            $path = $file->store("personas/{$this->persona->id}/audio", 's3');

            $sample = AudioSample::create([
                'persona_id' => $this->persona->id,
                'original_filename' => $file->getClientOriginalName(),
                'storage_path' => $path,
                'status' => 'pending',
            ]);

            TranscribeAudioJob::dispatch($sample);
        }

        $this->audioFiles = [];
        $this->isProcessing = true;
        $this->loadSamples();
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
