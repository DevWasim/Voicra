<div class="dashboard-page">
    <header class="dashboard-header">
        <div class="brand">
            <h1 class="brand-name">Voicra</h1>
            <span class="brand-tagline">AI Memorial</span>
        </div>
        <div class="header-actions" style="display: flex; gap: 1rem; align-items: center;">
            <button wire:click="logout" class="btn-secondary btn-sm" style="background: none; border: 1px solid #ccc; color: #fff;">Log Out</button>
            <a href="{{ route('onboarding.create') }}" class="btn-primary">+ New Memorial</a>
        </div>
    </header>

    <div class="dashboard-content">
        @if(count($personas) === 0)
        <div class="empty-state">
            <div class="empty-icon">🕊️</div>
            <h2>Welcome to Voicra</h2>
            <p>Create your first memorial to begin reconnecting with your loved one.</p>
            <a href="{{ route('onboarding.create') }}" class="btn-primary btn-large">Create a Memorial</a>
        </div>
        @else
        <div class="personas-grid">
            @foreach($personas as $persona)
            <div class="persona-card">
                <div class="card-avatar">
                    @if($persona['profile_photo_path'])
                    <img src="{{ Storage::disk('s3')->temporaryUrl($persona['profile_photo_path'], now()->addHour()) }}" alt="{{ $persona['name'] }}">
                    @else
                    <div class="avatar-placeholder">{{ substr($persona['name'], 0, 1) }}</div>
                    @endif
                </div>
                <div class="card-info">
                    <h3>{{ $persona['name'] }}</h3>
                    <span class="card-relationship">{{ ucfirst($persona['relationship']) }}</span>
                    <div class="card-stats">
                        <span>{{ $persona['memory_chunks_count'] ?? 0 }} memories</span>
                        <span>{{ $persona['conversations_count'] ?? 0 }} conversations</span>
                    </div>
                </div>
                <div class="card-actions">
                    @if($persona['status'] === 'ready')
                    <a href="{{ route('chat', ['personaId' => $persona['id']]) }}" class="btn-primary btn-sm">Talk to {{ explode(' ', $persona['name'])[0] }}</a>
                    @elseif($persona['status'] === 'processing')
                    <a href="{{ route('onboarding.building', ['personaId' => $persona['id']]) }}" class="btn-secondary btn-sm">Building...</a>
                    @else
                    <a href="{{ route('onboarding.voice', ['personaId' => $persona['id']]) }}" class="btn-secondary btn-sm">Continue Setup</a>
                    @endif
                    <button wire:click="deletePersona('{{ $persona['id'] }}')"
                            wire:confirm="Are you sure you want to permanently delete {{ $persona['name'] }}'s memorial? This cannot be undone."
                            class="btn-danger btn-sm">Delete</button>
                </div>
            </div>
            @endforeach
        </div>
        @endif
    </div>
</div>
