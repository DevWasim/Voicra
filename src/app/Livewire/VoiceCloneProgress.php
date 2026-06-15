<?php

namespace App\Livewire;

use App\Models\Persona;
use App\Services\VoiceCloneProgressTracker;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

/**
 * Live clone-progress bar shown right after the memorial form is submitted.
 *
 * Updates are driven entirely client-side by a JavaScript setInterval (1500ms) that
 * polls the owner-scoped `voice.progress` JSON endpoint — NOT wire:poll — so the bar
 * animates smoothly without full Livewire round-trips. This component only provides
 * the initial server-rendered state, the endpoint/redirect URLs, and owner scoping.
 */
class VoiceCloneProgress extends Component
{
    public Persona $persona;
    public int $percent = 0;
    public string $label = 'Preparing…';
    public ?int $etaSeconds = null;

    public function mount(string $personaId): void
    {
        $this->persona = Persona::forUser(Auth::id())->findOrFail($personaId);

        // Seed initial state from the tracker so the first paint is never blank.
        $progress = app(VoiceCloneProgressTracker::class)->get($this->persona->id);
        $this->percent = (int) ($progress['percent'] ?? 0);
        $this->label = $progress['label'] ?? 'Preparing…';
        $this->etaSeconds = $progress['eta_seconds'] ?? null;
    }

    /**
     * The JSON endpoint the browser polls for live progress.
     */
    public function getProgressUrlProperty(): string
    {
        return route('voice.progress', ['personaId' => $this->persona->id]);
    }

    /**
     * Where to send the user once the memorial is ready.
     */
    public function getRedirectUrlProperty(): string
    {
        return route('chat', ['personaId' => $this->persona->id]);
    }

    public function render()
    {
        return view('livewire.voice-clone-progress');
    }
}
