<div class="max-w-3xl mx-auto fade-enter" wire:poll.3s="checkProgress">
    <x-slot:header>Weaving the Essence</x-slot:header>
    <x-slot:subtitle>Please stay with us as we carefully assemble the digital sanctuary for {{ $persona->name }}.</x-slot:subtitle>

    <div class="card-premium">
        <!-- Step Progress -->
        <div class="flex items-center justify-between mb-12 px-4">
            @foreach([1, 2, 3, 4, 5] as $step)
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full flex items-center justify-center text-xs font-bold transition-all duration-500 
                    {{ $step < 5 ? 'bg-[#D6B57A]/20 text-[#D6B57A] border border-[#D6B57A]/50' : ($step === 5 ? 'bg-[#D6B57A] text-[#0F172A] shadow-[0_0_15px_rgba(214,181,122,0.4)]' : 'bg-white/5 text-white/30 border border-white/10') }}">
                    @if($step < 5) ✓ @else {{ $step }} @endif
                </div>
                @if(!$loop->last)
                <div class="w-12 h-px bg-white/10 mx-2"></div>
                @endif
            </div>
            @endforeach
        </div>

        <div class="flex flex-col items-center text-center mb-16">
            <div class="relative mb-8">
                <div class="w-32 h-32 rounded-3xl overflow-hidden border-4 border-[#D6B57A]/30 shadow-[0_20px_50px_rgba(0,0,0,0.5)] breathing relative z-10">
                    @if($persona->profile_photo_path)
                    <img src="@voicraUrl($persona->profile_photo_path)" class="w-full h-full object-cover" alt="{{ $persona->name }}">
                    @else
                    <div class="w-full h-full bg-gradient-to-br from-[#1E293B] to-[#0F172A] flex items-center justify-center text-4xl font-display font-bold text-[#D6B57A]">
                        {{ substr($persona->name, 0, 1) }}
                    </div>
                    @endif
                </div>
                {{-- Ambient glow behind avatar --}}
                <div class="absolute inset-0 bg-[#D6B57A]/20 blur-3xl rounded-full scale-150 animate-pulse"></div>
            </div>

            <h1 class="text-3xl font-display font-bold text-[#F8F5F2] mb-3">Honoring {{ $persona->name }}</h1>
            <p class="text-[#B8C0CC] max-w-sm mx-auto">This usually takes 2–5 minutes. Your patience during this delicate process is appreciated.</p>
        </div>

        <div class="space-y-6">
            @foreach($progress as $key => $step)
            <div class="flex items-center gap-6 p-4 rounded-2xl transition-all duration-700
                {{ $step['status'] === 'processing' ? 'bg-[#D6B57A]/5 border border-[#D6B57A]/20' : 'opacity-40' }}">
                
                <div class="flex-shrink-0">
                    @if($step['status'] === 'complete')
                        <div class="w-8 h-8 rounded-full bg-[#D6B57A] flex items-center justify-center text-[#0F172A]">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        </div>
                    @elseif($step['status'] === 'processing')
                        <div class="w-8 h-8 rounded-full bg-white/5 border border-[#D6B57A]/30 flex items-center justify-center">
                            <svg class="w-4 h-4 text-[#D6B57A] animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        </div>
                    @elseif($step['status'] === 'skipped')
                        <div class="w-8 h-8 rounded-full bg-white/5 border border-white/10 flex items-center justify-center text-white/20">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 12H6"/></svg>
                        </div>
                    @else
                        <div class="w-8 h-8 rounded-full bg-white/5 border border-white/10 flex items-center justify-center text-white/10 text-xs">
                            {{ $loop->iteration }}
                        </div>
                    @endif
                </div>

                <div class="flex-1">
                    <h3 class="text-sm font-bold text-[#F8F5F2] mb-0.5">{{ $step['label'] }}</h3>
                    <p class="text-[11px] text-[#B8C0CC] uppercase tracking-wider">{{ $step['detail'] }}</p>
                </div>
                
                @if($step['status'] === 'processing')
                <div class="flex items-center gap-1">
                    <span class="w-1 h-1 rounded-full bg-[#D6B57A] animate-ping"></span>
                    <span class="text-[9px] font-bold text-[#D6B57A] uppercase tracking-widest ml-2">Active</span>
                </div>
                @endif
            </div>
            @endforeach
        </div>

        @if($isReady)
        <div class="mt-12 p-8 rounded-3xl bg-[#D6B57A] text-[#0F172A] text-center space-y-6 fade-enter shadow-[0_0_50px_rgba(214,181,122,0.4)]">
            <div class="text-5xl">🕊️</div>
            <h2 class="text-2xl font-display font-bold">{{ $persona->name }}'s digital essence is ready.</h2>
            <p class="text-[#0F172A]/70 font-medium">The sanctuary is built. You can now begin your first conversation.</p>
            <button wire:click="startConversation" class="btn-pill bg-[#0F172A] text-[#F8F5F2] w-full py-4 text-sm font-bold hover:scale-[1.02] active:scale-95 transition-all">
                Enter the Sanctuary
            </button>
        </div>
        @endif
    </div>
</div>
