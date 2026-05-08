<div class="fade-enter">

    <!-- Welcome Header -->
    <div class="user-dash-header">
        <div>
            <h1 class="user-dash-title">My Memorials</h1>
            <p class="user-dash-subtitle">Manage your digital sanctuaries and preserved memories.</p>
        </div>
        <a href="{{ route('onboarding.create') }}" class="btn-pill btn-gold btn-sm">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            New Memorial
        </a>
    </div>

    <!-- Memorial Cards or Empty State -->
    @if(count($personas) === 0)
    <div class="empty-state" style="min-height: 50vh;">
        <div class="empty-state-icon">🕯️</div>
        <h3>Create your first memorial</h3>
        <p>Start preserving memories and reconnecting through AI-powered voice conversations.</p>
        <a href="{{ route('onboarding.create') }}" class="btn-pill btn-gold" style="margin-top: 16px;">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Create Memorial
        </a>
    </div>
    @else
    <div class="memorial-grid stagger-enter">
        @foreach($personas as $persona)
        <div class="memorial-card" wire:key="persona-{{ $persona['id'] }}">
            <!-- Card Header: Avatar + Name -->
            <div class="memorial-card-header">
                <div class="memorial-card-avatar">
                    @if($persona['profile_photo_path'])
                    <img src="@voicraUrl($persona['profile_photo_path'])" alt="{{ $persona['name'] }}">
                    @else
                    <span>{{ substr($persona['name'], 0, 1) }}</span>
                    @endif
                </div>
                <div class="memorial-card-info">
                    <h3 class="memorial-card-name">{{ $persona['name'] }}</h3>
                    <p class="memorial-card-relationship">{{ ucfirst($persona['relationship']) }}</p>
                </div>
                <!-- Status Badge -->
                @if($persona['status'] === 'ready')
                <span class="status-badge status-badge-ready">
                    <span class="status-dot"></span> Active
                </span>
                @elseif($persona['status'] === 'processing')
                <span class="status-badge status-badge-processing">
                    <span class="status-dot"></span> Processing
                </span>
                @else
                <span class="status-badge status-badge-draft">
                    <span class="status-dot"></span> Draft
                </span>
                @endif
            </div>

            <!-- Card Stats -->
            <div class="memorial-card-stats">
                <div class="memorial-card-stat">
                    <span class="memorial-card-stat-value">{{ $persona['memory_chunks_count'] ?? 0 }}</span>
                    <span class="memorial-card-stat-label">Memories</span>
                </div>
                <div class="memorial-card-stat">
                    <span class="memorial-card-stat-value">{{ $persona['conversations_count'] ?? 0 }}</span>
                    <span class="memorial-card-stat-label">Conversations</span>
                </div>
                <div class="memorial-card-stat">
                    <span class="memorial-card-stat-value">{{ \Carbon\Carbon::parse($persona['created_at'])->format('M d') }}</span>
                    <span class="memorial-card-stat-label">Created</span>
                </div>
            </div>

            <!-- Card Actions -->
            <div class="memorial-card-actions">
                @if($persona['status'] === 'ready')
                <a href="{{ route('chat', ['personaId' => $persona['id']]) }}" class="btn-pill btn-gold btn-sm memorial-card-action-primary">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/></svg>
                    Start Conversation
                </a>
                @elseif($persona['status'] === 'processing')
                <a href="{{ route('onboarding.building', ['personaId' => $persona['id']]) }}" class="btn-pill btn-ghost btn-sm memorial-card-action-primary">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                    View Progress
                </a>
                @else
                <a href="{{ route('onboarding.voice', ['personaId' => $persona['id']]) }}" class="btn-pill btn-ghost btn-sm memorial-card-action-primary">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                    Continue Setup
                </a>
                @endif
                <button wire:click="deletePersona('{{ $persona['id'] }}')"
                        wire:confirm="This will permanently remove {{ $persona['name'] }}. Are you sure?"
                        class="memorial-card-delete" title="Delete memorial">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                </button>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
