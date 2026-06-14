<?php

namespace App\Livewire;

use App\Models\Persona;
use App\Services\VoiceCloneProgressTracker;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Live clone-progress bar shown right after the memorial form is submitted.
 * Polls the Redis-backed tracker every 1.5s, renders percent/label/ETA, and once
 * the voice is usable it dispatches a browser `voiceReady` event and stops polling.
 */
class VoiceCloneProgress extends Component
{
    public Persona $persona;
    public int $percent = 0;
    public string $label = 'Preparing…';
    public ?int $etaSeconds = null;
    public bool $active = true;

    public function mount(string $personaId): void
    {
        $this->persona = Persona::forUser(Auth::id())->findOrFail($personaId);
        $this->poll();
    }

    public function poll(): void
    {
        if (! $this->active) {
            return;
        }

        $tracker = app(VoiceCloneProgressTracker::class);
        $progress = $tracker->get($this->persona->id);
        $this->persona->refresh();

        $this->percent = (int) ($progress['percent'] ?? 0);
        $this->label = $progress['label'] ?? 'Preparing…';
        $this->etaSeconds = $progress['eta_seconds'] ?? null;

        $usable = in_array($this->persona->voice_status, [
            Persona::VOICE_READY_BASIC,
            Persona::VOICE_ENHANCING,
            Persona::VOICE_READY,
        ], true);

        if ($this->percent >= 100 || $usable) {
            $this->percent = 100;
            $this->active = false;
            $this->dispatch('voiceReady', personaId: $this->persona->id);
        }
    }

    public function etaLabel(): string
    {
        if ($this->percent >= 100) {
            return 'Ready';
        }
        if ($this->etaSeconds === null) {
            return 'Estimating…';
        }

        return '~' . max(1, $this->etaSeconds) . ' seconds remaining';
    }

    public function render()
    {
        return view('livewire.voice-clone-progress');
    }
}
