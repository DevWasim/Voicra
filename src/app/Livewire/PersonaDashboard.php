<?php

namespace App\Livewire;

use App\Actions\DeleteMemorialAction;
use App\Models\Persona;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

class PersonaDashboard extends Component
{
    public array $personas = [];

    #[Computed]
    public function persona()
    {
        return Persona::where('user_id', Auth::id())->first();
    }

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

    /**
     * Recoverable soft delete via the shared action (single delete path).
     */
    public function deletePersona(string $id, DeleteMemorialAction $action): void
    {
        $persona = Persona::forUser(Auth::id())->findOrFail($id);
        $action->execute($persona);
        $this->loadPersonas();
    }

    /**
     * Refresh the grid after the confirmation modal soft-deletes a memorial.
     */
    #[On('memorial-deleted')]
    public function onMemorialDeleted(): void
    {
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
