<div class="max-w-2xl mx-auto fade-enter relative">
    <!-- Ambient Background Glow -->
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[120%] h-[120%] bg-gradient-to-br from-[#f5a623]/5 via-[#f5a623]/[0.02] to-transparent rounded-full blur-[100px] pointer-events-none -z-10"></div>

    <div class="mb-10 relative z-10">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-white/40 hover:text-[#f5a623] uppercase tracking-[0.2em] transition-all duration-300 mb-8 group">
            <span class="w-8 h-8 rounded-full bg-white/5 border border-white/10 flex items-center justify-center group-hover:bg-[#f5a623]/10 group-hover:border-[#f5a623]/30 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 19l-7-7 7-7"/></svg>
            </span>
            Back to Sanctuary
        </a>
        <div class="flex items-center gap-4 mb-4">
            <span class="px-3 py-1 rounded-full bg-[#f5a623]/10 border border-[#f5a623]/20 text-[#f5a623] text-[10px] font-bold uppercase tracking-widest shadow-[0_0_15px_rgba(245,166,35,0.15)]">Step 4 of 5</span>
            <div class="h-px flex-1 bg-gradient-to-r from-[#f5a623]/30 to-transparent"></div>
        </div>
        <h1 class="text-4xl md:text-5xl font-display font-bold text-[#f0f4ff] mb-3 tracking-tight">Ethics & Consent</h1>
        <p class="text-[#8899bb] text-lg font-serif italic">Building a digital sanctuary requires deep respect and responsibility.</p>
    </div>

    <div class="card-premium relative z-10 overflow-hidden group/card shadow-[0_30px_80px_-20px_rgba(0,0,0,0.8)] border-white/10 hover:border-white/20 transition-all duration-700">
        <!-- Card Highlight -->
        <div class="absolute top-0 inset-x-0 h-px bg-gradient-to-r from-transparent via-[#f5a623]/40 to-transparent opacity-0 group-hover/card:opacity-100 transition-opacity duration-700"></div>

        <!-- Step Progress Tracker -->
        <div class="flex items-center justify-between mb-12 px-2 relative">
            <div class="absolute top-1/2 left-0 right-0 h-px bg-white/5 -z-10 -translate-y-1/2"></div>
            @foreach([1, 2, 3, 4, 5] as $step)
            <div class="relative flex flex-col items-center gap-2 group">
                <div class="w-12 h-12 rounded-full flex items-center justify-center text-sm font-bold transition-all duration-500 
                    {{ $step < 4 ? 'bg-[#f5a623]/20 text-[#f5a623] border border-[#f5a623]/50' : ($step === 4 ? 'bg-gradient-to-br from-[#f5a623] to-[#fbbf24] text-[#080c18] shadow-[0_0_20px_rgba(245,166,35,0.4)] scale-110' : 'bg-[#080c18] text-white/30 border border-white/10 group-hover:border-white/30') }}">
                    @if($step < 4) ✓ @else {{ $step }} @endif
                </div>
            </div>
            @endforeach
        </div>

        <div class="text-center mb-10">
            <div class="w-16 h-16 rounded-full bg-[#f5a623]/5 border border-[#f5a623]/20 flex items-center justify-center mx-auto mb-6 shadow-[0_0_30px_rgba(245,166,35,0.1)]">
                <svg class="w-6 h-6 text-[#f5a623]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
            </div>
            <h2 class="text-2xl font-display font-bold text-[#f0f4ff] mb-2">A Sacred Commitment</h2>
            <p class="text-[#8899bb] text-sm">Before we weave together the digital essence of <span class="text-[#f5a623] font-semibold">{{ $persona->name }}</span>, please confirm these core principles of care.</p>
        </div>

        @if($error)
        <div class="mb-8 p-4 rounded-xl bg-[#f87171]/10 border border-[#f87171]/20 text-[#f87171] text-xs flex items-center gap-2 backdrop-blur-sm">
            <svg class="w-4 h-4 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            {{ $error }}
        </div>
        @endif

        <form wire:submit="submit" class="space-y-6">
            <div class="space-y-4">
                @foreach([
                    'nextOfKin' => 'I confirm I am the legal next-of-kin or have authorized permission.',
                    'aiUnderstanding' => 'I understand Voicra is an AI memorial, intended for healing and remembrance.',
                    'accuracyDisclaimer' => 'I understand responses are based on shared data and may not always be perfect.',
                    'ethicsPolicy' => 'I have read the <a href="' . route('ethics') . '" target="_blank" class="text-[#f5a623] hover:text-[#fbbf24] transition-colors underline decoration-white/20 hover:decoration-[#f5a623]">Ethics Policy</a> and agree to use this space with love.'
                ] as $model => $label)
                <label class="flex items-start gap-4 p-5 rounded-2xl bg-[#0f1628]/40 backdrop-blur-md border border-white/5 hover:border-[#f5a623]/30 transition-all cursor-pointer group shadow-sm hover:shadow-[0_0_20px_rgba(245,166,35,0.1)]">
                    <div class="relative flex items-center h-6 flex-shrink-0 mt-0.5">
                        <input type="checkbox" wire:model.live="{{ $model }}" class="peer hidden">
                        <div class="w-5 h-5 rounded border-2 border-white/20 peer-checked:bg-gradient-to-br peer-checked:from-[#f5a623] peer-checked:to-[#fbbf24] peer-checked:border-[#f5a623] transition-all flex items-center justify-center group-hover:border-[#f5a623]/50">
                            <svg class="w-3.5 h-3.5 text-[#080c18] scale-0 peer-checked:scale-100 transition-transform duration-300" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        </div>
                    </div>
                    <span class="text-sm text-[#f0f4ff] font-medium leading-relaxed">{!! $label !!}</span>
                </label>
                @endforeach
            </div>

            <div class="pt-8 mt-6 border-t border-white/5">
                <div class="form-group mb-8 group">
                    <label class="label-premium flex items-center gap-2">Confirming the Name <span class="text-[#f87171]">*</span></label>
                    <p class="text-[11px] text-[#8899bb] mb-4">To finalize your consent, please type <span class="text-[#f5a623] font-semibold">{{ $persona->name }}</span>'s first name exactly as you entered it.</p>
                    <input type="text" wire:model="deceasedFirstName" class="input-premium text-center tracking-[0.3em] uppercase group-hover:border-white/20 transition-all" placeholder="FIRST NAME" required autocomplete="off">
                </div>

                <button type="submit" class="btn-pill btn-gold w-full py-4 text-[15px] disabled:opacity-20 disabled:grayscale transition-all duration-700 shadow-[0_10px_30px_rgba(245,166,35,0.3)] hover:shadow-[0_15px_40px_rgba(245,166,35,0.5)]" 
                        @if(!$nextOfKin || !$aiUnderstanding || !$accuracyDisclaimer || !$ethicsPolicy) disabled @endif>
                    <span wire:loading.remove class="flex items-center justify-center gap-2">
                        Build the Memorial
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </span>
                    <span wire:loading class="flex items-center justify-center gap-3">
                        <svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Verifying Commitment...
                    </span>
                </button>
                <p class="text-center text-[9px] text-white/30 mt-6 uppercase tracking-[0.3em] font-bold flex items-center justify-center gap-2 before:h-px before:flex-1 before:bg-white/5 after:h-px after:flex-1 after:bg-white/5">This is a legal and ethical commitment to their memory.</p>
            </div>
        </form>
    </div>
</div>
