<div class="onboarding-page">
    <div class="onboarding-container">
        <div class="step-indicator">
            <span class="step done">✓</span><span class="step-line done"></span>
            <span class="step done">✓</span><span class="step-line done"></span>
            <span class="step done">✓</span><span class="step-line done"></span>
            <span class="step active">4</span><span class="step-line"></span>
            <span class="step">5</span>
        </div>

        <h1>Consent & Ethics</h1>
        <p class="subtitle">Before we create {{ $persona->name }}'s memorial, we need to ensure this is done with care and respect.</p>

        @if($error)
        <div class="alert alert-error">{{ $error }}</div>
        @endif

        <form wire:submit="submit" class="consent-form">
            <div class="consent-box">
                <label class="consent-label">
                    <input type="checkbox" wire:model.live="nextOfKin">
                    <span class="checkmark"></span>
                    <span>I confirm I am the legal next-of-kin or have authorization to create this memorial</span>
                </label>
            </div>

            <div class="consent-box">
                <label class="consent-label">
                    <input type="checkbox" wire:model.live="aiUnderstanding">
                    <span class="checkmark"></span>
                    <span>I understand Voicra is an AI memorial, not the actual person</span>
                </label>
            </div>

            <div class="consent-box">
                <label class="consent-label">
                    <input type="checkbox" wire:model.live="accuracyDisclaimer">
                    <span class="checkmark"></span>
                    <span>I understand responses are AI-generated based on uploaded data and may not be accurate</span>
                </label>
            </div>

            <div class="consent-box">
                <label class="consent-label">
                    <input type="checkbox" wire:model.live="ethicsPolicy">
                    <span class="checkmark"></span>
                    <span>I have read Voicra's <a href="{{ route('ethics') }}" target="_blank">Ethics Policy</a> and agree to responsible use</span>
                </label>
            </div>

            <div class="form-group consent-name-proof">
                <label for="firstName">To confirm, please type {{ $persona->name }}'s first name:</label>
                <input type="text" id="firstName" wire:model="deceasedFirstName" placeholder="First name" required autocomplete="off">
            </div>

            <button type="submit" class="btn-primary btn-full" wire:loading.attr="disabled"
                    @if(!$nextOfKin || !$aiUnderstanding || !$accuracyDisclaimer || !$ethicsPolicy) disabled @endif>
                <span wire:loading.remove>I Consent — Build the Memorial</span>
                <span wire:loading>Verifying...</span>
            </button>
        </form>
    </div>
</div>
