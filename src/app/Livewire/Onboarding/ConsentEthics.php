<?php

namespace App\Livewire\Onboarding;

use App\Models\ConsentVerification;
use App\Models\Persona;
use App\Models\AuditLog;
use Livewire\Component;
use Illuminate\Support\Facades\Auth;

/**
 * Step 4: Consent & Ethics — non-skippable, four checkboxes + first name verification.
 */
class ConsentEthics extends Component
{
    public Persona $persona;
    public string $deceasedFirstName = '';
    public bool $nextOfKin = false;
    public bool $aiUnderstanding = false;
    public bool $accuracyDisclaimer = false;
    public bool $ethicsPolicy = false;
    public ?string $error = null;

    public function mount(string $personaId): void
    {
        $this->persona = Persona::forUser(Auth::id())->findOrFail($personaId);
    }

    public function submit(): void
    {
        // Validate all boxes checked
        if (!$this->nextOfKin || !$this->aiUnderstanding || !$this->accuracyDisclaimer || !$this->ethicsPolicy) {
            $this->error = 'All consent boxes must be checked to continue.';
            return;
        }

        // Verify first name matches
        $expectedFirst = strtolower(trim(explode(' ', $this->persona->name)[0]));
        if (strtolower(trim($this->deceasedFirstName)) !== $expectedFirst) {
            $this->error = "Please enter {$this->persona->name}'s first name correctly.";
            return;
        }

        ConsentVerification::create([
            'user_id' => Auth::id(),
            'persona_id' => $this->persona->id,
            'deceased_first_name' => $this->deceasedFirstName,
            'next_of_kin_confirmed' => true,
            'ai_understanding_confirmed' => true,
            'accuracy_disclaimer_confirmed' => true,
            'ethics_policy_confirmed' => true,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'verified_at' => now(),
        ]);

        $this->persona->update([
            'consent_verified' => true,
            'consent_verified_at' => now(),
        ]);

        AuditLog::record('consent_verified', Auth::id(), $this->persona->id);

        $this->redirect(route('onboarding.building', ['personaId' => $this->persona->id]));
    }

    public function render()
    {
        return view('livewire.onboarding.consent-ethics')->layout('components.layouts.app');
    }
}
