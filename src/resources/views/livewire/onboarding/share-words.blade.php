<div class="max-w-3xl mx-auto fade-enter relative">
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
            <span class="px-3 py-1 rounded-full bg-[#D6B57A]/10 border border-[#D6B57A]/20 text-[#D6B57A] text-[10px] font-bold uppercase tracking-widest shadow-[0_0_15px_rgba(214,181,122,0.15)]">Step 3 of 5</span>
            <div class="h-px flex-1 bg-gradient-to-r from-[#D6B57A]/30 to-transparent"></div>
        </div>
        <h1 class="text-4xl md:text-5xl font-display font-bold text-[#F8F5F2] mb-3 tracking-tight">Their Words</h1>
        <p class="text-[#B8C0CC] text-lg font-serif italic">Upload messages and memories to help Voicra understand their unique way of speaking and being.</p>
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
                    {{ $step < 3 ? 'bg-[#D6B57A]/20 text-[#D6B57A] border border-[#D6B57A]/50' : ($step === 3 ? 'bg-gradient-to-br from-[#D6B57A] to-[#B08E59] text-[#0F172A] shadow-[0_0_20px_rgba(214,181,122,0.4)] scale-110' : 'bg-[#0F172A] text-white/30 border border-white/10 group-hover:border-white/30') }}">
                    @if($step < 3) ✓ @else {{ $step }} @endif
                </div>
            </div>
            @endforeach
        </div>

        @if($importStatus)
        <div class="mb-8 p-4 rounded-xl bg-[#D6B57A]/10 border border-[#D6B57A]/20 text-[#D6B57A] text-sm flex items-center gap-3 backdrop-blur-sm">
            <svg class="w-5 h-5 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            {{ $importStatus }}
        </div>
        @endif

        <div class="space-y-12">
            {{-- Import Section --}}
            <section class="space-y-6">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#D6B57A]/10 border border-[#D6B57A]/20 flex items-center justify-center text-[#D6B57A] shadow-[0_0_15px_rgba(214,181,122,0.1)]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                    </div>
                    <h3 class="text-2xl font-display font-bold text-[#F8F5F2]">Import Conversations</h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- WhatsApp --}}
                    <div class="card-interactive p-6 bg-[#1E293B]/40 backdrop-blur-md border border-white/5 hover:border-[#D6B57A]/30 transition-all rounded-2xl flex flex-col justify-between group">
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <svg class="w-5 h-5 text-[#25D366]" fill="currentColor" viewBox="0 0 24 24"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51a12.8 12.8 0 00-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 01-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 01-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 012.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0012.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 005.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 00-3.48-8.413Z"/></svg>
                                <h4 class="text-sm font-bold text-[#F8F5F2] group-hover:text-[#D6B57A] transition-colors">WhatsApp Export</h4>
                            </div>
                            <p class="text-[11px] text-[#B8C0CC] mb-4">Export chat logs without media as a .txt or .zip file.</p>
                        </div>
                        <div class="relative">
                            <input type="file" wire:model="whatsappFile" accept=".txt,.zip,.json" id="wa-file" class="hidden">
                            <label for="wa-file" class="w-full flex items-center justify-center gap-2 py-3 px-4 rounded-xl border border-dashed border-white/10 text-xs text-[#B8C0CC] hover:border-[#D6B57A]/50 hover:bg-[#D6B57A]/5 hover:text-[#D6B57A] cursor-pointer transition-all">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                {{ $whatsappFile ? $whatsappFile->getClientOriginalName() : 'Choose .txt file' }}
                            </label>
                            @if($whatsappFile)
                            <button wire:click="uploadWhatsApp" class="btn-pill btn-gold w-full mt-3 py-2.5 text-xs shadow-lg" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="uploadWhatsApp">Import Messages</span>
                                <span wire:loading wire:target="uploadWhatsApp" class="flex justify-center items-center gap-2">
                                    <svg class="w-4 h-4 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg> Processing...
                                </span>
                            </button>
                            @endif
                        </div>
                    </div>

                    {{-- Messenger --}}
                    <div class="card-interactive p-6 bg-[#1E293B]/40 backdrop-blur-md border border-white/5 hover:border-[#D6B57A]/30 transition-all rounded-2xl flex flex-col justify-between group">
                        <div>
                            <div class="flex items-center gap-2 mb-2">
                                <svg class="w-5 h-5 text-[#00B2FF]" fill="currentColor" viewBox="0 0 24 24"><path d="M12 0C5.373 0 0 4.974 0 11.111c0 3.498 1.744 6.614 4.469 8.654V24l4.088-2.242c1.092.3 2.246.464 3.443.464 6.627 0 12-4.974 12-11.111C24 4.974 18.627 0 12 0zm1.191 14.963l-3.055-3.259-5.95 3.259 6.568-6.963 3.13 3.259 5.872-3.259-6.565 6.963z"/></svg>
                                <h4 class="text-sm font-bold text-[#F8F5F2] group-hover:text-[#D6B57A] transition-colors">Messenger JSON</h4>
                            </div>
                            <p class="text-[11px] text-[#B8C0CC] mb-4">Download your Facebook data as JSON and select messages.</p>
                        </div>
                        <div class="relative">
                            <input type="file" wire:model="messengerFile" accept=".json" id="msg-file" class="hidden">
                            <label for="msg-file" class="w-full flex items-center justify-center gap-2 py-3 px-4 rounded-xl border border-dashed border-white/10 text-xs text-[#B8C0CC] hover:border-[#D6B57A]/50 hover:bg-[#D6B57A]/5 hover:text-[#D6B57A] cursor-pointer transition-all">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                {{ $messengerFile ? $messengerFile->getClientOriginalName() : 'Choose .json file' }}
                            </label>
                            @if($messengerFile)
                            <button wire:click="uploadMessenger" class="btn-pill btn-gold w-full mt-3 py-2.5 text-xs shadow-lg" wire:loading.attr="disabled">Import Messages</button>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            {{-- Manual Section --}}
            <section class="space-y-6 pt-10 border-t border-white/5">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-[#D6B57A]/10 border border-[#D6B57A]/20 flex items-center justify-center text-[#D6B57A] shadow-[0_0_15px_rgba(214,181,122,0.1)]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    <h3 class="text-2xl font-display font-bold text-[#F8F5F2]">Manual Memories</h3>
                </div>
                
                <div class="space-y-4">
                    <p class="text-xs text-[#B8C0CC] uppercase tracking-widest leading-loose">Share anything you remember: their favorite phrases, how they greeted you, advice they gave, or stories they loved to tell.</p>
                    <textarea 
                        wire:model="manualMemories" 
                        class="input-premium min-h-[240px] font-serif italic text-lg leading-relaxed placeholder-white/20 bg-[#1E293B]/40 focus:bg-[#1E293B]/60" 
                        placeholder="It was a warm Sunday afternoon when Sarah said..."></textarea>
                    
                    @if(strlen($manualMemories) >= 10)
                    <div class="flex justify-end">
                        <button wire:click="saveManualMemories" class="btn-pill btn-gold py-2.5 px-6 text-xs shadow-lg hover:shadow-xl" wire:loading.attr="disabled">
                            Save Personal Memories
                        </button>
                    </div>
                    @endif
                </div>
            </section>
        </div>

        @if($chunksCreated > 0)
        <div class="mt-12 p-6 rounded-3xl bg-gradient-to-r from-[#D6B57A]/10 to-[#D6B57A]/5 border border-[#D6B57A]/20 flex items-center justify-between backdrop-blur-md">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-[#D6B57A]/20 flex items-center justify-center text-xl text-[#D6B57A] shadow-[0_0_15px_rgba(214,181,122,0.3)] animate-pulse">✨</div>
                <div>
                    <p class="text-sm font-bold text-[#F8F5F2]">{{ $chunksCreated }} memory chunks created</p>
                    <p class="text-[10px] text-[#B8C0CC] uppercase tracking-widest">Their digital essence is growing stronger.</p>
                </div>
            </div>
        </div>
        @endif

        <div class="flex items-center justify-between mt-12 pt-8 border-t border-white/5">
            <button wire:click="skip" class="text-[11px] font-bold text-white/30 hover:text-white uppercase tracking-[0.2em] transition-colors py-2" wire:loading.attr="disabled" wire:target="skip">
                <span wire:loading.remove wire:target="skip">Skip for now</span>
                <span wire:loading wire:target="skip">Skipping...</span>
            </button>
            <button wire:click="next" class="btn-pill btn-gold px-8 shadow-[0_10px_30px_rgba(214,181,122,0.3)] hover:shadow-[0_15px_40px_rgba(214,181,122,0.5)]">
                Continue to Ethics & Consent
                <svg class="w-4 h-4 ml-2" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
            </button>
        </div>
    </div>
</div>
