<div class="min-h-screen relative overflow-x-hidden" wire:poll.3s="loadSamples">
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
            position: fixed;
            border-radius: 50%;
            filter: blur(140px);
            pointer-events: none;
            z-index: 0;
            animation: float-slow 25s infinite ease-in-out;
        }
        .form-section {
            background: var(--surface);
            border: 1px solid var(--border);
            border-radius: var(--radius);
            padding: 28px;
            transition: border-color 0.4s ease, box-shadow 0.4s ease;
        }
        .form-section:hover { border-color: var(--border-hover); }
        @media (min-width: 768px) { .form-section { padding: 36px; } }
        .section-label {
            display: flex; align-items: center; gap: 10px;
            font-size: 11px; font-weight: 700; letter-spacing: 0.15em;
            text-transform: uppercase; color: var(--text-muted);
            margin-bottom: 20px;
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
        .cta-pill:hover {
            transform: translateY(-2px); box-shadow: 0 12px 40px rgba(52, 211, 153, 0.35); background-position: 100% 0;
        }
        .cta-pill:disabled { opacity: 0.5; cursor: wait; transform: none; }
        .field-error {
            display: flex; align-items: center; gap: 5px;
            font-size: 12px; color: #f87171; margin-top: 8px; font-weight: 500;
        }
        
        /* Dropzone */
        .dropzone-area {
            border: 2px dashed var(--border); border-radius: var(--radius);
            background: rgba(0,0,0,0.15); transition: all 0.4s ease; cursor: pointer;
        }
        .dropzone-area:hover, .dropzone-area.dragging {
            border-color: rgba(110, 231, 183, 0.4); background: var(--accent-dim);
        }
        .dropzone-icon {
            width: 72px; height: 72px; border-radius: 50%;
            background: var(--surface); border: 1px solid var(--border);
            display: flex; align-items: center; justify-content: center; transition: all 0.4s ease;
        }
        .dropzone-area:hover .dropzone-icon, .dropzone-area.dragging .dropzone-icon {
            border-color: rgba(110, 231, 183, 0.3); transform: scale(1.05); box-shadow: 0 0 30px rgba(110, 231, 183, 0.15);
        }
        .dropzone-area:hover .dropzone-icon svg, .dropzone-area.dragging .dropzone-icon svg { color: var(--accent); }
        .progress-track { height: 6px; background: var(--surface-hover); border-radius: 4px; overflow: hidden; }
        .progress-fill { height: 100%; background: linear-gradient(90deg, var(--accent), var(--accent-bright)); transition: width 0.3s ease; }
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
            <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-white/20">Journey • Step 2</span>
        </div>

        <x-onboarding.steps :current="2" />

        {{-- Headline --}}
        <div class="text-center mb-10 max-w-xl">
            <h1 class="text-3xl md:text-[42px] leading-tight font-light tracking-tight text-white/90" style="font-family: 'Cormorant Garamond', serif;">
                Their Voice
            </h1>
            <p class="mt-3 text-sm text-white/35 max-w-sm mx-auto leading-relaxed">
                Share the sound of their laughter, their stories, and their unique essence.
            </p>
        </div>

        <div class="w-full max-w-2xl flex flex-col gap-6">
            
            <div class="form-section text-center">
                <p class="text-[13px] text-white/40 mb-8 max-w-md mx-auto leading-relaxed">Upload voice notes, videos, or recordings of <strong class="text-emerald-400 font-semibold">{{ $persona->name }}</strong>. We recommend 3–10 minutes of clear audio for the most faithful recreation.</p>

                <div wire:ignore class="mb-8">
                    <div class="relative group"
                         x-data="{
                             dragging: false,
                             uploading: false,
                             progress: 0,
                             triggerUpload() { document.getElementById('audio-upload').click(); }
                         }"
                         x-on:livewire-upload-start="uploading = true"
                         x-on:livewire-upload-finish="uploading = false; progress = 0"
                         x-on:livewire-upload-cancel="uploading = false; progress = 0"
                         x-on:livewire-upload-error="uploading = false; progress = 0"
                         x-on:livewire-upload-progress="progress = $event.detail.progress">

                        <input type="file" wire:model="audioFiles" multiple accept=".mp3,.m4a,.wav,.ogg,.opus,.webm" class="sr-only" id="audio-upload">

                        <label for="audio-upload"
                               x-on:dragover.prevent="dragging = true"
                               x-on:dragleave.prevent="dragging = false"
                               x-on:drop.prevent="
                                   dragging = false;
                                   const input = document.getElementById('audio-upload');
                                   const dt = new DataTransfer();
                                   for (const f of $event.dataTransfer.files) { dt.items.add(f); }
                                   input.files = dt.files;
                                   input.dispatchEvent(new Event('change', { bubbles: true }));
                               "
                               class="dropzone-area flex flex-col items-center justify-center p-12 w-full"
                               :class="dragging ? 'dragging' : ''">
                            
                            <div class="dropzone-icon mb-6">
                                <svg class="w-8 h-8 text-white/20 transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            </div>

                            <h4 class="text-base font-bold text-white/90 mb-2 transition-colors">Drop Recordings Here</h4>
                            <p class="text-xs text-white/30 mb-4">or <span class="text-emerald-400">browse your device</span></p>
                            <span class="px-3 py-1 bg-black/20 rounded border border-white/5 text-[9px] font-bold tracking-widest text-white/20 uppercase">MP3, M4A, WAV, OGG (Max 500MB)</span>
                        </label>

                        <div x-show="uploading" x-cloak class="mt-6 p-4 rounded-xl bg-white/[0.02] border border-white/5">
                            <div class="flex justify-between text-xs mb-2">
                                <span class="text-emerald-400 font-medium flex items-center gap-2">
                                    <svg class="w-3 h-3 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                    Uploading...
                                </span>
                                <span class="text-white/60" x-text="progress + '%'"></span>
                            </div>
                            <div class="progress-track"><div class="progress-fill" :style="'width: ' + progress + '%'"></div></div>
                        </div>
                    </div>
                </div>

                @error('audioFiles') <div class="field-error justify-center mb-4">{{ $message }}</div> @enderror
                @error('audioFiles.*') <div class="field-error justify-center mb-4">{{ $message }}</div> @enderror

                @if(count($audioFiles) > 0)
                <div class="flex justify-center">
                    <button wire:click="uploadAudio" class="cta-pill" wire:loading.attr="disabled">
                        <span wire:loading.remove class="flex items-center gap-2">Upload {{ count($audioFiles) }} Recording(s) <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg></span>
                        <span wire:loading class="flex items-center gap-2"><svg class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg> Processing Essence...</span>
                    </button>
                </div>
                @endif
            </div>

            @if(count($samples) > 0)
            <div class="form-section">
                <div class="section-label">
                    <div class="label-icon" style="background: rgba(52,211,153,0.08);">
                        <svg class="w-3.5 h-3.5 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"/></svg>
                    </div>
                    Preserved Recordings
                </div>
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                    @foreach($samples as $sample)
                    <div class="flex items-center gap-4 p-4 rounded-xl border border-white/5 bg-white/[0.02] hover:border-white/10 transition-colors">
                        <div class="w-10 h-10 rounded-full bg-black/20 flex items-center justify-center flex-shrink-0">
                            <svg class="w-4 h-4 text-emerald-400/50" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/></svg>
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="flex items-center justify-between gap-2 mb-1">
                                <h4 class="text-[13px] font-medium text-white/90 truncate">{{ $sample['original_filename'] }}</h4>
                                @if($sample['duration_seconds'])
                                <span class="text-[10px] text-white/20">{{ gmdate('i:s', $sample['duration_seconds']) }}</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-2">
                                @if($sample['status'] === 'pending')
                                    <span class="flex items-center gap-1.5 text-[9px] font-bold text-white/40 uppercase tracking-widest animate-pulse"><div class="w-1 h-1 rounded-full bg-white/40"></div> Transcribing</span>
                                @elseif($sample['status'] === 'transcribed')
                                    <span class="flex items-center gap-1.5 text-[9px] font-bold text-emerald-400 uppercase tracking-widest"><div class="w-1 h-1 rounded-full bg-emerald-400"></div> Preserved</span>
                                    @if($sample['whisper_confidence'])
                                    <div class="flex-1 max-w-[60px] h-1 bg-white/10 rounded-full overflow-hidden ml-2">
                                        <div class="h-full bg-emerald-400" style="width: {{ $sample['whisper_confidence'] * 100 }}%"></div>
                                    </div>
                                    @endif
                                @elseif($sample['status'] === 'failed')
                                    <span class="flex items-center gap-1.5 text-[9px] font-bold text-red-400 uppercase tracking-widest"><div class="w-1 h-1 rounded-full bg-red-400"></div> {{ $sample['quality_score'] ?? 'Failed' }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                    @endforeach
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
                    Continue Journey
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                </button>
            </div>
        </div>
    </div>
</div>
