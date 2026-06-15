<div class="min-h-screen relative overflow-x-hidden" wire:poll.3s="checkProgress">
    <style>
        .memorial-page {
            --accent: #6ee7b7;
            --accent-bright: #34d399;
            --accent-dim: rgba(110, 231, 183, 0.08);
            --surface: rgba(255,255,255, 0.03);
            --surface-hover: rgba(255,255,255, 0.06);
            --border: rgba(255,255,255, 0.07);
            --border-hover: rgba(255,255,255, 0.15);
            --text-primary: #f0f4ff;
            --text-secondary: rgba(255,255,255, 0.55);
            --text-muted: rgba(255,255,255, 0.3);
            --radius: 16px;
            --radius-sm: 12px;
            --radius-full: 9999px;
            font-family: 'Inter', 'Plus Jakarta Sans', sans-serif;
        }
        @keyframes float-slow {
            0%, 100% { transform: translate(0, 0) scale(1); }
            25% { transform: translate(40px, -30px) scale(1.03); }
            50% { transform: translate(-20px, 20px) scale(0.97); }
            75% { transform: translate(30px, 10px) scale(1.02); }
        }
        @keyframes breathe {
            0%, 100% { box-shadow: 0 0 30px rgba(110, 231, 183, 0.15), inset 0 0 20px rgba(110, 231, 183, 0.05); border-color: rgba(110, 231, 183, 0.3); }
            50% { box-shadow: 0 0 60px rgba(110, 231, 183, 0.3), inset 0 0 40px rgba(110, 231, 183, 0.15); border-color: rgba(110, 231, 183, 0.6); transform: scale(1.02); }
        }
        .ambient-orb {
            position: fixed; border-radius: 50%; filter: blur(140px);
            pointer-events: none; z-index: 0; animation: float-slow 25s infinite ease-in-out;
            transition: all 2s ease;
        }
        .form-section {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 28px;
            transition: border-color 0.4s ease, box-shadow 0.4s ease;
        }
        @media (min-width: 768px) { .form-section { padding: 36px; } }
        .cta-pill {
            display: inline-flex; align-items: center; gap: 10px;
            padding: 16px 36px; border-radius: var(--radius-full);
            font-size: 14px; font-weight: 600; letter-spacing: 0.02em; color: #0D0D1A;
            background: linear-gradient(135deg, #6ee7b7, #34d399, #22d3ee);
            background-size: 200% 200%; border: none; cursor: pointer;
            transition: all 0.4s ease; box-shadow: 0 8px 32px rgba(52, 211, 153, 0.25);
        }
        .cta-pill:hover { transform: translateY(-2px); box-shadow: 0 12px 40px rgba(52, 211, 153, 0.35); background-position: 100% 0; }
        
        /* ── Steps ── */
        .processing-step {
            display: flex; align-items: center; gap: 16px; padding: 16px; border-radius: var(--radius-sm);
            transition: all 0.5s ease; border: 1px solid transparent; background: transparent;
        }
        .processing-step.active {
            background: var(--surface-hover); border-color: var(--border-hover); box-shadow: 0 4px 20px rgba(0,0,0,0.1);
        }
        .step-icon {
            width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-weight: 700; font-size: 13px; flex-shrink: 0; transition: all 0.5s ease;
        }
        .processing-step.active .step-icon {
            background: var(--surface); border: 2px solid var(--accent); color: var(--accent);
            box-shadow: inset 0 0 10px rgba(110, 231, 183, 0.2);
        }
        .processing-step.complete .step-icon {
            background: linear-gradient(135deg, var(--accent), var(--accent-bright)); color: #0D0D1A;
            box-shadow: 0 0 15px rgba(110, 231, 183, 0.3); border: none;
        }
        .processing-step.pending .step-icon {
            background: var(--surface); border: 1px solid var(--border); color: var(--text-muted);
        }
        .processing-step.failed .step-icon {
            background: rgba(248, 113, 113, 0.1); border: 1px solid rgba(248, 113, 113, 0.3); color: #f87171;
        }
    </style>

    <div class="ambient-orb" style="width:500px;height:500px;background:rgba(52,211,153,0.12);top:-5%;left:-8%;" :class="{'bg-emerald-400/20 scale-150': $wire.isReady}"></div>
    <div class="ambient-orb" style="width:400px;height:400px;background:rgba(34,211,238,0.08);bottom:10%;right:-5%;animation-delay:-7s;" :class="{'bg-cyan-400/20 scale-150': $wire.isReady}"></div>
    <div class="ambient-orb" style="width:350px;height:350px;background:rgba(99,102,241,0.07);top:45%;left:25%;animation-delay:-14s;" :class="{'opacity-0': $wire.isReady}"></div>

    <div class="memorial-page relative z-10 flex flex-col items-center px-4 sm:px-6 py-10 md:py-14">

        {{-- ── PROCESSING STATE ── --}}
        <div x-show="!$wire.isReady" x-transition:leave="opacity-0 scale-95" class="w-full max-w-xl flex flex-col items-center" style="position: absolute; top: 40px; left: 50%; transform: translateX(-50%);">
            
            {{-- Header --}}
            <div class="text-center mb-10 w-full">
                <x-onboarding.steps :current="5" />
                <div class="mb-8 flex items-center justify-center">
                    <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/20">Journey • Step 5</span>
                </div>
                <h1 class="text-3xl md:text-[42px] leading-tight font-light tracking-tight text-white/90" style="font-family: 'Cormorant Garamond', serif;">
                    Weaving the Essence
                </h1>
                <p class="mt-3 text-sm text-white/35 max-w-sm mx-auto leading-relaxed">
                    Please stay with us as we carefully assemble the digital sanctuary.
                </p>
            </div>

            {{-- Avatar Breathe --}}
            <div class="relative mb-12">
                <div class="w-32 h-32 rounded-full overflow-hidden border-2 border-emerald-400/30 shadow-[0_20px_50px_rgba(0,0,0,0.5)] animate-breathe relative z-10 flex items-center justify-center bg-[#080c18]">
                    @if($persona->profile_photo_path)
                    <img src="@voicraUrl($persona->profile_photo_path)" class="w-full h-full object-cover" alt="{{ $persona->name }}">
                    @else
                    <span class="text-5xl font-display font-medium text-transparent bg-clip-text bg-gradient-to-br from-emerald-300 to-cyan-300 drop-shadow-lg" style="font-family: 'Cormorant Garamond', serif; font-style: italic;">
                        {{ substr($persona->name, 0, 1) }}
                    </span>
                    @endif
                </div>
                <div class="absolute inset-0 bg-emerald-400/10 blur-[40px] rounded-full scale-[1.5] animate-[pulse_3s_ease-in-out_infinite] -z-10"></div>
            </div>

            {{-- Live progress bar with ETA --}}
            <div class="w-full form-section p-5 sm:p-6 mb-6">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-sm font-bold {{ $hasFailed ? 'text-red-300/90' : 'text-white/90' }} truncate pr-3">{{ $stageLabel }}</span>
                    <span class="text-sm font-bold tabular-nums {{ $hasFailed ? 'text-red-300/90' : 'text-emerald-300' }}">{{ $percent }}%</span>
                </div>
                <div class="w-full h-2.5 rounded-full overflow-hidden" style="background: rgba(255,255,255,0.07);" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $percent }}">
                    <div class="h-full rounded-full transition-[width] duration-700 ease-out"
                         style="width: {{ $percent }}%; background: {{ $hasFailed ? 'linear-gradient(90deg,#f87171,#fb7185)' : 'linear-gradient(90deg,#6ee7b7,#34d399,#22d3ee)' }};"></div>
                </div>
                <div class="flex items-center justify-between mt-3">
                    <span class="text-[10px] uppercase tracking-widest font-semibold text-white/30">Transcription: {{ \Illuminate\Support\Str::ucfirst(app(\App\Services\TranscriptionManager::class)->driver()) }}</span>
                    @if($this->etaLabel)
                        <span class="text-[10px] uppercase tracking-widest font-semibold {{ $hasFailed ? 'text-red-300/70' : 'text-white/40' }}">{{ $this->etaLabel }}</span>
                    @endif
                </div>
            </div>

            {{-- Steps --}}
            <div class="w-full form-section p-4 sm:p-6 mb-8 flex flex-col gap-2">
                @foreach($progress as $key => $step)
                <div class="processing-step {{ $step['status'] }}">
                    <div class="step-icon">
                        @if($step['status'] === 'complete')
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        @elseif($step['status'] === 'processing')
                            <svg class="w-4 h-4 animate-spin absolute" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        @elseif($step['status'] === 'skipped')
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 12H6"/></svg>
                        @elseif($step['status'] === 'failed')
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                        @else
                            {{ $loop->iteration }}
                        @endif
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-4 mb-1">
                            <h3 class="text-sm font-bold truncate {{ $step['status'] === 'processing' || $step['status'] === 'complete' ? 'text-white/90' : 'text-white/40' }}">{{ $step['label'] }}</h3>
                        </div>
                        <p class="text-[10px] uppercase tracking-widest font-semibold {{ $step['status'] === 'processing' || $step['status'] === 'complete' ? 'text-white/40' : 'text-white/20' }}">{{ $step['detail'] }}</p>
                    </div>
                </div>
                @endforeach
            </div>

            {{-- ── Live voice-clone progress bar + ETA ── --}}
            @if($clonePercent > 0 && $clonePercent < 100 && !$isReady)
            <div class="w-full form-section p-5 sm:p-6 mb-8">
                <div class="flex items-center justify-between mb-3">
                    <span class="text-[11px] font-bold uppercase tracking-[0.15em] text-emerald-300/80">{{ $cloneLabel }}</span>
                    <span class="text-sm font-bold text-white/90 tabular-nums">{{ $clonePercent }}%</span>
                </div>
                <div class="w-full h-2.5 rounded-full bg-white/10 overflow-hidden">
                    <div class="h-full rounded-full bg-gradient-to-r from-emerald-400 to-cyan-400 transition-all duration-700 ease-out shadow-[0_0_12px_rgba(52,211,153,0.5)]"
                         style="width: {{ $clonePercent }}%"></div>
                </div>
                @if($cloneEtaHuman)
                <p class="mt-3 text-center text-[10px] uppercase tracking-[0.2em] font-bold text-white/35">{{ $cloneEtaHuman }}</p>
                @endif
            </div>
            @endif

            <p class="text-center text-[9px] text-white/20 uppercase tracking-[0.3em] font-bold animate-pulse">
                @if($hasFailed)
                    Something needs your attention above
                @else
                    This usually takes under a minute — you can stay on this page
                @endif
            </p>
        </div>

        {{-- ── READY STATE ── --}}
        <div x-show="$wire.isReady" x-transition:enter="opacity-0 scale-105 transition-all duration-1000 delay-500" x-transition:enter-start="opacity-0 scale-105" x-transition:enter-end="opacity-100 scale-100" style="display: none;" class="w-full max-w-xl flex flex-col items-center text-center mt-20">
            
            <div class="relative mb-12">
                <div class="w-24 h-24 rounded-full bg-gradient-to-br from-emerald-400 to-cyan-400 flex items-center justify-center shadow-[0_0_60px_rgba(52,211,153,0.4)] relative z-10 border-4 border-[#080c18]">
                    <svg class="w-10 h-10 text-[#080c18]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                </div>
                <div class="absolute inset-0 rounded-full border-2 border-emerald-400 animate-[ping_3s_ease-out_infinite] mix-blend-screen opacity-50"></div>
            </div>
            
            <h2 class="text-4xl md:text-5xl font-display font-light text-white/90 mb-6 drop-shadow-2xl" style="font-family: 'Cormorant Garamond', serif;">
                <span class="text-emerald-400 font-medium italic">{{ $persona->name }}'s</span> essence is ready.
            </h2>
            
            <p class="text-white/40 font-serif italic text-lg max-w-sm mx-auto mb-16 leading-relaxed">The sanctuary has been woven together. You can now begin your first conversation.</p>
            
            <button wire:click="startConversation" class="cta-pill">
                Enter the Sanctuary
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
        </div>
    </div>
</div>
