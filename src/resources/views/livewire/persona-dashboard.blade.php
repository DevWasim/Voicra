<div class="fade-enter">
    <!-- Page Header -->
    <header class="flex justify-between items-start mb-10">
        <div>
            <p class="text-[#D6B57A] text-sm font-semibold uppercase tracking-[0.15em] mb-2">Your Sanctuary</p>
            <h1 class="text-3xl lg:text-4xl font-display font-bold text-[#F8F5F2] mb-1">My Memorials</h1>
            <p class="text-[#B8C0CC]">Cherish and preserve the essence of those who matter most.</p>
        </div>
        <div class="flex items-center gap-3 mt-1">
            <button class="w-10 h-10 flex items-center justify-center rounded-full bg-white/5 border border-white/8 text-[#B8C0CC] hover:text-[#D6B57A] hover:border-[#D6B57A]/30 transition-all duration-300">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            </button>
            <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#1E293B] to-[#0F172A] border border-white/10 flex items-center justify-center text-xs font-bold text-[#D6B57A]">
                {{ substr(auth()->user()->name ?? 'U', 0, 1) }}
            </div>
        </div>
    </header>

    @if(count($personas) === 0)
    {{-- Empty State --}}
    <div class="card-premium empty-state">
        <div class="empty-state-icon animate-float">
            🕊️
        </div>
        <h3 class="text-2xl font-display font-bold text-[#F8F5F2]">Begin your journey</h3>
        <p class="text-[#B8C0CC] max-w-md">Create your first digital memorial to start preserving memories and reconnecting through AI-powered conversations.</p>
        <a href="{{ route('onboarding.create') }}" class="btn-pill btn-gold mt-4">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Create a Memorial
        </a>
    </div>
    @else
    {{-- Memorial Grid --}}
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6 stagger-enter">
        <!-- Create New Card -->
        <a href="{{ route('onboarding.create') }}" class="card-premium card-interactive border-dashed border-[#D6B57A]/20 bg-[#D6B57A]/[0.03] hover:bg-[#D6B57A]/[0.06] flex flex-col items-center justify-center text-center py-14 group">
            <div class="w-16 h-16 rounded-full border border-[#D6B57A]/40 flex items-center justify-center mb-5 group-hover:scale-110 group-hover:border-[#D6B57A]/70 transition-all duration-500">
                <svg class="w-7 h-7 text-[#D6B57A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            </div>
            <h4 class="text-lg font-display font-bold text-[#D6B57A]">New Memorial</h4>
            <p class="text-xs text-[#B8C0CC] mt-2 px-6 leading-relaxed">Start preserving the essence of another loved one.</p>
        </a>

        @foreach($personas as $persona)
        <div class="card-premium card-interactive flex flex-col justify-between">
            <div>
                {{-- Header --}}
                <div class="flex items-start justify-between mb-5">
                    <div class="relative">
                        <div class="w-16 h-16 rounded-2xl overflow-hidden border-2 border-[#D6B57A]/20 shadow-lg">
                            @if($persona['profile_photo_path'])
                            <img src="@voicraUrl($persona['profile_photo_path'])" class="w-full h-full object-cover" alt="{{ $persona['name'] }}">
                            @else
                            <div class="w-full h-full bg-gradient-to-br from-[#1E293B] to-[#0F172A] flex items-center justify-center text-xl font-display font-bold text-[#D6B57A]">
                                {{ substr($persona['name'], 0, 1) }}
                            </div>
                            @endif
                        </div>
                        <div class="absolute -bottom-1.5 -right-1.5 w-7 h-7 rounded-full bg-[#0F172A] border border-[#D6B57A]/30 flex items-center justify-center shadow-md">
                            <svg class="w-3.5 h-3.5 text-[#D6B57A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/></svg>
                        </div>
                    </div>

                    {{-- Status Badge --}}
                    @if($persona['status'] === 'ready')
                    <div class="status-badge status-badge-ready">
                        <span class="status-dot"></span>
                        <span>Active</span>
                    </div>
                    @elseif($persona['status'] === 'processing')
                    <div class="status-badge status-badge-processing">
                        <span class="status-dot"></span>
                        <span>Processing</span>
                    </div>
                    @else
                    <div class="status-badge status-badge-draft">
                        <span class="status-dot"></span>
                        <span>Draft</span>
                    </div>
                    @endif
                </div>

                {{-- Info --}}
                <h3 class="text-xl font-display font-bold text-[#F8F5F2] mb-0.5">{{ $persona['name'] }}</h3>
                <p class="text-xs font-semibold text-[#D6B57A]/70 mb-5 uppercase tracking-[0.12em]">{{ $persona['relationship'] }}</p>

                {{-- Stats --}}
                <div class="space-y-3 mb-6">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-[#B8C0CC]">Memories Preserved</span>
                        <span class="text-[#F8F5F2] font-semibold">{{ $persona['memory_chunks_count'] ?? 0 }}</span>
                    </div>
                    <div class="progress-bar-gold">
                        <div class="progress-fill" style="width: {{ min(100, ($persona['memory_chunks_count'] ?? 0) * 10) }}%"></div>
                    </div>
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-[#B8C0CC]">Total Conversations</span>
                        <span class="text-[#F8F5F2] font-semibold">{{ $persona['conversations_count'] ?? 0 }}</span>
                    </div>
                </div>
            </div>

            {{-- Actions --}}
            <div class="flex flex-col gap-3 pt-5 border-t border-white/5">
                @if($persona['status'] === 'ready')
                <a href="{{ route('chat', ['personaId' => $persona['id']]) }}" class="btn-pill btn-gold w-full btn-sm">
                    <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                    Begin Conversation
                </a>
                @elseif($persona['status'] === 'processing')
                <a href="{{ route('onboarding.building', ['personaId' => $persona['id']]) }}" class="btn-pill btn-ghost w-full btn-sm">
                    <svg class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Finalizing Essence...
                </a>
                @else
                <a href="{{ route('onboarding.voice', ['personaId' => $persona['id']]) }}" class="btn-pill btn-ghost w-full btn-sm">
                    Continue Setup
                </a>
                @endif
                
                <button wire:click="deletePersona('{{ $persona['id'] }}')" 
                        wire:confirm="This will permanently remove the digital essence and memories of {{ $persona['name'] }}. Are you sure?"
                        class="text-[10px] font-bold text-white/15 hover:text-[#EF4444] transition-colors duration-300 uppercase tracking-[0.2em] py-2">
                    Delete Memorial
                </button>
            </div>
        </div>
        @endforeach
    </div>
    @endif
</div>
