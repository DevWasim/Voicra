@php
    $personaCollection = collect($personas);
@endphp

<div class="min-h-screen bg-[var(--bg-base)] text-[#F0F4FF] font-sans relative selection:bg-[#F59E0B]/30 selection:text-white">
    
    {{-- Immersive Deep Space Ambient Glows --}}
    <div class="fixed inset-0 pointer-events-none z-0 overflow-hidden">
        <div class="absolute top-[-10%] right-[-5%] w-[40vw] h-[40vw] bg-[#F59E0B]/5 blur-[120px] rounded-full mix-blend-screen"></div>
        <div class="absolute bottom-[-10%] left-[-10%] w-[50vw] h-[50vw] bg-[#4f46e5]/5 blur-[150px] rounded-full mix-blend-screen"></div>
    </div>

    {{-- Main Content --}}
    <div class="relative z-10 w-full px-6 md:px-12 py-10 md:py-16 max-w-[1400px] mx-auto">

        @if(session('persona_limit'))
        <div class="mb-8 p-4 rounded-2xl bg-[#F59E0B]/10 border border-[#F59E0B]/30 text-[#FBBF24] text-sm font-semibold flex items-center gap-3">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ session('persona_limit') }}
        </div>
        @endif
        
        {{-- Spatial Header --}}
        <header class="flex flex-col md:flex-row md:items-end justify-between gap-8 mb-12">
            <div>
                <p class="text-[10px] uppercase tracking-[0.3em] text-[#F59E0B] font-bold mb-3 flex items-center gap-3">
                    <span class="w-8 h-[2px] bg-[#F59E0B] shadow-[0_0_10px_#F59E0B]"></span>
                    Your Sanctuary
                </p>
                <h1 class="text-4xl md:text-5xl font-display font-bold tracking-tight text-white drop-shadow-[0_0_20px_rgba(255,255,255,0.1)]">
                    Memory <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#F59E0B] to-[#FBBF24]">Collection</span>
                </h1>
            </div>
            
            <div class="flex items-center gap-4">
                <div class="relative group">
                    <svg class="w-4 h-4 absolute left-4 top-1/2 -translate-y-1/2 text-[#8899BB] group-focus-within:text-[#F59E0B] transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <input type="text" placeholder="Search memorials..." class="bg-[#1A1A2E]/50 backdrop-blur-xl border border-[#2A2A50] rounded-full py-3 pl-11 pr-5 text-sm text-white placeholder-[#8899BB] focus:outline-none focus:border-[#F59E0B] focus:ring-1 focus:ring-[#F59E0B] transition-all w-full md:w-72 shadow-[0_0_30px_rgba(0,0,0,0.5)]">
                </div>
                @if($this->canCreateMemorial)
                <a href="{{ route('onboarding.create') }}" class="px-6 py-3 rounded-full bg-gradient-to-r from-[#F59E0B] to-[#D97706] text-[#0D0D1A] font-bold text-sm hover:shadow-[0_0_30px_rgba(245,158,11,0.5)] transition-all transform hover:scale-105 active:scale-95 flex items-center gap-2 whitespace-nowrap">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    New Memorial
                </a>
                @else
                <a href="{{ route('pricing') }}" class="px-6 py-3 rounded-full border border-[#F59E0B]/40 text-[#F59E0B] font-bold text-sm hover:bg-[#F59E0B]/10 transition-all flex items-center gap-2 whitespace-nowrap" title="Your plan allows {{ $this->memorialLimit ?? 1 }} memorial(s)">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 11l7-7 7 7M5 19l7-7 7 7"/></svg>
                    Upgrade to add more
                </a>
                @endif
            </div>
        </header>

        @if($personaCollection->isEmpty())
        {{-- Empty State: Deep Space Void --}}
        <div class="flex flex-col items-center justify-center py-32 text-center relative">
            <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_center,_var(--tw-gradient-stops))] from-[#1A1A2E]/50 via-transparent to-transparent pointer-events-none"></div>
            <div class="relative w-32 h-32 mb-10 group">
                <div class="absolute inset-0 bg-[#F59E0B] rounded-full blur-[40px] opacity-10 animate-pulse"></div>
                <div class="relative w-full h-full rounded-full border border-[#2A2A50] bg-[#12122A]/80 backdrop-blur-md flex items-center justify-center shadow-[0_0_50px_rgba(0,0,0,0.8)]">
                    <svg class="w-12 h-12 text-[#F59E0B]/50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M14 10l-2 1m0 0l-2-1m2 1v2.5M20 7l-2 1m2-1l-2-1m2 1v2.5M14 4l-2-1-2 1M4 7l2-1M4 7l2 1M4 7v2.5M12 21l-2-1m2 1l2-1m-2 1v-2.5M6 18l-2-1v-2.5M18 18l2-1v-2.5"/></svg>
                </div>
            </div>
            <h2 class="text-4xl font-display font-bold text-white mb-4 tracking-tight drop-shadow-md">Your Sanctuary is Empty</h2>
            <p class="text-[#8899BB] max-w-lg mb-10 leading-relaxed text-sm">You haven't preserved any memories yet. Start your first memorial to preserve the voice and essence of someone you love.</p>
            <a href="{{ route('onboarding.create') }}" class="px-8 py-3.5 border border-[#F59E0B] text-[#F59E0B] hover:bg-[#F59E0B] hover:text-[#0D0D1A] rounded-full tracking-widest text-xs font-bold transition-all shadow-[0_0_20px_rgba(245,158,11,0.2)] hover:shadow-[0_0_40px_rgba(245,158,11,0.4)]">
                Create Memorial
            </a>
        </div>
        @else
        
        {{-- BENTO BOX SPATIAL GRID --}}
        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-6 auto-rows-[minmax(200px,auto)]">
            @foreach($personaCollection as $index => $persona)
            @php
                $galImageNum = (abs(crc32($persona['id'])) % 6) + 1;
                // Determine Bento Box sizing based on index
                $gridClass = 'col-span-1 row-span-1'; // Default small square
                if ($index === 0) {
                    $gridClass = 'col-span-1 md:col-span-2 lg:col-span-2 row-span-2'; // Featured Large
                } elseif ($index === 3) {
                    $gridClass = 'col-span-1 md:col-span-1 lg:col-span-2 row-span-1'; // Wide Rectangle
                } elseif ($index === 4) {
                    $gridClass = 'col-span-1 row-span-2'; // Tall Rectangle
                }
            @endphp
            
            <div class="{{ $gridClass }} group relative rounded-3xl overflow-hidden bg-[#12122A]/80 backdrop-blur-2xl border border-[#1E1E3A] hover:border-[#F59E0B]/40 transition-all duration-500 shadow-[0_20px_50px_rgba(0,0,0,0.5)] hover:shadow-[0_0_40px_rgba(245,158,11,0.15)] flex flex-col transform hover:-translate-y-1">
                
                {{-- Dynamic Background Mesh --}}
                <div class="absolute inset-0 opacity-40 group-hover:opacity-60 transition-opacity duration-700">
                    <img src="{{ asset('images/memorials/memorial-'.$galImageNum.'.png') }}" class="w-full h-full object-cover mix-blend-overlay transition-transform duration-[10s] group-hover:scale-110" alt="Background">
                    <div class="absolute inset-0 bg-gradient-to-t from-[#12122A] via-[#12122A]/80 to-transparent"></div>
                    <div class="absolute inset-0 bg-gradient-to-r from-[#12122A] via-transparent to-[#12122A]/50"></div>
                </div>

                {{-- Status Indicator (Top Right) --}}
                <div class="absolute top-5 right-5 z-20 flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#0D0D1A]/80 backdrop-blur-md border border-[#2A2A50]">
                    <span class="w-2 h-2 rounded-full {{ $persona['status'] === 'ready' ? 'bg-[#22c55e] shadow-[0_0_8px_#22c55e]' : ($persona['status'] === 'draft' ? 'bg-[#3B82F6] shadow-[0_0_8px_#3B82F6]' : 'bg-[#F59E0B] shadow-[0_0_8px_#F59E0B]') }} animate-pulse"></span>
                    <span class="text-[9px] font-bold uppercase tracking-widest text-white/80">{{ $persona['status'] }}</span>
                </div>

                {{-- Delete (hover-reveal, discreet, 44px touch target via padding) --}}
                <button
                    type="button"
                    wire:click.stop="$dispatch('confirm-delete-memorial', { personaId: '{{ $persona['id'] }}', personaName: @js($persona['name']) })"
                    aria-label="Delete memorial"
                    class="absolute top-3 left-3 z-30 p-3.5 rounded-full text-white/40 hover:text-red-400 hover:bg-red-500/10 opacity-0 group-hover:opacity-100 focus:opacity-100 transition-all duration-200 cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                    </svg>
                </button>

                {{-- Content Layer --}}
                <div class="relative z-10 flex flex-col h-full p-6 lg:p-8">
                    
                    {{-- Avatar & Identity --}}
                    <div class="flex items-start justify-between mb-auto">
                        <div class="flex items-center gap-4">
                            <div class="w-14 h-14 rounded-full border border-white/10 bg-[#1A1A2E]/80 backdrop-blur-md shadow-[0_0_20px_rgba(0,0,0,0.5)] flex items-center justify-center relative group-hover:border-[#F59E0B]/50 transition-colors">
                                <div class="absolute inset-0 rounded-full bg-[#F59E0B]/10 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                                <span class="font-display text-xl text-white font-bold">{{ substr($persona['name'], 0, 1) }}</span>
                            </div>
                            <div>
                                <h3 class="text-2xl font-display font-bold text-white leading-tight group-hover:text-[#F59E0B] transition-colors">{{ $persona['name'] }}</h3>
                                <p class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#8899BB] mt-1">{{ $persona['relationship'] }}</p>
                            </div>
                        </div>
                    </div>



                    {{-- Data Visualization (Bottom area) --}}
                    <div class="mt-8 flex items-end justify-between">
                        <div class="flex gap-6">
                            <div class="flex flex-col">
                                <span class="text-3xl font-light text-white">{{ $persona['memory_chunks_count'] ?? 0 }}</span>
                                <span class="text-[9px] uppercase tracking-[0.15em] text-[#4A5878] font-bold">Memories</span>
                            </div>
                            <div class="flex flex-col">
                                <span class="text-3xl font-light text-white">{{ $persona['conversations_count'] ?? 0 }}</span>
                                <span class="text-[9px] uppercase tracking-[0.15em] text-[#4A5878] font-bold">Chats</span>
                            </div>
                        </div>

                        {{-- Action Button --}}
                        <a href="{{ $persona['status'] === 'ready' ? route('chat', ['personaId' => $persona['id']]) : route('onboarding.building', ['personaId' => $persona['id']]) }}" class="w-12 h-12 rounded-full bg-[#F59E0B]/10 border border-[#F59E0B]/30 flex items-center justify-center text-[#F59E0B] group-hover:bg-[#F59E0B] group-hover:text-[#0D0D1A] group-hover:shadow-[0_0_20px_rgba(245,158,11,0.4)] transition-all duration-300 transform group-hover:rotate-45">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        </a>
                    </div>
                </div>
            </div>
            @endforeach
            
            {{-- Quick Action Widget (Always at the end) --}}
            <a href="{{ route('onboarding.create') }}" class="col-span-1 row-span-1 group relative rounded-3xl overflow-hidden bg-gradient-to-br from-[#1A1A2E]/50 to-[#12122A]/80 backdrop-blur-xl border border-dashed border-[#2A2A50] hover:border-[#F59E0B]/50 transition-all duration-500 flex flex-col items-center justify-center p-8 min-h-[200px]">
                <div class="w-16 h-16 rounded-full bg-[#1A1A2E] border border-[#2A2A50] flex items-center justify-center text-[#8899BB] group-hover:text-[#F59E0B] group-hover:scale-110 group-hover:shadow-[0_0_30px_rgba(245,158,11,0.2)] transition-all duration-300 mb-4">
                    <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                </div>
                <h4 class="text-white font-display font-bold">New Memorial</h4>
                <p class="text-xs text-[#4A5878] mt-1 text-center">Preserve another loved one's memory</p>
            </a>

        </div>
        @endif
    </div>

    {{-- Delete confirmation modal (single instance for the whole grid) --}}
    <livewire:delete-memorial-modal />

    {{-- Neutral toast on successful soft delete (auto-dismiss after 4s) --}}
    <div
        x-data="{
            show: false,
            message: '',
            onDeleted(e) {
                var name = (e.detail && e.detail.name) ? e.detail.name : ((e.detail && e.detail[0] && e.detail[0].name) ? e.detail[0].name : '');
                this.message = name + String.fromCharCode(39) + 's memorial has been permanently deleted';
                this.show = true;
                var self = this;
                clearTimeout(window.__memorialToast);
                window.__memorialToast = setTimeout(function(){ self.show = false }, 4000);
            }
        }"
        x-on:memorial-deleted.window="onDeleted($event)"
        class="fixed bottom-6 left-1/2 -translate-x-1/2 z-[120] pointer-events-none"
    >
        <div
            x-show="show"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-3"
            x-transition:enter-end="opacity-100 translate-y-0"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-3"
            class="flex items-center gap-3 rounded-full border border-white/10 bg-[#1A1A2E]/95 backdrop-blur-xl px-5 py-3 shadow-[0_10px_40px_rgba(0,0,0,0.5)]"
            style="display:none;"
        >
            <svg class="w-4 h-4 text-white/50" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            <span class="text-sm font-medium text-white/80" x-text="message"></span>
        </div>
    </div>
</div>
