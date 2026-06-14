<?php

namespace App\Livewire;

use App\Models\Persona;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redis;
use Livewire\Component;

/**
 * Persistent, non-intrusive enhancement banner for the dashboard/chat views.
 * Mounts only while a persona's voice is enhancing, polls the Redis status every
 * 3s, and when enhancement finishes it fires a toast and stops polling so there
 * is no lingering wire:poll loop.
 */
class VoiceEnhancementBanner extends Component
{
    public Persona $persona;
    public bool $active = false;
    public string $status = 'running';

    public function mount(string $personaId): void
    {
        $this->persona = Persona::forUser(Auth::id())->findOrFail($personaId);
        $this->active = $this->persona->isVoiceEnhancing();
    }

    public function poll(): void
    {
        if (! $this->active) {
            return;
        }

        $this->persona->refresh();
        $redisStatus = Redis::get("voicra:enhance:{$this->persona->id}:status");
        $this->status = $redisStatus ?: ($this->persona->voice_status === Persona::VOICE_READY ? 'done' : 'running');

        if ($this->status === 'done' || ! $this->persona->isVoiceEnhancing()) {
            $this->active = false;
            $this->dispatch('toast',
                type: 'success',
                message: "{$this->persona->name}'s voice is now perfect \u{2705}"
            );
        }
    }

    public function render()
    {
        return view('livewire.voice-enhancement-banner');
    }
}
