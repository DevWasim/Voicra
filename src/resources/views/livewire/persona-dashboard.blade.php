<div class="fade-enter">

    {{-- Page Header --}}
    <div class="user-dash-header">
        <div class="user-dash-header-left">
            <div class="user-dash-title-row">
                <h1 class="user-dash-title">My Memorials</h1>
                <span class="user-dash-sparkle">✦</span>
            </div>
            <p class="user-dash-subtitle">Your memories, preserved with love.</p>
        </div>
        <div class="user-dash-header-right">
            <div class="user-dash-search">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/>
                </svg>
                <input type="text" placeholder="Search memorials..." />
            </div>
            <a href="{{ route('onboarding.create') }}" class="btn-new-memorial">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                </svg>
                New Memorial
            </a>
        </div>
    </div>

    {{-- Memorial Cards or Empty State --}}
    @if(count($personas) === 0)
    <div class="memorial-empty-state">
        <div class="memorial-empty-state-icon">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/>
            </svg>
        </div>
        <h3>Create your first memorial</h3>
        <p>Start preserving memories and reconnecting through AI-powered voice conversations.</p>
        <a href="{{ route('onboarding.create') }}" class="btn-new-memorial">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
            </svg>
            Create Your First Memorial
        </a>
    </div>
    @else
    <div class="memorial-grid stagger-enter">
        @foreach($personas as $persona)
        @php
            // Avatar color assignment based on first letter
            $initial = strtoupper(substr($persona['name'], 0, 1));
            $avatarColors = [
                'A' => 'bg-avatar-teal', 'B' => 'bg-avatar-purple', 'C' => 'bg-avatar-blue',
                'D' => 'bg-avatar-green', 'E' => 'bg-avatar-orange', 'F' => 'bg-avatar-indigo',
                'G' => 'bg-avatar-teal', 'H' => 'bg-avatar-indigo', 'I' => 'bg-avatar-blue',
                'J' => 'bg-avatar-green', 'K' => 'bg-avatar-green', 'L' => 'bg-avatar-purple',
                'M' => 'bg-avatar-orange', 'N' => 'bg-avatar-teal', 'O' => 'bg-avatar-blue',
                'P' => 'bg-avatar-purple', 'Q' => 'bg-avatar-indigo', 'R' => 'bg-avatar-green',
                'S' => 'bg-avatar-orange', 'T' => 'bg-avatar-blue', 'U' => 'bg-avatar-teal',
                'V' => 'bg-avatar-purple', 'W' => 'bg-avatar-gold', 'X' => 'bg-avatar-indigo',
                'Y' => 'bg-avatar-green', 'Z' => 'bg-avatar-orange',
            ];
            $avatarClass = $avatarColors[$initial] ?? 'bg-avatar-blue';
            $imageNum = (abs(crc32($persona['id'])) % 6) + 1;
        @endphp
        <div class="memorial-card" wire:key="persona-{{ $persona['id'] }}">

            {{-- Card Image Banner --}}
            <div class="memorial-card-banner">
                <img src="{{ asset('images/memorials/memorial-'.$imageNum.'.png') }}" alt="Memorial landscape" loading="lazy">
                <div class="memorial-card-banner-overlay"></div>

                {{-- Top-Right Badge Row --}}
                <div class="memorial-card-badge-row">
                    @if($persona['status'] === 'ready')
                    <div class="memorial-card-status-badge active">
                        <span class="memorial-card-status-dot"></span>
                        Active
                    </div>
                    @elseif($persona['status'] === 'processing')
                    <div class="memorial-card-status-badge processing">
                        <span class="memorial-card-status-dot"></span>
                        Processing
                    </div>
                    @else
                    <div class="memorial-card-status-badge draft">
                        <span class="memorial-card-status-dot"></span>
                        Draft
                    </div>
                    @endif

                    <button class="memorial-card-menu-btn" type="button" title="More options">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM12.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0zM18.75 12a.75.75 0 11-1.5 0 .75.75 0 011.5 0z"/>
                        </svg>
                    </button>
                </div>

                {{-- Bottom-Left Avatar + Name --}}
                <div class="memorial-card-identity">
                    <div class="memorial-card-avatar {{ $avatarClass }}">
                        @if($persona['profile_photo_path'])
                        <img src="@voicraUrl($persona['profile_photo_path'])" alt="{{ $persona['name'] }}">
                        @else
                        {{ substr($persona['name'], 0, 1) }}
                        @endif
                    </div>
                    <div class="memorial-card-identity-text">
                        <h3 class="memorial-card-name">{{ $persona['name'] }}</h3>
                        <p class="memorial-card-relationship">{{ ucfirst($persona['relationship']) }}</p>
                    </div>
                </div>
            </div>

            {{-- Card Body --}}
            <div class="memorial-card-body">

                {{-- Stats Row --}}
                <div class="memorial-card-stats">
                    <div class="memorial-card-stat">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 21h16.5a1.5 1.5 0 001.5-1.5V5.25a1.5 1.5 0 00-1.5-1.5H3.75a1.5 1.5 0 00-1.5 1.5V19.5a1.5 1.5 0 001.5 1.5z"/>
                        </svg>
                        <div class="memorial-card-stat-content">
                            <span class="memorial-card-stat-value">{{ $persona['memory_chunks_count'] ?? 0 }}</span>
                            <span class="memorial-card-stat-label">Memories</span>
                        </div>
                    </div>
                    <div class="memorial-card-stat">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 01-.825-.242m9.345-8.334a2.126 2.126 0 00-.476-.095 48.64 48.64 0 00-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0011.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155"/>
                        </svg>
                        <div class="memorial-card-stat-content">
                            <span class="memorial-card-stat-value">{{ $persona['conversations_count'] ?? 0 }}</span>
                            <span class="memorial-card-stat-label">Conversations</span>
                        </div>
                    </div>
                    <div class="memorial-card-stat">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5"/>
                        </svg>
                        <div class="memorial-card-stat-content">
                            <span class="memorial-card-stat-value">{{ \Carbon\Carbon::parse($persona['created_at'])->format('M d') }}</span>
                            <span class="memorial-card-stat-label">Created</span>
                        </div>
                    </div>
                </div>

                {{-- Actions Row --}}
                <div class="memorial-card-actions">
                    <div class="memorial-card-action-primary">
                        @if($persona['status'] === 'ready')
                        <a href="{{ route('chat', ['personaId' => $persona['id']]) }}" class="memorial-card-action-btn-gold">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H8.25m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0H12m4.125 0a.375.375 0 11-.75 0 .375.375 0 01.75 0zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 01-2.555-.337A5.972 5.972 0 015.41 20.97a5.969 5.969 0 01-.474-.065 4.48 4.48 0 00.978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25z"/>
                            </svg>
                            Start Conversation
                        </a>
                        @elseif($persona['status'] === 'processing')
                        <a href="{{ route('onboarding.building', ['personaId' => $persona['id']]) }}" class="memorial-card-action-btn-ghost">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/>
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                            </svg>
                            View Progress
                        </a>
                        @else
                        <a href="{{ route('onboarding.voice', ['personaId' => $persona['id']]) }}" class="memorial-card-action-btn-ghost">
                            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/>
                            </svg>
                            Continue Setup
                        </a>
                        @endif
                    </div>
                    <button wire:click="deletePersona('{{ $persona['id'] }}')"
                            wire:confirm="This will permanently remove {{ $persona['name'] }}. Are you sure?"
                            class="memorial-card-delete" title="Delete memorial">
                        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/>
                        </svg>
                    </button>
                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
