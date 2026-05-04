<div class="onboarding-page" wire:poll.3s="loadSamples">
    <div class="onboarding-container">
        <div class="step-indicator">
            <span class="step done">✓</span>
            <span class="step-line done"></span>
            <span class="step active">2</span>
            <span class="step-line"></span>
            <span class="step">3</span>
            <span class="step-line"></span>
            <span class="step">4</span>
            <span class="step-line"></span>
            <span class="step">5</span>
        </div>

        <h1>Share Their Voice</h1>
        <p class="subtitle">Upload audio recordings of {{ $persona->name }}. Minimum 1 minute, recommended 3–10 minutes for the best quality.</p>

        {{-- Upload Area --}}
        <div class="upload-zone" x-data="{ dragging: false }"
             @dragover.prevent="dragging = true"
             @dragleave="dragging = false"
             @drop.prevent="dragging = false; $refs.audioInput.files = $event.dataTransfer.files; $wire.uploadAudio()"
             :class="{ 'dragging': dragging }">
            <input type="file" x-ref="audioInput" wire:model="audioFiles" multiple accept=".mp3,.m4a,.wav,.ogg,.opus" class="hidden-input" id="audio-upload">
            <label for="audio-upload" class="upload-label">
                <div class="upload-icon">🎙️</div>
                <p>Drag & drop audio files or <span class="upload-browse">browse</span></p>
                <p class="upload-hint">MP3, M4A, WAV, OGG, OPUS — up to 500MB</p>
            </label>
        </div>

        @if(count($audioFiles) > 0)
        <button wire:click="uploadAudio" class="btn-primary btn-full" wire:loading.attr="disabled">
            <span wire:loading.remove>Upload {{ count($audioFiles) }} file(s)</span>
            <span wire:loading>Uploading...</span>
        </button>
        @endif

        {{-- Audio Samples List --}}
        @if(count($samples) > 0)
        <div class="samples-list">
            <h3>Uploaded Audio</h3>
            @foreach($samples as $sample)
            <div class="sample-item status-{{ $sample['status'] }}">
                <div class="sample-info">
                    <span class="sample-name">{{ $sample['original_filename'] }}</span>
                    @if($sample['duration_seconds'])
                    <span class="sample-duration">{{ gmdate('i:s', $sample['duration_seconds']) }}</span>
                    @endif
                </div>
                <div class="sample-status">
                    @if($sample['status'] === 'pending')
                        <span class="badge badge-pending">⏳ Transcribing...</span>
                    @elseif($sample['status'] === 'transcribed')
                        <span class="badge badge-success">✓ Clean</span>
                        @if($sample['whisper_confidence'])
                        <span class="quality-meter" style="--quality: {{ $sample['whisper_confidence'] * 100 }}%">
                            {{ round($sample['whisper_confidence'] * 100) }}% confidence
                        </span>
                        @endif
                    @elseif($sample['status'] === 'failed')
                        <span class="badge badge-error">✗ {{ $sample['quality_score'] ?? 'Failed' }}</span>
                        @if($sample['error_message'])
                        <p class="sample-error">{{ $sample['error_message'] }}</p>
                        @endif
                    @endif
                </div>
                @if($sample['transcription_text'])
                <div class="sample-transcript">
                    <p class="transcript-preview">{{ Str::limit($sample['transcription_text'], 200) }}</p>
                </div>
                @endif
            </div>
            @endforeach
        </div>
        @endif

        <div class="onboarding-actions">
            <button wire:click="skip" class="btn-secondary" wire:loading.attr="disabled" wire:target="skip">
                <span wire:loading.remove wire:target="skip">Skip for now</span>
                <span wire:loading wire:target="skip">Skipping...</span>
            </button>
            <button wire:click="next" class="btn-primary">Continue</button>
        </div>
    </div>
</div>
