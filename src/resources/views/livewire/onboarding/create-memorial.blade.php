<div class="onboarding-page">
    <div class="onboarding-container">
        <div class="step-indicator">
            <span class="step active">1</span>
            <span class="step-line"></span>
            <span class="step">2</span>
            <span class="step-line"></span>
            <span class="step">3</span>
            <span class="step-line"></span>
            <span class="step">4</span>
            <span class="step-line"></span>
            <span class="step">5</span>
        </div>

        <h1>Create a Memorial</h1>
        <p class="subtitle">Tell us about the person you'd like to remember.</p>

        <form wire:submit="submit" class="onboarding-form">
            <div class="form-group">
                <label for="name">Their full name</label>
                <input type="text" id="name" wire:model="name" placeholder="e.g. Sarah Johnson" required>
                @error('name') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="form-group">
                <label for="relationship">Your relationship</label>
                <select id="relationship" wire:model="relationship" required>
                    <option value="">Select...</option>
                    <option value="child">My child</option>
                    <option value="parent">My parent</option>
                    <option value="spouse">My spouse / partner</option>
                    <option value="sibling">My sibling</option>
                    <option value="grandparent">My grandparent</option>
                    <option value="friend">My friend</option>
                </select>
                @error('relationship') <span class="error">{{ $message }}</span> @enderror
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="dob">Date of birth</label>
                    <input type="date" id="dob" wire:model="dateOfBirth" max="{{ date('Y-m-d') }}">
                </div>
                <div class="form-group">
                    <label for="dod">Date of passing</label>
                    <input type="date" id="dod" wire:model="dateOfDeath" max="{{ date('Y-m-d') }}">
                </div>
            </div>

            <div class="form-group">
                <label for="displayName">Their display name in chats (optional)</label>
                <input type="text" id="displayName" wire:model="deceasedDisplayName" placeholder="Name as it appears in WhatsApp/Messenger">
                <span class="form-hint">This helps us find their messages in chat exports</span>
            </div>

            <div class="form-group">
                <label for="phone">Their phone number (optional)</label>
                <input type="text" id="phone" wire:model="deceasedPhone" placeholder="+1 555-123-4567">
            </div>

            <div class="form-group">
                <label for="photo">Profile photo</label>
                <div class="photo-upload" x-data="{ preview: null }">
                    <input type="file" id="photo" wire:model="profilePhoto" accept="image/*" @change="preview = URL.createObjectURL($event.target.files[0])" class="hidden-input">
                    <label for="photo" class="photo-dropzone">
                        <template x-if="preview">
                            <img :src="preview" class="photo-preview" alt="Preview">
                        </template>
                        <template x-if="!preview">
                            <div class="photo-placeholder-upload">
                                <span>📷</span>
                                <span>Click to upload</span>
                            </div>
                        </template>
                    </label>
                </div>
            </div>

            <button type="submit" class="btn-primary btn-full" wire:loading.attr="disabled">
                <span wire:loading.remove>Continue</span>
                <span wire:loading>Creating...</span>
            </button>
        </form>
    </div>
</div>
