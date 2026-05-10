<div class="max-w-3xl mx-auto fade-enter relative" wire:poll.3s="checkProgress">
    <!-- Ambient Background Glow -->
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[120%] h-[120%] bg-gradient-to-br from-[#D6B57A]/10 via-[#D6B57A]/[0.02] to-transparent rounded-full blur-[100px] pointer-events-none -z-10 transition-all duration-1000" :class="{'scale-110 opacity-70': $wire.isReady}"></div>

    <x-slot:header>Weaving the Essence</x-slot:header>
    <x-slot:subtitle>Please stay with us as we carefully assemble the digital sanctuary for {{ $persona->name }}.</x-slot:subtitle>

    <div class="card-premium relative z-10 overflow-hidden shadow-[0_30px_80px_-20px_rgba(0,0,0,0.8)] border-white/10 transition-all duration-1000" :class="{'border-[#D6B57A]/40 shadow-[0_0_80px_rgba(214,181,122,0.2)]': $wire.isReady}">
        <!-- Step Progress Tracker -->
        <div class="flex items-center justify-between mb-12 px-2 relative" x-show="!$wire.isReady" x-transition>
            <div class="absolute top-1/2 left-0 right-0 h-px bg-white/5 -z-10 -translate-y-1/2"></div>
            @foreach([1, 2, 3, 4, 5] as $step)
            <div class="relative flex flex-col items-center gap-2 group">
                <div class="w-12 h-12 rounded-full flex items-center justify-center text-sm font-bold transition-all duration-500 
                    {{ $step < 5 ? 'bg-[#D6B57A]/20 text-[#D6B57A] border border-[#D6B57A]/50' : ($step === 5 ? 'bg-gradient-to-br from-[#D6B57A] to-[#B08E59] text-[#0F172A] shadow-[0_0_20px_rgba(214,181,122,0.4)] scale-110' : 'bg-[#0F172A] text-white/30 border border-white/10') }}">
                    @if($step < 5) ✓ @else {{ $step }} @endif
                </div>
            </div>
            @endforeach
        </div>

        <div class="flex flex-col items-center text-center mb-16" x-show="!$wire.isReady" x-transition>
            <div class="relative mb-8">
                <div class="w-36 h-36 rounded-[2rem] overflow-hidden border-2 border-[#D6B57A]/30 shadow-[0_20px_50px_rgba(0,0,0,0.5)] breathing relative z-10">
                    @if($persona->profile_photo_path)
                    <img src="@voicraUrl($persona->profile_photo_path)" class="w-full h-full object-cover" alt="{{ $persona->name }}">
                    @else
                    <div class="w-full h-full bg-gradient-to-br from-[#1E293B] to-[#0F172A] flex items-center justify-center text-5xl font-display font-bold text-[#D6B57A]">
                        {{ substr($persona->name, 0, 1) }}
                    </div>
                    @endif
                </div>
                {{-- Ambient glow behind avatar --}}
                <div class="absolute inset-0 bg-[#D6B57A]/30 blur-[40px] rounded-full scale-[1.8] animate-pulse -z-10"></div>
            </div>

            <h1 class="text-3xl font-display font-bold text-[#F8F5F2] mb-3">Honoring {{ $persona->name }}</h1>
            <p class="text-[#B8C0CC] text-sm max-w-sm mx-auto font-serif italic">This delicate process takes 2–5 minutes. Your patience is deeply appreciated.</p>
        </div>

        <div class="space-y-4 max-w-xl mx-auto" x-show="!$wire.isReady" x-transition>
            @foreach($progress as $key => $step)
            <div class="flex items-center gap-5 p-4 rounded-2xl transition-all duration-700
                {{ $step['status'] === 'processing' ? 'bg-[#D6B57A]/10 border border-[#D6B57A]/20 shadow-[0_0_15px_rgba(214,181,122,0.1)]' : ($step['status'] === 'failed' ? 'bg-red-500/10 border border-red-500/20' : 'opacity-50') }}">
                
                <div class="flex-shrink-0">
                    @if($step['status'] === 'complete')
                        <div class="w-10 h-10 rounded-full bg-gradient-to-br from-[#D6B57A] to-[#B08E59] flex items-center justify-center text-[#0F172A] shadow-[0_0_10px_rgba(214,181,122,0.3)]">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        </div>
                    @elseif($step['status'] === 'processing')
                        <div class="w-10 h-10 rounded-full bg-[#1E293B] border border-[#D6B57A]/50 flex items-center justify-center relative">
                            <svg class="w-5 h-5 text-[#D6B57A] animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                            <div class="absolute inset-0 rounded-full border border-[#D6B57A] animate-[ping_2s_cubic-bezier(0,0,0.2,1)_infinite] opacity-20"></div>
                        </div>
                    @elseif($step['status'] === 'skipped')
                        <div class="w-10 h-10 rounded-full bg-white/5 border border-white/10 flex items-center justify-center text-white/20">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 12H6"/></svg>
                        </div>
                    @elseif($step['status'] === 'failed')
                        <div class="w-10 h-10 rounded-full bg-red-500/10 border border-red-500/30 flex items-center justify-center text-red-400">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        </div>
                    @else
                        <div class="w-10 h-10 rounded-full bg-white/5 border border-white/10 flex items-center justify-center text-white/30 text-sm font-bold">
                            {{ $loop->iteration }}
                        </div>
                    @endif
                </div>

                <div class="flex-1">
                    <h3 class="text-[15px] font-bold text-[#F8F5F2] mb-1">{{ $step['label'] }}</h3>
                    <p class="text-[11px] text-[#B8C0CC] uppercase tracking-wider font-semibold">{{ $step['detail'] }}</p>
                </div>
                
                @if($step['status'] === 'processing')
                <div class="flex items-center gap-1.5 px-3 py-1 rounded-full bg-[#D6B57A]/10 border border-[#D6B57A]/20">
                    <span class="w-1.5 h-1.5 rounded-full bg-[#D6B57A] shadow-[0_0_5px_#D6B57A] animate-pulse"></span>
                    <span class="text-[9px] font-bold text-[#D6B57A] uppercase tracking-widest">Active</span>
                </div>
                @elseif($step['status'] === 'failed')
                <div class="flex items-center gap-1.5 px-3 py-1 rounded-full bg-red-500/10 border border-red-500/20">
                    <span class="text-[9px] font-bold text-red-400 uppercase tracking-widest">Failed</span>
                </div>
                @endif
            </div>
            @endforeach
        </div>

        @if($isReady)
        <div class="py-12 px-6 rounded-3xl bg-gradient-to-b from-[#D6B57A]/10 to-transparent text-center space-y-8 fade-enter relative overflow-hidden">
            <!-- Decorative rays -->
            <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[200%] h-[200%] bg-[conic-gradient(from_90deg_at_50%_0%,#D6B57A_0deg,transparent_60deg,transparent_300deg,#D6B57A_360deg)] opacity-10 blur-xl pointer-events-none animate-[spin_60s_linear_infinite]"></div>

            <div class="relative z-10 flex flex-col items-center">
                <div class="w-24 h-24 rounded-full bg-gradient-to-br from-[#D6B57A] to-[#B08E59] flex items-center justify-center text-4xl shadow-[0_0_40px_rgba(214,181,122,0.4)] mb-8 animate-float">
                    <svg class="w-10 h-10 text-[#0F172A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                </div>
                
                <h2 class="text-3xl font-display font-bold text-[#F8F5F2] mb-3"><span class="text-[#D6B57A]">{{ $persona->name }}'s</span> digital essence is ready.</h2>
                <p class="text-[#B8C0CC] font-serif italic text-lg max-w-md mx-auto mb-10">The sanctuary has been woven together. You can now begin your first conversation.</p>
                
                <button wire:click="startConversation" class="btn-pill btn-gold w-full max-w-sm py-5 text-base font-bold shadow-[0_15px_40px_rgba(214,181,122,0.4)] hover:shadow-[0_20px_50px_rgba(214,181,122,0.6)] hover:scale-105 active:scale-95 transition-all">
                    Enter the Sanctuary
                </button>
            </div>
        </div>
        @endif
    </div>
</div>
