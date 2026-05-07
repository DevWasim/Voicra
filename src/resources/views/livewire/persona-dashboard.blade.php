<div class="dash-fade-in">

    <!-- ── Stat Cards ──────────────────────────────────── -->
    <div class="dash-stats dash-stagger">

        <!-- Total Memorials -->
        <div class="dash-stat-card">
            <div class="dash-stat-header">
                <div class="dash-stat-icon violet">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 6a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0zM4.501 20.118a7.5 7.5 0 0114.998 0A17.933 17.933 0 0112 21.75c-2.676 0-5.216-.584-7.499-1.632z"/></svg>
                </div>
                <span class="dash-stat-trend up">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    +12%
                </span>
            </div>
            <p class="dash-stat-value">{{ count($personas) }}</p>
            <p class="dash-stat-label">Total Memorials</p>
            <div class="dash-stat-chart">
                <svg viewBox="0 0 120 32" style="width:100%;height:100%;" preserveAspectRatio="none">
                    <path d="M0,28 Q15,20 30,24 T60,14 T90,18 T120,8" fill="none" stroke="#7C5CFC" stroke-width="2" opacity="0.5"/>
                    <path d="M0,32 L0,28 Q15,20 30,24 T60,14 T90,18 T120,8 L120,32Z" fill="url(#vgrad1)" opacity="0.15"/>
                    <defs><linearGradient id="vgrad1" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#7C5CFC"/><stop offset="100%" stop-color="transparent"/></linearGradient></defs>
                </svg>
            </div>
        </div>

        <!-- Active Memorials -->
        <div class="dash-stat-card">
            <div class="dash-stat-header">
                <div class="dash-stat-icon green">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
                <span class="dash-stat-trend up">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    +5%
                </span>
            </div>
            <p class="dash-stat-value">{{ collect($personas)->where('status', 'ready')->count() }}</p>
            <p class="dash-stat-label">Active Memorials</p>
            <div class="dash-stat-chart">
                <svg viewBox="0 0 120 32" style="width:100%;height:100%;" preserveAspectRatio="none">
                    <path d="M0,24 Q20,12 40,20 T80,10 T120,16" fill="none" stroke="#10B981" stroke-width="2" opacity="0.5"/>
                    <path d="M0,32 L0,24 Q20,12 40,20 T80,10 T120,16 L120,32Z" fill="url(#ggrad1)" opacity="0.15"/>
                    <defs><linearGradient id="ggrad1" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#10B981"/><stop offset="100%" stop-color="transparent"/></linearGradient></defs>
                </svg>
            </div>
        </div>

        <!-- Total Conversations -->
        <div class="dash-stat-card">
            <div class="dash-stat-header">
                <div class="dash-stat-icon amber">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/></svg>
                </div>
                <span class="dash-stat-trend up">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg>
                    +18%
                </span>
            </div>
            <p class="dash-stat-value">{{ collect($personas)->sum('conversations_count') }}</p>
            <p class="dash-stat-label">Total Conversations</p>
            <div class="dash-stat-chart">
                <svg viewBox="0 0 120 32" style="width:100%;height:100%;" preserveAspectRatio="none">
                    <path d="M0,26 Q10,22 25,18 T50,22 T80,8 T120,12" fill="none" stroke="#F59E0B" stroke-width="2" opacity="0.5"/>
                    <path d="M0,32 L0,26 Q10,22 25,18 T50,22 T80,8 T120,12 L120,32Z" fill="url(#agrad1)" opacity="0.15"/>
                    <defs><linearGradient id="agrad1" x1="0" x2="0" y1="0" y2="1"><stop offset="0%" stop-color="#F59E0B"/><stop offset="100%" stop-color="transparent"/></linearGradient></defs>
                </svg>
            </div>
        </div>

        <!-- Processing Queue -->
        <div class="dash-stat-card">
            <div class="dash-stat-header">
                <div class="dash-stat-icon red">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
            <p class="dash-stat-value">{{ collect($personas)->where('status', 'processing')->count() }}</p>
            <p class="dash-stat-label">Processing Queue</p>
            <div class="dash-stat-chart" style="display:flex;align-items:end;gap:3px;padding-top:4px;">
                @for($i = 0; $i < 8; $i++)
                <div style="flex:1;background:#EDE9FE;border-radius:3px 3px 0 0;height:{{ rand(30,100) }}%;min-height:6px;transition:height 0.3s;"></div>
                @endfor
            </div>
        </div>
    </div>

    <!-- ── Tab Row ─────────────────────────────────────── -->
    @php
        $totalCount = count($personas);
        $activeCount = collect($personas)->where('status', 'ready')->count();
        $processingCount = collect($personas)->where('status', 'processing')->count();
        $draftCount = collect($personas)->whereNotIn('status', ['ready', 'processing'])->count();
    @endphp

    <div class="dash-tabs">
        <button class="dash-tab active">All <span class="dash-tab-count">{{ $totalCount }}</span></button>
        <button class="dash-tab">Active <span class="dash-tab-count">{{ $activeCount }}</span></button>
        <button class="dash-tab">Processing <span class="dash-tab-count">{{ $processingCount }}</span></button>
        <button class="dash-tab">Draft <span class="dash-tab-count">{{ $draftCount }}</span></button>
    </div>

    <!-- ── Data Table Panel ────────────────────────────── -->
    @if(count($personas) === 0)
    <div class="dash-table-panel" style="margin-top:20px;">
        <div class="dash-empty">
            <div class="dash-empty-icon">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4v16m8-8H4"/></svg>
            </div>
            <h3>Create your first memorial</h3>
            <p>Start preserving memories and reconnecting through AI-powered voice conversations.</p>
            <a href="{{ route('onboarding.create') }}" class="dash-btn dash-btn-primary" style="margin-top:12px;">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                New Memorial
            </a>
        </div>
    </div>
    @else
    <div class="dash-table-panel">
        <!-- Toolbar -->
        <div class="dash-table-toolbar">
            <div class="dash-table-toolbar-left">
                <a href="{{ route('onboarding.create') }}" class="dash-btn dash-btn-primary">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    New Memorial
                </a>
                <button class="dash-filter-btn">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 3c2.755 0 5.455.232 8.083.678.533.09.917.556.917 1.096v1.044a2.25 2.25 0 01-.659 1.591l-5.432 5.432a2.25 2.25 0 00-.659 1.591v2.927a2.25 2.25 0 01-1.244 2.013L9.75 21v-6.568a2.25 2.25 0 00-.659-1.591L3.659 7.409A2.25 2.25 0 013 5.818V4.774c0-.54.384-1.006.917-1.096A48.32 48.32 0 0112 3z"/></svg>
                    Filter
                </button>
            </div>
            <div class="dash-table-toolbar-right">
                <button class="dash-filter-btn">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3"/></svg>
                    Export
                </button>
            </div>
        </div>

        <!-- Data Table -->
        <div style="overflow-x:auto;">
            <table class="dash-table">
                <thead>
                    <tr>
                        <th style="width:44px;"><input type="checkbox" class="dash-table-check"></th>
                        <th>Memorial</th>
                        <th>Relationship</th>
                        <th>Status</th>
                        <th>Memories</th>
                        <th>Conversations</th>
                        <th>Created</th>
                        <th style="width:60px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($personas as $persona)
                    <tr>
                        <td><input type="checkbox" class="dash-table-check"></td>
                        <td>
                            <div class="dash-cell-user">
                                <div class="dash-cell-avatar">
                                    @if($persona['profile_photo_path'])
                                    <img src="@voicraUrl($persona['profile_photo_path'])" alt="{{ $persona['name'] }}">
                                    @else
                                    {{ substr($persona['name'], 0, 1) }}
                                    @endif
                                </div>
                                <div>
                                    <div class="dash-cell-name">{{ $persona['name'] }}</div>
                                    <div class="dash-cell-sub">ID: {{ substr($persona['id'], 0, 8) }}...</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span style="font-size:14px;color:#6B7280;">{{ $persona['relationship'] }}</span>
                        </td>
                        <td>
                            @if($persona['status'] === 'ready')
                            <span class="dash-chip dash-chip-active"><span class="dash-chip-dot"></span> Active</span>
                            @elseif($persona['status'] === 'processing')
                            <span class="dash-chip dash-chip-processing"><span class="dash-chip-dot"></span> Processing</span>
                            @else
                            <span class="dash-chip dash-chip-draft"><span class="dash-chip-dot"></span> Draft</span>
                            @endif
                        </td>
                        <td>
                            <span class="dash-cell-mono">{{ $persona['memory_chunks_count'] ?? 0 }}</span>
                        </td>
                        <td>
                            <span class="dash-cell-mono">{{ $persona['conversations_count'] ?? 0 }}</span>
                        </td>
                        <td>
                            <span style="font-size:13px;color:#9CA3AF;">{{ \Carbon\Carbon::parse($persona['created_at'])->format('M d, Y') }}</span>
                        </td>
                        <td>
                            <div style="display:flex;align-items:center;gap:4px;">
                                @if($persona['status'] === 'ready')
                                <a href="{{ route('chat', ['personaId' => $persona['id']]) }}" class="dash-action-btn" title="Start Conversation">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5.25 5.653c0-.856.917-1.398 1.667-.986l11.54 6.348a1.125 1.125 0 010 1.971l-11.54 6.347a1.125 1.125 0 01-1.667-.985V5.653z"/></svg>
                                </a>
                                @elseif($persona['status'] === 'processing')
                                <a href="{{ route('onboarding.building', ['personaId' => $persona['id']]) }}" class="dash-action-btn" title="View Progress">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.036 12.322a1.012 1.012 0 010-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                                </a>
                                @else
                                <a href="{{ route('onboarding.voice', ['personaId' => $persona['id']]) }}" class="dash-action-btn" title="Continue Setup">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931z"/></svg>
                                </a>
                                @endif
                                <button wire:click="deletePersona('{{ $persona['id'] }}')"
                                        wire:confirm="This will permanently remove {{ $persona['name'] }}. Are you sure?"
                                        class="dash-action-btn" title="Delete" style="color:#EF4444;">
                                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 01-2.244 2.077H8.084a2.25 2.25 0 01-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 00-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 013.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 00-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 00-7.5 0"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif
</div>
