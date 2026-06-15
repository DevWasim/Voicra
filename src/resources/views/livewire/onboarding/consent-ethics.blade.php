<div class="min-h-screen relative overflow-x-hidden">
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
        .ambient-orb {
            position: fixed; border-radius: 50%; filter: blur(140px);
            pointer-events: none; z-index: 0; animation: float-slow 25s infinite ease-in-out;
        }
        .form-section {
            background: var(--surface); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 28px;
            transition: border-color 0.4s ease, box-shadow 0.4s ease;
        }
        .form-section:hover { border-color: var(--border-hover); }
        @media (min-width: 768px) { .form-section { padding: 36px; } }
        .section-label {
            display: flex; align-items: center; gap: 10px;
            font-size: 11px; font-weight: 700; letter-spacing: 0.15em;
            text-transform: uppercase; color: var(--text-muted); margin-bottom: 20px;
        }
        .section-label .label-icon {
            width: 28px; height: 28px; border-radius: 8px;
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
        }
        .cta-pill {
            display: inline-flex; align-items: center; gap: 10px;
            padding: 16px 36px; border-radius: var(--radius-full);
            font-size: 14px; font-weight: 600; letter-spacing: 0.02em; color: #0D0D1A;
            background: linear-gradient(135deg, #6ee7b7, #34d399, #22d3ee);
            background-size: 200% 200%; border: none; cursor: pointer;
            transition: all 0.4s ease; box-shadow: 0 8px 32px rgba(52, 211, 153, 0.25);
        }
        .cta-pill:hover { transform: translateY(-2px); box-shadow: 0 12px 40px rgba(52, 211, 153, 0.35); background-position: 100% 0; }
        .cta-pill:disabled { opacity: 0.5; cursor: wait; transform: none; box-shadow: none; }
        .field-error { display: flex; align-items: center; gap: 5px; font-size: 12px; color: #f87171; margin-top: 8px; font-weight: 500; }
        
        /* ── Consent Checkboxes ── */
        .consent-row {
            display: flex; align-items: flex-start; gap: 16px; padding: 16px;
            border-radius: var(--radius-sm); border: 1px solid transparent; cursor: pointer;
            transition: all 0.3s ease;
        }
        .consent-row:hover { background: var(--surface); border-color: var(--border); }
        .consent-box {
            width: 24px; height: 24px; border-radius: 6px; border: 2px solid var(--border-hover);
            display: flex; align-items: center; justify-content: center; flex-shrink: 0;
            transition: all 0.3s ease; margin-top: 2px;
        }
        .consent-row:hover .consent-box { border-color: rgba(110, 231, 183, 0.4); }
        input[type="checkbox"]:checked + .consent-box {
            background: linear-gradient(135deg, var(--accent), var(--accent-bright));
            border-color: transparent; box-shadow: 0 4px 12px rgba(110, 231, 183, 0.3);
        }
        input[type="checkbox"]:checked + .consent-box svg { transform: scale(1); opacity: 1; }
        .consent-box svg { transform: scale(0); opacity: 0; transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1); color: #0D0D1A; }
        
        /* ── Signature Input ── */
        .signature-input {
            width: 100%; background: transparent; border: none; border-bottom: 2px solid var(--border);
            padding: 12px 8px; font-family: 'Cormorant Garamond', serif; font-size: 32px;
            font-weight: 500; font-style: italic; color: var(--text-primary); text-align: center;
            outline: none; transition: all 0.3s ease;
        }
        .signature-input:focus { border-color: var(--accent); }
        .signature-label {
            position: absolute; left: 50%; top: 50%; transform: translate(-50%, -50%);
            font-family: 'Cormorant Garamond', serif; font-size: 24px; font-style: italic;
            color: var(--text-muted); pointer-events: none; transition: all 0.3s ease; white-space: nowrap;
        }
        .signature-input:focus ~ .signature-label, .signature-input:not(:placeholder-shown) ~ .signature-label {
            top: -16px; font-family: 'Inter', sans-serif; font-style: normal; font-size: 10px; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.15em; color: var(--accent);
        }
    </style>

    <div class="ambient-orb" style="width:500px;height:500px;background:rgba(52,211,153,0.12);top:-5%;left:-8%;"></div>
    <div class="ambient-orb" style="width:400px;height:400px;background:rgba(34,211,238,0.08);bottom:10%;right:-5%;animation-delay:-7s;"></div>
    <div class="ambient-orb" style="width:350px;height:350px;background:rgba(99,102,241,0.07);top:45%;left:25%;animation-delay:-14s;"></div>

    <div class="memorial-page relative z-10 flex flex-col items-center px-4 sm:px-6 py-10 md:py-14">

        {{-- Back Link --}}
        <div class="w-full max-w-xl mb-10 flex items-center justify-between">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-white/25 hover:text-white/70 transition-colors group">
                <svg class="w-4 h-4 group-hover:-translate-x-0.5 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span class="text-xs font-medium uppercase tracking-widest hidden sm:inline">Sanctuary</span>
            </a>
            <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/20">Journey • Step 4</span>
        </div>

        <x-onboarding.steps :current="4" />

        {{-- Headline --}}
        <div class="text-center mb-10 max-w-xl">
            <h1 class="text-3xl md:text-[42px] leading-tight font-light tracking-tight text-white/90" style="font-family: 'Cormorant Garamond', serif;">
                Ethics & Consent
            </h1>
            <p class="mt-3 text-sm text-white/35 max-w-sm mx-auto leading-relaxed">
                Building a digital sanctuary requires deep respect and responsibility.
            </p>
        </div>

        @if($error)
        <div class="w-full max-w-xl mb-6 p-4 rounded-xl bg-red-500/10 border border-red-500/20 backdrop-blur-sm flex items-center gap-3">
            <svg class="w-5 h-5 text-red-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-sm font-medium text-red-100">{{ $error }}</p>
        </div>
        @endif

        <form wire:submit="submit" class="w-full max-w-xl flex flex-col gap-6">
            
            <div class="form-section">
                <div class="section-label">
                    <div class="label-icon" style="background: rgba(110, 231, 183, 0.08);">
                        <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    A Sacred Commitment
                </div>
                <p class="text-[13px] text-white/40 mb-6 leading-relaxed ml-10 -mt-3">Before we weave together the digital essence of <strong class="text-emerald-400 font-semibold">{{ $persona->name }}</strong>, please confirm these core principles of care.</p>

                <div class="flex flex-col gap-2">
                    @foreach([
                        'nextOfKin' => 'I confirm I am the legal next-of-kin or have authorized permission.',
                        'aiUnderstanding' => 'I understand Voicra is an AI memorial, intended for healing and remembrance.',
                        'accuracyDisclaimer' => 'I understand responses are based on shared data and may not always be perfect.',
                        'ethicsPolicy' => 'I have read the <a href="' . route('ethics') . '" target="_blank" class="text-emerald-400 hover:text-emerald-300 transition-colors underline decoration-white/20 hover:decoration-emerald-400">Ethics Policy</a> and agree to use this space with love.'
                    ] as $model => $label)
                    <label class="consent-row group">
                        <input type="checkbox" wire:model.live="{{ $model }}" class="hidden">
                        <div class="consent-box">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <span class="text-[13px] text-white/80 leading-relaxed group-hover:text-white transition-colors">{!! $label !!}</span>
                    </label>
                    @endforeach
                </div>

                <div class="mt-10 pt-8 border-t border-white/5 text-center">
                    <p class="text-[10px] font-bold text-white/30 uppercase tracking-widest mb-6">To finalize your consent, please type <strong class="text-emerald-400">{{ $persona->name }}</strong>'s first name exactly as you entered it.</p>
                    
                    <div class="relative max-w-xs mx-auto mb-4 mt-8">
                        <input type="text" id="deceasedFirstName" wire:model="deceasedFirstName" class="signature-input peer" placeholder=" " autocomplete="off">
                        <label for="deceasedFirstName" class="signature-label">Their First Name</label>
                    </div>
                    @error('deceasedFirstName') <div class="field-error justify-center">{{ $message }}</div> @enderror
                </div>
            </div>

            <div class="flex flex-col items-center pt-4">
                <button type="submit" class="cta-pill" 
                        @if(!$nextOfKin || !$aiUnderstanding || !$accuracyDisclaimer || !$ethicsPolicy) disabled @endif>
                    <span wire:loading.remove class="flex items-center gap-2">
                        Build the Memorial
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                    </span>
                    <span wire:loading class="flex items-center gap-2">
                        <svg class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                        Verifying Commitment...
                    </span>
                </button>
                <p class="text-[9px] text-white/20 mt-6 uppercase tracking-[0.3em] font-bold flex items-center justify-center gap-4 w-full before:h-px before:flex-1 before:bg-white/5 after:h-px after:flex-1 after:bg-white/5">
                    This is a legal and ethical commitment.
                </p>
            </div>
        </form>
    </div>
</div>
