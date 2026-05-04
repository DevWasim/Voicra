<div class="onboarding-page" wire:poll.3s="checkProgress">
    <div class="onboarding-container building-screen">
        <div class="step-indicator">
            <span class="step done">✓</span><span class="step-line done"></span>
            <span class="step done">✓</span><span class="step-line done"></span>
            <span class="step done">✓</span><span class="step-line done"></span>
            <span class="step done">✓</span><span class="step-line done"></span>
            <span class="step active">5</span>
        </div>

        <div class="building-header">
            <div class="persona-avatar breathing large">
                @if($persona->profile_photo_path)
                <img src="{{ Storage::disk('s3')->temporaryUrl($persona->profile_photo_path, now()->addHour()) }}" alt="{{ $persona->name }}">
                @else
                <div class="avatar-placeholder large">{{ substr($persona->name, 0, 1) }}</div>
                @endif
            </div>
            <h1>Building {{ $persona->name }}'s Memorial</h1>
            <p class="subtitle">This usually takes 2–5 minutes. Please don't close this page.</p>
        </div>

        <div class="progress-steps">
            @foreach($progress as $key => $step)
            <div class="progress-step status-{{ $step['status'] }}">
                <div class="step-icon">
                    @if($step['status'] === 'complete')
                        <span class="icon-complete">✓</span>
                    @elseif($step['status'] === 'processing')
                        <span class="icon-processing">
                            <span class="spinner"></span>
                        </span>
                    @elseif($step['status'] === 'skipped')
                        <span class="icon-skipped">—</span>
                    @else
                        <span class="icon-pending">○</span>
                    @endif
                </div>
                <div class="step-content">
                    <h3>{{ $step['label'] }}</h3>
                    <p>{{ $step['detail'] }}</p>
                </div>
            </div>
            @endforeach
        </div>

        @if($isReady)
        <div class="building-complete" x-data x-init="$el.classList.add('animate-in')">
            <div class="complete-icon">🕊️</div>
            <h2>{{ $persona->name }}'s memorial is ready</h2>
            <p>You can now have a conversation with {{ $persona->name }}.</p>
            <button wire:click="startConversation" class="btn-primary btn-large">
                Start Your First Conversation
            </button>
        </div>
        @endif
    </div>
</div>
