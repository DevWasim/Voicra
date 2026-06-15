<?php

namespace App\Livewire\Onboarding;

use App\Models\Persona;
use App\Services\SubscriptionQuotaService;
use Livewire\Component;
use Livewire\WithFileUploads;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

/**
 * Step 1: Create a Memorial — name, relationship, dates, profile photo.
 */
class CreateMemorial extends Component
{
    use WithFileUploads;

    public string $name = '';
    public string $relationship = '';
    public string $customRelationship = '';
    public array $extendedRelationships = ['uncle' => 'Uncle', 'aunt' => 'Aunt', 'cousin' => 'Cousin', 'stepparent' => 'Step-parent', 'stepsibling' => 'Step-sibling', 'mentor' => 'Mentor', 'teacher' => 'Teacher', 'colleague' => 'Colleague', 'neighbor' => 'Neighbor', 'godparent' => 'Godparent', 'inlaw' => 'In-law', 'other' => 'Other'];
    public ?string $dateOfBirth = null;
    public ?string $dateOfDeath = null;
    public bool $isAlive = false;
    public ?string $deceasedPhone = '';
    public ?string $deceasedDisplayName = '';
    public $profilePhoto = null;
    public string $responseStyle = 'natural';

    /**
     * Defense-in-depth: stop users who are already at their plan's memorial
     * limit (free = 1) from even reaching the create form. submit() also
     * enforces this, but redirecting here gives a clearer experience and
     * prevents a wasted form fill / photo upload.
     */
    public function mount(): void
    {
        $quota = app(SubscriptionQuotaService::class)->canCreatePersona(Auth::user());

        if (! $quota['allowed']) {
            Session::flash('persona_limit', sprintf(
                "Your plan allows %d memorial%s. Upgrade to create more.",
                $quota['limit'] ?? 1,
                ($quota['limit'] ?? 1) === 1 ? '' : 's'
            ));

            $this->redirect(route('dashboard'));
        }
    }

    public function getMaxBirthDateProperty(): string
    {
        return now()->subYear()->format('Y-m-d');
    }

    public function getMaxDeathDateProperty(): string
    {
        return now()->format('Y-m-d');
    }

    public function updatedIsAlive(bool $val): void
    {
        if ($val) {
            $this->dateOfDeath = null;
        }
    }

    protected function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'relationship' => 'required|string|in:child,parent,partner,sibling,friend,grandparent,uncle,aunt,cousin,stepparent,stepsibling,mentor,teacher,colleague,neighbor,godparent,inlaw,other',
            'dateOfBirth' => ['nullable', 'date', 'before:today'],
            'dateOfDeath' => array_filter(['nullable', 'date', 'before_or_equal:today', $this->dateOfBirth ? 'after:' . $this->dateOfBirth : null]),
            'isAlive' => 'boolean',
            'deceasedPhone' => 'nullable|string|max:50',
            'deceasedDisplayName' => 'nullable|string|max:255',
            'profilePhoto' => 'nullable|image|max:10240',
            'responseStyle' => 'required|in:short,natural,detailed',
        ];
    }

    protected function messages(): array
    {
        return [
            'relationship.in' => 'Please select your connection to this person.',
        ];
    }

    public function submit(): void
    {
        $this->validate();

        // Enforce the plan's persona/memorial limit before creating a new one.
        $quota = app(SubscriptionQuotaService::class)->canCreatePersona(Auth::user());
        if (!$quota['allowed']) {
            $this->dispatch('openBillingModal', slug: 'remembrance', period: 'monthly');
            $this->addError('name', "You've reached your plan's limit of {$quota['limit']} memorial(s). Upgrade to create more.");
            return;
        }

        // Enforce plan restrictions
        $style = $this->responseStyle;
        if (!Auth::user()->isPremium()) {
            $style = 'natural'; // Free users locked to natural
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
            'is_alive' => $this->isAlive,
            'date_of_death' => $this->isAlive ? null : $this->dateOfDeath,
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
