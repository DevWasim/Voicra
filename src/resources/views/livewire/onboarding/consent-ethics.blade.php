<div class="max-w-2xl mx-auto fade-enter">
    <div class="mb-8">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-white/30 hover:text-[#D6B57A] uppercase tracking-[0.15em] transition-colors mb-6">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Back to Sanctuary
        </a>
        <p class="text-[#D6B57A] text-sm font-semibold uppercase tracking-[0.15em] mb-2">Step 4 of 5</p>
        <h1 class="text-3xl font-display font-bold text-[#F8F5F2] mb-1">Ethics & Consent</h1>
        <p class="text-[#B8C0CC]">Building a digital sanctuary requires deep respect and responsibility.</p>
    </div>

    <div class="card-premium">
        <!-- Step Progress -->
        <div class="flex items-center justify-between mb-12 px-4">
            @foreach([1, 2, 3, 4, 5] as $step)
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full flex items-center justify-center text-xs font-bold transition-all duration-500 
                    {{ $step < 4 ? 'bg-[#D6B57A]/20 text-[#D6B57A] border border-[#D6B57A]/50' : ($step === 4 ? 'bg-[#D6B57A] text-[#0F172A] shadow-[0_0_15px_rgba(214,181,122,0.4)]' : 'bg-white/5 text-white/30 border border-white/10') }}">
                    @if($step < 4) ✓ @else {{ $step }} @endif
                </div>
                @if(!$loop->last)
                <div class="w-12 h-px bg-white/10 mx-2"></div>
                @endif
            </div>
            @endforeach
        </div>

        <div class="text-center mb-10">
            <h1 class="text-3xl font-display font-bold text-[#F8F5F2] mb-3">A sacred commitment</h1>
            <p class="text-[#B8C0CC]">Before we weave together the digital essence of {{ $persona->name }}, please confirm these core principles of care.</p>
        </div>

        @if($error)
        <div class="mb-8 p-4 rounded-xl bg-[#EF4444]/10 border border-[#EF4444]/20 text-[#EF4444] text-xs">
            ✗ {{ $error }}
        </div>
        @endif

        <form wire:submit="submit" class="space-y-6">
            <div class="space-y-3">
                @foreach([
                    'nextOfKin' => 'I confirm I am the legal next-of-kin or have authorized permission.',
                    'aiUnderstanding' => 'I understand Voicra is an AI memorial, intended for healing and remembrance.',
                    'accuracyDisclaimer' => 'I understand responses are based on shared data and may not always be perfect.',
                    'ethicsPolicy' => 'I have read the <a href="' . route('ethics') . '" target="_blank" class="text-[#D6B57A] underline">Ethics Policy</a> and agree to use this space with love.'
                ] as $model => $label)
                <label class="flex items-start gap-4 p-5 rounded-2xl bg-white/[0.02] border border-white/5 hover:border-[#D6B57A]/30 transition-all cursor-pointer group">
                    <div class="relative flex items-center h-6">
                        <input type="checkbox" wire:model.live="{{ $model }}" class="peer hidden">
                        <div class="w-5 h-5 rounded border-2 border-white/10 peer-checked:bg-[#D6B57A] peer-checked:border-[#D6B57A] transition-all flex items-center justify-center">
                            <svg class="w-3 h-3 text-[#0F172A] scale-0 peer-checked:scale-100 transition-transform" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                        </div>
                    </div>
                    <span class="text-sm text-[#F8F5F2] font-medium leading-relaxed">{!! $label !!}</span>
                </label>
                @endforeach
            </div>

            <div class="pt-8 border-t border-white/5">
                <div class="form-group mb-8">
                    <label class="label-premium">Confirming the name</label>
                    <p class="text-xs text-[#B8C0CC] mb-4">To finalize your consent, please type {{ $persona->name }}'s first name exactly as you entered it.</p>
                    <input type="text" wire:model="deceasedFirstName" class="input-premium text-center tracking-widest uppercase" placeholder="FIRST NAME" required autocomplete="off">
                </div>

                <button type="submit" class="btn-pill btn-gold w-full py-4 text-sm disabled:opacity-20 transition-all duration-700" 
                        @if(!$nextOfKin || !$aiUnderstanding || !$accuracyDisclaimer || !$ethicsPolicy) disabled @endif>
                    <span wire:loading.remove>Build the Memorial</span>
                    <span wire:loading class="flex items-center justify-center gap-2">
                        <svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Verifying Commitment...
                    </span>
                </button>
                <p class="text-center text-[10px] text-white/10 mt-4 uppercase tracking-[0.3em]">This is a legal and ethical commitment to their memory.</p>
            </div>
        </form>
    </div>
</div>
