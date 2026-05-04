<?php

namespace App\Livewire;

use App\Models\Persona;
use Illuminate\Support\Facades\Auth;
use Livewire\Component;

class PersonaDashboard extends Component
{
    public $personas = [];

    public function mount(): void
    {
        $this->loadPersonas();
    }

    public function loadPersonas(): void
    {
        $this->personas = Persona::forUser(Auth::id())
            ->withCount('memoryChunks', 'audioSamples', 'conversations')
            ->orderBy('created_at', 'desc')
            ->get()
            ->toArray();
    }

    public function deletePersona(string $id): void
    {
        $persona = Persona::forUser(Auth::id())->findOrFail($id);
        \App\Jobs\DeletePersonaJob::dispatch($persona->id, $persona->eleven_voice_id, Auth::id());
        $persona->delete();
        $this->loadPersonas();
    }

    public function logout()
    {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect('/');
    }

    public function render()
    {
        return view('livewire.persona-dashboard')->layout('components.layouts.app');
    }
}
