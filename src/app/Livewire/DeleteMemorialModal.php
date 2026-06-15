<?php

namespace App\Livewire;

use App\Actions\DeleteMemorialAction;
use App\Models\Persona;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * Confirmation gate for deleting a memorial (Persona).
 *
 * Opened via the `confirm-delete-memorial` browser/Livewire event dispatched from a
 * memorial card's trash icon. On confirm it delegates to {@see DeleteMemorialAction}
 * (a recoverable soft delete). Errors are surfaced inline without closing the modal;
 * success dispatches `memorial-deleted` so the dashboard can refresh + toast.
 */
class DeleteMemorialModal extends Component
{
    public bool $open = false;
    public bool $deleting = false;
    public ?string $personaId = null;
    public string $personaName = '';
    public ?string $error = null;

    #[On('confirm-delete-memorial')]
    public function openModal(string $personaId, string $personaName = ''): void
    {
        $this->reset(['deleting', 'error']);
        $this->personaId = $personaId;
        $this->personaName = $personaName;
        $this->open = true;
    }

    public function cancel(): void
    {
        $this->open = false;
        $this->reset(['deleting', 'error', 'personaId', 'personaName']);
    }

    public function delete(DeleteMemorialAction $action): void
    {
        $this->deleting = true;
        $this->error = null;

        try {
            $persona = Persona::forUser(Auth::id())->findOrFail($this->personaId);
            $name = $persona->name;

            $action->execute($persona);

            $this->open = false;
            $this->deleting = false;

            // Tell the dashboard to refresh its list and show a toast.
            $this->dispatch('memorial-deleted', name: $name);

            $this->reset(['personaId', 'personaName']);
        } catch (\Throwable $e) {
            // Keep the modal open and show the failure inline.
            $this->deleting = false;
            $this->error = 'Something went wrong while deleting this memorial. Please try again.';

            Log::error('DeleteMemorialModal: deletion failed', [
                'persona_id' => $this->personaId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    public function render()
    {
        return view('livewire.delete-memorial-modal');
    }
}
