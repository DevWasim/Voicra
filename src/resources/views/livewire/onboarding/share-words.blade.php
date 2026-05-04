<div class="onboarding-page">
    <div class="onboarding-container">
        <div class="step-indicator">
            <span class="step done">✓</span><span class="step-line done"></span>
            <span class="step done">✓</span><span class="step-line done"></span>
            <span class="step active">3</span><span class="step-line"></span>
            <span class="step">4</span><span class="step-line"></span>
            <span class="step">5</span>
        </div>

        <h1>Share Their Words</h1>
        <p class="subtitle">Upload messages and memories from {{ $persona->name }}.</p>

        @if($importStatus)
        <div class="alert alert-success">✓ {{ $importStatus }}</div>
        @endif
        @if($importError)
        <div class="alert alert-error">✗ {{ $importError }}</div>
        @endif

        {{-- WhatsApp Export --}}
        <div class="upload-section">
            <h3>💬 WhatsApp Export</h3>
            <p class="section-hint">Export from WhatsApp: Chat → More → Export Chat → Without Media</p>
            <div class="file-upload-row">
                <input type="file" wire:model="whatsappFile" accept=".txt,.zip,.json" id="wa-file" class="hidden-input">
                <label for="wa-file" class="file-label">
                    {{ $whatsappFile ? $whatsappFile->getClientOriginalName() : 'Choose .txt or .json file' }}
                </label>
                @if($whatsappFile)
                <button wire:click="uploadWhatsApp" class="btn-sm btn-primary" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="uploadWhatsApp">Import</span>
                    <span wire:loading wire:target="uploadWhatsApp">Processing...</span>
                </button>
                @endif
            </div>
        </div>

        {{-- Messenger JSON --}}
        <div class="upload-section">
            <h3>💬 Messenger Export</h3>
            <p class="section-hint">Download from Facebook: Settings → Your Information → Download Your Data → Messages (JSON)</p>
            <div class="file-upload-row">
                <input type="file" wire:model="messengerFile" accept=".json" id="msg-file" class="hidden-input">
                <label for="msg-file" class="file-label">
                    {{ $messengerFile ? $messengerFile->getClientOriginalName() : 'Choose .json file' }}
                </label>
                @if($messengerFile)
                <button wire:click="uploadMessenger" class="btn-sm btn-primary" wire:loading.attr="disabled">Import</button>
                @endif
            </div>
        </div>

        {{-- Manual Memories --}}
        <div class="upload-section">
            <h3>✍️ Manual Memories</h3>
            <p class="section-hint">Type memories, stories, quotes, or how {{ $persona->name }} used to speak.</p>
            <textarea wire:model="manualMemories" rows="6" placeholder="Share anything you remember... their favorite phrases, how they greeted you, stories they told, advice they gave..."></textarea>
            @if(strlen($manualMemories) >= 10)
            <button wire:click="saveManualMemories" class="btn-sm btn-primary" wire:loading.attr="disabled">Save Memories</button>
            @endif
        </div>

        @if($chunksCreated > 0)
        <div class="chunks-counter">
            <span class="counter-number">{{ $chunksCreated }}</span>
            <span class="counter-label">memory chunks created</span>
        </div>
        @endif

        <div class="onboarding-actions">
            <button wire:click="next" class="btn-primary btn-full">Continue to Consent</button>
        </div>
    </div>
</div>
