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
        .cta-pill:disabled { opacity: 0.5; cursor: wait; transform: none; }
        .field-error { display: flex; align-items: center; gap: 5px; font-size: 12px; color: #f87171; margin-top: 8px; font-weight: 500; }
        
        /* ── Import Card ── */
        .import-card {
            border: 1px solid var(--border); border-radius: var(--radius-sm);
            background: rgba(0,0,0,0.15); padding: 20px;
            transition: all 0.3s ease; display: flex; flex-direction: column; height: 100%;
        }
        .import-card:hover { border-color: rgba(255,255,255,0.15); background: var(--surface-hover); }
        .import-card .icon-box {
            width: 44px; height: 44px; border-radius: 12px;
            display: flex; align-items: center; justify-content: center; margin-bottom: 16px;
        }
        .import-card.whatsapp:hover { border-color: rgba(37, 211, 102, 0.4); box-shadow: 0 10px 30px rgba(37,211,102,0.05); }
        .import-card.messenger:hover { border-color: rgba(0, 178, 255, 0.4); box-shadow: 0 10px 30px rgba(0,178,255,0.05); }
        
        .upload-area {
            border: 2px dashed rgba(255,255,255,0.1); border-radius: 12px;
            padding: 16px; text-align: center; cursor: pointer; transition: all 0.3s ease; margin-top: auto;
        }
        .import-card.whatsapp .upload-area:hover, .import-card.whatsapp .upload-area.has-file { border-color: rgba(37, 211, 102, 0.5); background: rgba(37, 211, 102, 0.05); }
        .import-card.messenger .upload-area:hover, .import-card.messenger .upload-area.has-file { border-color: rgba(0, 178, 255, 0.5); background: rgba(0, 178, 255, 0.05); }
        
        .upload-btn {
            width: 100%; padding: 12px; border-radius: 8px; font-weight: 700; font-size: 11px;
            text-transform: uppercase; letter-spacing: 0.1em; color: black; border: none; margin-top: 12px;
            transition: all 0.3s ease; display: flex; justify-content: center; align-items: center; gap: 8px;
        }
        .import-card.whatsapp .upload-btn { background: #25D366; }
        .import-card.whatsapp .upload-btn:hover { background: #21bd5c; transform: translateY(-1px); box-shadow: 0 8px 20px rgba(37,211,102,0.2); }
        .import-card.messenger .upload-btn { background: #00B2FF; }
        .import-card.messenger .upload-btn:hover { background: #00a0e6; transform: translateY(-1px); box-shadow: 0 8px 20px rgba(0,178,255,0.2); }

        /* ── Textarea ── */
        .memory-textarea {
            width: 100%; min-height: 240px; background: rgba(0,0,0,0.15); border: 1px solid var(--border);
            border-radius: var(--radius); padding: 24px; font-family: 'Cormorant Garamond', serif;
            font-size: 22px; font-style: italic; color: var(--text-primary); outline: none;
            transition: all 0.3s ease; resize: vertical; line-height: 1.6;
        }
        .memory-textarea::placeholder { color: transparent; }
        .memory-textarea:focus { border-color: rgba(110, 231, 183, 0.4); background: rgba(0,0,0,0.25); }
        
        .floating-label-textarea {
            position: absolute; left: 24px; top: 24px; font-family: 'Cormorant Garamond', serif;
            font-size: 22px; font-style: italic; color: var(--text-muted); pointer-events: none;
            transition: all 0.3s ease;
        }
        .memory-textarea:focus + .floating-label-textarea,
        .memory-textarea:not(:placeholder-shown) + .floating-label-textarea {
            transform: translateY(-40px) translateX(-10px) scale(0.6);
            font-family: 'Inter', sans-serif; font-style: normal; font-weight: 700;
            text-transform: uppercase; letter-spacing: 0.15em; color: var(--accent);
        }
    </style>

    <div class="ambient-orb" style="width:500px;height:500px;background:rgba(52,211,153,0.12);top:-5%;left:-8%;"></div>
    <div class="ambient-orb" style="width:400px;height:400px;background:rgba(34,211,238,0.08);bottom:10%;right:-5%;animation-delay:-7s;"></div>
    <div class="ambient-orb" style="width:350px;height:350px;background:rgba(99,102,241,0.07);top:45%;left:25%;animation-delay:-14s;"></div>

    <div class="memorial-page relative z-10 flex flex-col items-center px-4 sm:px-6 py-10 md:py-14">

        {{-- Back Link --}}
        <div class="w-full max-w-2xl mb-10 flex items-center justify-between">
            <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-white/25 hover:text-white/70 transition-colors group">
                <svg class="w-4 h-4 group-hover:-translate-x-0.5 transition-transform" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                <span class="text-xs font-medium uppercase tracking-widest hidden sm:inline">Sanctuary</span>
            </a>
            <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/20">Journey • Step 3</span>
        </div>

        <x-onboarding.steps :current="3" />

        {{-- Headline --}}
        <div class="text-center mb-10 max-w-xl">
            <h1 class="text-3xl md:text-[42px] leading-tight font-light tracking-tight text-white/90" style="font-family: 'Cormorant Garamond', serif;">
                Their Words
            </h1>
            <p class="mt-3 text-sm text-white/35 max-w-sm mx-auto leading-relaxed">
                Upload messages and memories to help Voicra understand their unique way of speaking and being.
            </p>
        </div>

        @if($importStatus)
        <div class="w-full max-w-2xl mb-6 p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 backdrop-blur-sm flex items-center gap-3">
            <svg class="w-5 h-5 text-emerald-400 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            <p class="text-sm font-medium text-emerald-100">{{ $importStatus }}</p>
        </div>
        @endif

        <div class="w-full max-w-2xl flex flex-col gap-6">
            
            {{-- Import Section --}}
            <div class="form-section">
                <div class="section-label">
                    <div class="label-icon" style="background: rgba(37, 211, 102, 0.08);">
                        <svg class="w-3.5 h-3.5" style="color: #25D366;" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                    </div>
                    Import Digital Conversations
                </div>
                <p class="text-[13px] text-white/40 mb-6 leading-relaxed">Feed the essence by providing exported chat logs. The more context, the more authentic the recreation.</p>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    {{-- WhatsApp Card --}}
                    <div class="import-card whatsapp">
                        <div class="icon-box" style="background: rgba(37, 211, 102, 0.1); border: 1px solid rgba(37, 211, 102, 0.2);">
                            <svg class="w-5 h-5" style="color: #25D366;" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 00-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                        </div>
                        <h4 class="text-sm font-bold text-white/90 mb-1">WhatsApp Export</h4>
                        <p class="text-[11px] text-white/35 mb-4">Export chat logs without media (.txt or .zip).</p>
                        
                        <input type="file" wire:model="whatsappFile" accept=".txt,.zip,.json" id="wa-file" class="hidden">
                        <label for="wa-file" class="upload-area {{ $whatsappFile ? 'has-file' : '' }}">
                            <span class="text-[10px] font-bold uppercase tracking-widest block {{ $whatsappFile ? 'text-[#25D366]' : 'text-white/30' }}">
                                {{ $whatsappFile ? $whatsappFile->getClientOriginalName() : 'Choose .txt file' }}
                            </span>
                        </label>
                        @if($whatsappFile)
                        <button wire:click="uploadWhatsApp" class="upload-btn" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="uploadWhatsApp">Import Messages</span>
                            <span wire:loading wire:target="uploadWhatsApp" class="flex items-center gap-2"><svg class="w-3 h-3 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg> Processing</span>
                        </button>
                        @endif
                        @error('whatsappFile') <div class="field-error mt-2 justify-center text-[10px]">{{ $message }}</div> @enderror
                    </div>

                    {{-- Messenger Card --}}
                    <div class="import-card messenger">
                        <div class="icon-box" style="background: rgba(0, 178, 255, 0.1); border: 1px solid rgba(0, 178, 255, 0.2);">
                            <svg class="w-5 h-5" style="color: #00B2FF;" fill="currentColor" viewBox="0 0 24 24"><path d="M12 0C5.373 0 0 4.974 0 11.111c0 3.498 1.744 6.614 4.469 8.654V24l4.088-2.242c1.092.3 2.246.464 3.443.464 6.627 0 12-4.974 12-11.111C24 4.974 18.627 0 12 0zm1.191 14.963l-3.055-3.259-5.95 3.259 6.568-6.963 3.13 3.259 5.872-3.259-6.565 6.963z"/></svg>
                        </div>
                        <h4 class="text-sm font-bold text-white/90 mb-1">Messenger JSON</h4>
                        <p class="text-[11px] text-white/35 mb-4">Download your Facebook data as JSON.</p>
                        
                        <input type="file" wire:model="messengerFile" accept=".json" id="msg-file" class="hidden">
                        <label for="msg-file" class="upload-area {{ $messengerFile ? 'has-file' : '' }}">
                            <span class="text-[10px] font-bold uppercase tracking-widest block {{ $messengerFile ? 'text-[#00B2FF]' : 'text-white/30' }}">
                                {{ $messengerFile ? $messengerFile->getClientOriginalName() : 'Choose .json file' }}
                            </span>
                        </label>
                        @if($messengerFile)
                        <button wire:click="uploadMessenger" class="upload-btn" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="uploadMessenger">Import Messages</span>
                            <span wire:loading wire:target="uploadMessenger" class="flex items-center gap-2"><svg class="w-3 h-3 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg> Processing</span>
                        </button>
                        @endif
                        @error('messengerFile') <div class="field-error mt-2 justify-center text-[10px]">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>

            {{-- Manual Memories Section --}}
            <div class="form-section">
                <div class="section-label">
                    <div class="label-icon" style="background: rgba(110, 231, 183, 0.08);">
                        <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    Imprint Personal Memories
                </div>
                <p class="text-[13px] text-white/40 mb-6 leading-relaxed">Share anything you remember: their favorite phrases, how they greeted you, advice they gave, or stories they loved to tell.</p>
                
                <div class="relative mt-2">
                    <textarea 
                        id="manualMemories"
                        wire:model.live="manualMemories" 
                        class="memory-textarea" 
                        placeholder=" "></textarea>
                    
                    <label for="manualMemories" class="floating-label-textarea">
                        "It was a warm Sunday afternoon when..."
                    </label>

                    @error('manualMemories') <div class="field-error mt-2">{{ $message }}</div> @enderror
                    
                    <div class="absolute bottom-4 right-4 transition-all duration-300" :class="strlen($wire.manualMemories) >= 10 ? 'opacity-100' : 'opacity-0 pointer-events-none'">
                        <button wire:click="saveManualMemories" class="px-5 py-2.5 rounded-lg bg-emerald-400/10 hover:bg-emerald-400/20 text-emerald-400 font-bold text-[10px] uppercase tracking-widest border border-emerald-400/30 hover:border-emerald-400/50 transition-colors flex items-center gap-2" wire:loading.attr="disabled">
                            <span wire:loading.remove wire:target="saveManualMemories" class="flex items-center gap-1.5">Save Memory <svg class="w-3 h-3" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg></span>
                            <span wire:loading wire:target="saveManualMemories" class="flex items-center gap-1.5"><svg class="w-3 h-3 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg> Saving...</span>
                        </button>
                    </div>
                </div>
            </div>

            @if($chunksCreated > 0)
            <div class="p-5 rounded-xl border border-emerald-400/20 bg-emerald-400/5 flex items-center gap-4">
                <div class="w-10 h-10 rounded-full bg-emerald-400/10 flex items-center justify-center text-lg text-emerald-400">✨</div>
                <div>
                    <p class="text-sm font-bold text-emerald-50">{{ $chunksCreated }} memory chunks embedded</p>
                    <p class="text-[10px] text-emerald-400/60 uppercase tracking-widest font-semibold mt-0.5">Their digital essence is growing stronger.</p>
                </div>
            </div>
            @endif

            {{-- Nav --}}
            <div class="flex flex-col-reverse sm:flex-row items-center justify-between gap-6 pt-6">
                <button wire:click="skip" class="text-[11px] font-bold text-white/20 hover:text-white/60 uppercase tracking-widest transition-colors" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="skip">Skip for now</span>
                    <span wire:loading wire:target="skip" class="flex items-center gap-2"><svg class="w-3.5 h-3.5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg> Skipping...</span>
                </button>
                <button wire:click="next" class="cta-pill" style="padding: 14px 28px;">
                    Continue to Ethics
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </button>
            </div>
        </div>
    </div>
</div>
