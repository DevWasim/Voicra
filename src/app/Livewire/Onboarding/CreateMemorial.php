<?php

namespace App\Livewire\Onboarding;

use App\Models\Persona;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;

/**
 * Step 1: Create a Memorial — name, relationship, dates, profile photo.
 */
class CreateMemorial extends Component
{
    use WithFileUploads;

    public string $name = '';
    public string $relationship = '';
    public ?string $dateOfBirth = null;
    public ?string $dateOfDeath = null;
    public ?string $deceasedPhone = '';
    public ?string $deceasedDisplayName = '';
    public $profilePhoto = null;
    public string $responseStyle = 'natural';

    protected array $rules = [
        'name' => 'required|string|max:255',
        'relationship' => 'required|in:child,parent,sibling,spouse,friend,grandparent',
        'dateOfBirth' => 'nullable|date',
        'dateOfDeath' => 'nullable|date',
        'deceasedPhone' => 'nullable|string|max:50',
        'deceasedDisplayName' => 'nullable|string|max:255',
        'profilePhoto' => 'nullable|image|max:10240',
        'responseStyle' => 'required|in:short,natural,detailed',
    ];

    public function submit(): void
    {
        $this->validate();

        // Enforce plan restrictions
        $style = $this->responseStyle;
        if (Auth::user()->isMemoryPlan()) {
            $style = 'natural';
        }

        $photoPath = null;
        if ($this->profilePhoto) {
            $photoPath = $this->profilePhoto->store('personas/photos', 's3');
        }

        $persona = Persona::create([
            'user_id' => Auth::id(),
            'name' => $this->name,
            'relationship' => $this->relationship,
            'date_of_birth' => $this->dateOfBirth,
            'date_of_death' => $this->dateOfDeath,
            'deceased_phone' => $this->deceasedPhone,
            'deceased_display_name' => $this->deceasedDisplayName ?: $this->name,
            'profile_photo_path' => $photoPath,
            'response_style' => $style,
            'status' => 'draft',
        ]);

        $this->redirect(route('onboarding.voice', ['personaId' => $persona->id]));
    }

    public function render()
    {
        return view('livewire.onboarding.create-memorial')->layout('components.layouts.app');
    }
}
