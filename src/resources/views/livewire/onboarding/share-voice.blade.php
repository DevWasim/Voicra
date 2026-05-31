<div class="max-w-3xl mx-auto fade-enter relative" wire:poll.3s="loadSamples">
    <!-- Ambient Background Glow -->
    <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-[120%] h-[120%] bg-gradient-to-br from-[#D6B57A]/5 via-[#D6B57A]/[0.02] to-transparent rounded-full blur-[100px] pointer-events-none -z-10"></div>

    <div class="mb-10 relative z-10">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-white/40 hover:text-[#D6B57A] uppercase tracking-[0.2em] transition-all duration-300 mb-8 group">
            <span class="w-8 h-8 rounded-full bg-white/5 border border-white/10 flex items-center justify-center group-hover:bg-[#D6B57A]/10 group-hover:border-[#D6B57A]/30 transition-all">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15 19l-7-7 7-7"/></svg>
            </span>
            Back to Sanctuary
        </a>
        <div class="flex items-center gap-4 mb-4">
            <span class="px-3 py-1 rounded-full bg-[#D6B57A]/10 border border-[#D6B57A]/20 text-[#D6B57A] text-[10px] font-bold uppercase tracking-widest shadow-[0_0_15px_rgba(214,181,122,0.15)]">Step 2 of 5</span>
            <div class="h-px flex-1 bg-gradient-to-r from-[#D6B57A]/30 to-transparent"></div>
        </div>
        <h1 class="text-4xl md:text-5xl font-display font-bold text-[#F8F5F2] mb-3 tracking-tight">Their Voice</h1>
        <p class="text-[#B8C0CC] text-lg font-serif italic">Share the sound of their laughter, their stories, and their unique essence.</p>
    </div>

    <div class="card-premium relative z-10 overflow-hidden group/card shadow-[0_30px_80px_-20px_rgba(0,0,0,0.8)] border-white/10 hover:border-white/20 transition-all duration-700">
        <!-- Card Highlight -->
        <div class="absolute top-0 inset-x-0 h-px bg-gradient-to-r from-transparent via-[#D6B57A]/40 to-transparent opacity-0 group-hover/card:opacity-100 transition-opacity duration-700"></div>

        <!-- Step Progress Tracker -->
        <div class="flex items-center justify-between mb-12 px-2 relative">
            <div class="absolute top-1/2 left-0 right-0 h-px bg-white/5 -z-10 -translate-y-1/2"></div>
            @foreach([1, 2, 3, 4, 5] as $step)
            <div class="relative flex flex-col items-center gap-2 group">
                <div class="w-12 h-12 rounded-full flex items-center justify-center text-sm font-bold transition-all duration-500 
                    {{ $step < 2 ? 'bg-[#D6B57A]/20 text-[#D6B57A] border border-[#D6B57A]/50' : ($step === 2 ? 'bg-gradient-to-br from-[#D6B57A] to-[#B08E59] text-[#0F172A] shadow-[0_0_20px_rgba(214,181,122,0.4)] scale-110' : 'bg-[#0F172A] text-white/30 border border-white/10 group-hover:border-white/30') }}">
                    @if($step < 2) ✓ @else {{ $step }} @endif
                </div>
            </div>
            @endforeach
        </div>

        <div class="text-center mb-10">
            <div class="w-16 h-16 rounded-full bg-[#D6B57A]/5 border border-[#D6B57A]/20 flex items-center justify-center mx-auto mb-6 shadow-[0_0_30px_rgba(214,181,122,0.1)]">
                <svg class="w-6 h-6 text-[#D6B57A]" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/></svg>
            </div>
            <h2 class="text-2xl font-display font-bold text-[#F8F5F2] mb-2">Capturing the Resonance</h2>
            <p class="text-[#B8C0CC] text-sm max-w-lg mx-auto">Upload voice notes, videos, or recordings of {{ $persona->name }}. We recommend 3–10 minutes of clear audio for the best experience.</p>
        </div>

        {{-- Upload Area — wrapped in wire:ignore so Livewire's 3s poll morph doesn't destroy Alpine bindings --}}
        <div wire:ignore>
            <div class="relative group"
                 x-data="{
                     dragging: false,
                     uploading: false,
                     progress: 0,
                     triggerUpload() {
                         document.getElementById('audio-upload').click();
                     }
                 }"
                 x-on:livewire-upload-start="uploading = true"
                 x-on:livewire-upload-finish="uploading = false; progress = 0"
                 x-on:livewire-upload-cancel="uploading = false; progress = 0"
                 x-on:livewire-upload-error="uploading = false; progress = 0"
                 x-on:livewire-upload-progress="progress = $event.detail.progress">

                <input type="file"
                       wire:model="audioFiles"
                       multiple
                       accept=".mp3,.m4a,.wav,.ogg,.opus,.webm"
                       class="sr-only"
                       id="audio-upload">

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
                       class="border-2 border-dashed rounded-3xl p-12 transition-all duration-500 flex flex-col items-center justify-center text-center space-y-4 cursor-pointer
                           border-white/10 bg-white/[0.02] hover:border-[#D6B57A]/30 hover:bg-[#D6B57A]/5 hover:shadow-[inset_0_0_30px_rgba(214,181,122,0.05)]"
                       :class="dragging ? 'border-[#D6B57A] !bg-[#D6B57A]/10 scale-[1.02]' : ''">

                    <div class="w-20 h-20 rounded-full bg-white/5 border border-white/10 flex items-center justify-center mb-2 group-hover:border-[#D6B57A]/50 group-hover:shadow-[0_0_30px_rgba(214,181,122,0.2)] transition-all duration-500"
                         :class="{'scale-110 border-[#D6B57A]': dragging}">
                        <svg class="w-10 h-10 text-[#D6B57A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/></svg>
                    </div>

                    <div>
                        <p class="text-lg font-display font-bold text-[#F8F5F2]">Drag & Drop Recordings</p>
                        <p class="text-sm text-[#B8C0CC] mt-1">or <span class="text-[#D6B57A] underline">browse your files</span></p>
                    </div>

                    <p class="text-[10px] uppercase tracking-widest text-white/30 font-bold px-3 py-1 bg-black/20 rounded-full">MP3, M4A, WAV, OGG, OPUS up to 500MB</p>
                </label>

                {{-- Upload Progress Bar --}}
                <div x-show="uploading" x-cloak class="mt-4">
                    <div class="flex items-center gap-3">
                        <div class="flex-1 h-2 bg-white/10 rounded-full overflow-hidden">
                            <div class="h-full bg-gradient-to-r from-[#D6B57A] to-[#B08E59] rounded-full transition-all duration-300"
                                 :style="'width: ' + progress + '%'"></div>
                        </div>
                        <span class="text-xs font-mono text-[#D6B57A]" x-text="progress + '%'"></span>
                    </div>
                    <p class="text-xs text-[#B8C0CC] mt-2 text-center animate-pulse">Uploading recordings…</p>
                </div>
            </div>
            
            @error('audioFiles')
                <div class="mt-4 p-4 rounded-xl bg-red-500/10 border border-red-500/20 text-red-400 text-sm font-bold text-center">
                    {{ $message }}
                </div>
            @enderror
            @error('audioFiles.*')
                <div class="mt-4 p-4 rounded-xl bg-red-500/10 border border-red-500/20 text-red-400 text-sm font-bold text-center">
                    {{ $message }}
                </div>
            @enderror
        </div>

        @if(count($audioFiles) > 0)
        <div class="mt-6">
            <button wire:click="uploadAudio" class="btn-pill btn-gold w-full py-4 shadow-[0_10px_30px_rgba(214,181,122,0.3)] hover:shadow-[0_15px_40px_rgba(214,181,122,0.5)]" wire:loading.attr="disabled">
                <span wire:loading.remove>Begin Preservation of {{ count($audioFiles) }} recording(s)</span>
                <span wire:loading class="flex items-center justify-center gap-2">
                    <svg class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    Uploading Essence...
                </span>
            </button>
        </div>
        @endif

        {{-- Audio Samples List --}}
        @if(count($samples) > 0)
        <div class="mt-12 space-y-4">
            <div class="flex items-center gap-3 mb-6">
                <span class="w-2 h-2 rounded-full bg-[#D6B57A] shadow-[0_0_8px_#D6B57A]"></span>
                <h3 class="text-xs font-bold text-[#D6B57A] uppercase tracking-[0.2em]">Preserved Recordings</h3>
            </div>
            @foreach($samples as $sample)
            <div class="card-interactive p-5 flex items-center gap-6 bg-[#1E293B]/40 backdrop-blur-sm border border-white/5 hover:border-[#D6B57A]/30 transition-all rounded-2xl group">
                <div class="w-12 h-12 rounded-xl bg-gradient-to-br from-[#D6B57A]/20 to-[#D6B57A]/5 border border-[#D6B57A]/20 flex items-center justify-center flex-shrink-0 group-hover:scale-105 transition-transform">
                    <svg class="w-6 h-6 text-[#D6B57A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"/></svg>
                </div>
                
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-4">
                        <h4 class="text-sm font-bold text-[#F8F5F2] truncate group-hover:text-[#D6B57A] transition-colors">{{ $sample['original_filename'] }}</h4>
                        @if($sample['duration_seconds'])
                        <span class="text-[10px] font-mono text-[#D6B57A]/70 px-2 py-1 bg-black/20 rounded-md">{{ gmdate('i:s', $sample['duration_seconds']) }}</span>
                        @endif
                    </div>
                    
                    <div class="flex items-center gap-3 mt-2">
                        @if($sample['status'] === 'pending')
                            <span class="flex items-center gap-1.5 text-[10px] font-bold text-[#B8C0CC] uppercase tracking-wider animate-pulse bg-white/5 px-2 py-0.5 rounded-full">
                                <div class="w-1.5 h-1.5 rounded-full bg-[#B8C0CC]"></div>
                                Transcribing...
                            </span>
                        @elseif($sample['status'] === 'transcribed')
                            <span class="flex items-center gap-1.5 text-[10px] font-bold text-[#D6B57A] uppercase tracking-wider bg-[#D6B57A]/10 px-2 py-0.5 rounded-full border border-[#D6B57A]/20">
                                <div class="w-1.5 h-1.5 rounded-full bg-[#D6B57A] shadow-[0_0_5px_#D6B57A]"></div>
                                Preserved
                            </span>
                            @if($sample['whisper_confidence'])
                            <div class="flex items-center gap-2 ml-2">
                                <div class="w-16 h-1 bg-white/10 rounded-full overflow-hidden">
                                    <div class="h-full bg-gradient-to-r from-[#D6B57A] to-[#B08E59]" style="width: {{ $sample['whisper_confidence'] * 100 }}%"></div>
                                </div>
                                <span class="text-[9px] text-[#B8C0CC] font-semibold">{{ round($sample['whisper_confidence'] * 100) }}% Clarity</span>
                            </div>
                            @endif
                        @elseif($sample['status'] === 'failed')
                            <span class="flex items-center gap-1.5 text-[10px] font-bold text-[#EF4444] uppercase tracking-wider bg-[#EF4444]/10 px-2 py-0.5 rounded-full border border-[#EF4444]/20">
                                <div class="w-1.5 h-1.5 rounded-full bg-[#EF4444]"></div>
                                {{ $sample['quality_score'] ?? 'Failed' }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>
            @endforeach
        </div>
        @endif

        <div class="flex items-center justify-between mt-12 pt-8 border-t border-white/5">
            <button wire:click="skip" class="text-[11px] font-bold text-white/30 hover:text-white uppercase tracking-[0.2em] transition-colors py-2" wire:loading.attr="disabled" wire:target="skip">
                <span wire:loading.remove wire:target="skip">Skip for now</span>
                <span wire:loading wire:target="skip">Skipping...</span>
            </button>
            <button wire:click="next" class="btn-pill btn-gold px-8 shadow-[0_10px_30px_rgba(214,181,122,0.3)] hover:shadow-[0_15px_40px_rgba(214,181,122,0.5)]">
                Continue to Memories
                <svg class="w-4 h-4 ml-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
        </div>
    </div>
</div>
