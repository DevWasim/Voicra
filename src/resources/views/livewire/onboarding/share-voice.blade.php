<div class="max-w-3xl mx-auto fade-enter" wire:poll.3s="loadSamples">
    <div class="mb-8">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-white/30 hover:text-[#D6B57A] uppercase tracking-[0.15em] transition-colors mb-6">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Back to Sanctuary
        </a>
        <p class="text-[#D6B57A] text-sm font-semibold uppercase tracking-[0.15em] mb-2">Step 2 of 5</p>
        <h1 class="text-3xl font-display font-bold text-[#F8F5F2] mb-1">Their Voice</h1>
        <p class="text-[#B8C0CC]">Share the sound of their laughter, their stories, and their unique essence.</p>
    </div>

    <div class="card-premium">
        <!-- Step Progress -->
        <div class="flex items-center justify-between mb-12 px-4">
            @foreach([1, 2, 3, 4, 5] as $step)
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full flex items-center justify-center text-xs font-bold transition-all duration-500 
                    {{ $step < 2 ? 'bg-[#D6B57A]/20 text-[#D6B57A] border border-[#D6B57A]/50' : ($step === 2 ? 'bg-[#D6B57A] text-[#0F172A] shadow-[0_0_15px_rgba(214,181,122,0.4)]' : 'bg-white/5 text-white/30 border border-white/10') }}">
                    @if($step < 2) ✓ @else {{ $step }} @endif
                </div>
                @if(!$loop->last)
                <div class="w-12 h-px bg-white/10 mx-2"></div>
                @endif
            </div>
            @endforeach
        </div>

        <div class="text-center mb-10">
            <h1 class="text-3xl font-display font-bold text-[#F8F5F2] mb-3">Capturing the resonance</h1>
            <p class="text-[#B8C0CC] max-w-lg mx-auto">Upload voice notes, videos, or recordings of {{ $persona->name }}. We recommend 3–10 minutes of clear audio for the best experience.</p>
        </div>

        {{-- Upload Area --}}
        <div class="relative group" x-data="{ dragging: false }"
             @dragover.prevent="dragging = true"
             @dragleave="dragging = false"
             @drop.prevent="dragging = false; $refs.audioInput.files = $event.dataTransfer.files; $wire.uploadAudio()">
            
            <input type="file" x-ref="audioInput" wire:model="audioFiles" multiple accept=".mp3,.m4a,.wav,.ogg,.opus" class="hidden opacity-0 absolute inset-0 cursor-pointer" id="audio-upload">
            
            <div class="border-2 border-dashed rounded-3xl p-12 transition-all duration-500 flex flex-col items-center justify-center text-center space-y-4
                {{ $audioFiles ? 'border-[#D6B57A]/50 bg-[#D6B57A]/5' : 'border-white/10 bg-white/[0.02] hover:border-[#D6B57A]/30 hover:bg-[#D6B57A]/5' }}"
                :class="dragging ? 'border-[#D6B57A] bg-[#D6B57A]/10 scale-[1.02]' : ''">
                
                <div class="w-20 h-20 rounded-full bg-white/5 flex items-center justify-center mb-2 group-hover:scale-110 transition-transform">
                    <svg class="w-10 h-10 text-[#D6B57A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/></svg>
                </div>
                
                <div>
                    <p class="text-lg font-display font-bold text-[#F8F5F2]">Drag & drop recordings</p>
                    <p class="text-sm text-[#B8C0CC] mt-1">or <span class="text-[#D6B57A] underline cursor-pointer">browse your files</span></p>
                </div>
                
                <p class="text-[10px] uppercase tracking-widest text-white/20">MP3, M4A, WAV, OGG, OPUS up to 500MB</p>
            </div>
        </div>

        @if(count($audioFiles) > 0)
        <div class="mt-6">
            <button wire:click="uploadAudio" class="btn-pill btn-gold w-full py-4" wire:loading.attr="disabled">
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
            <h3 class="text-xs font-bold text-[#D6B57A] uppercase tracking-[0.2em] mb-4">Preserved Recordings</h3>
            @foreach($samples as $sample)
            <div class="card-premium p-5 flex items-center gap-6 bg-white/[0.03] border-white/5 hover:border-[#D6B57A]/30 transition-all">
                <div class="w-12 h-12 rounded-xl bg-[#D6B57A]/10 flex items-center justify-center flex-shrink-0">
                    <svg class="w-6 h-6 text-[#D6B57A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19V6l12-3v13M9 19c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zm12-3c0 1.105-1.343 2-3 2s-3-.895-3-2 1.343-2 3-2 3 .895 3 2zM9 10l12-3"/></svg>
                </div>
                
                <div class="flex-1 min-w-0">
                    <div class="flex items-center justify-between gap-4">
                        <h4 class="text-sm font-bold text-[#F8F5F2] truncate">{{ $sample['original_filename'] }}</h4>
                        @if($sample['duration_seconds'])
                        <span class="text-[10px] font-mono text-[#D6B57A]">{{ gmdate('i:s', $sample['duration_seconds']) }}</span>
                        @endif
                    </div>
                    
                    <div class="flex items-center gap-3 mt-2">
                        @if($sample['status'] === 'pending')
                            <span class="flex items-center gap-1.5 text-[10px] font-bold text-[#B8C0CC] uppercase tracking-wider animate-pulse">
                                <div class="w-1.5 h-1.5 rounded-full bg-[#B8C0CC]"></div>
                                Transcribing...
                            </span>
                        @elseif($sample['status'] === 'transcribed')
                            <span class="flex items-center gap-1.5 text-[10px] font-bold text-[#D6B57A] uppercase tracking-wider">
                                <div class="w-1.5 h-1.5 rounded-full bg-[#D6B57A]"></div>
                                Preserved
                            </span>
                            @if($sample['whisper_confidence'])
                            <div class="flex items-center gap-1 ml-2">
                                <div class="w-16 h-1 bg-white/5 rounded-full overflow-hidden">
                                    <div class="h-full bg-[#D6B57A]" style="width: {{ $sample['whisper_confidence'] * 100 }}%"></div>
                                </div>
                                <span class="text-[8px] text-[#B8C0CC]">{{ round($sample['whisper_confidence'] * 100) }}% Clarity</span>
                            </div>
                            @endif
                        @elseif($sample['status'] === 'failed')
                            <span class="flex items-center gap-1.5 text-[10px] font-bold text-[#EF4444] uppercase tracking-wider">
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
            <button wire:click="skip" class="text-xs font-bold text-white/30 hover:text-white uppercase tracking-[0.2em] transition-colors" wire:loading.attr="disabled" wire:target="skip">
                <span wire:loading.remove wire:target="skip">Skip for now</span>
                <span wire:loading wire:target="skip">Skipping...</span>
            </button>
            <button wire:click="next" class="btn-pill btn-gold">
                Continue to Memories
            </button>
        </div>
    </div>
</div>
