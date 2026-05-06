<div class="max-w-3xl mx-auto fade-enter">
    <div class="mb-8">
        <a href="{{ route('dashboard') }}" class="inline-flex items-center gap-2 text-xs font-bold text-white/30 hover:text-[#D6B57A] uppercase tracking-[0.15em] transition-colors mb-6">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
            Back to Sanctuary
        </a>
        <p class="text-[#D6B57A] text-sm font-semibold uppercase tracking-[0.15em] mb-2">Step 3 of 5</p>
        <h1 class="text-3xl font-display font-bold text-[#F8F5F2] mb-1">Their Words</h1>
        <p class="text-[#B8C0CC]">Upload messages and memories to help Voicra understand their unique way of speaking and being.</p>
    </div>

    <div class="card-premium">
        <!-- Step Progress -->
        <div class="flex items-center justify-between mb-12 px-4">
            @foreach([1, 2, 3, 4, 5] as $step)
            <div class="flex items-center">
                <div class="w-10 h-10 rounded-full flex items-center justify-center text-xs font-bold transition-all duration-500 
                    {{ $step < 3 ? 'bg-[#D6B57A]/20 text-[#D6B57A] border border-[#D6B57A]/50' : ($step === 3 ? 'bg-[#D6B57A] text-[#0F172A] shadow-[0_0_15px_rgba(214,181,122,0.4)]' : 'bg-white/5 text-white/30 border border-white/10') }}">
                    @if($step < 3) ✓ @else {{ $step }} @endif
                </div>
                @if(!$loop->last)
                <div class="w-12 h-px bg-white/10 mx-2"></div>
                @endif
            </div>
            @endforeach
        </div>

        @if($importStatus)
        <div class="mb-8 p-4 rounded-xl bg-[#D6B57A]/10 border border-[#D6B57A]/20 text-[#D6B57A] text-sm flex items-center gap-3">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
            {{ $importStatus }}
        </div>
        @endif

        <div class="space-y-12">
            {{-- Import Section --}}
            <section class="space-y-6">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-white/5 flex items-center justify-center text-[#D6B57A]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg>
                    </div>
                    <h3 class="text-xl font-display font-bold text-[#F8F5F2]">Import Conversations</h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    {{-- WhatsApp --}}
                    <div class="card-premium p-6 bg-white/[0.02] border-white/5 flex flex-col justify-between">
                        <div>
                            <h4 class="text-sm font-bold text-[#F8F5F2] mb-1">WhatsApp Export</h4>
                            <p class="text-[11px] text-[#B8C0CC] mb-4">Export chat logs without media as a .txt or .zip file.</p>
                        </div>
                        <div class="relative">
                            <input type="file" wire:model="whatsappFile" accept=".txt,.zip,.json" id="wa-file" class="hidden">
                            <label for="wa-file" class="w-full flex items-center justify-center gap-2 py-3 px-4 rounded-xl border border-dashed border-white/10 text-xs text-[#B8C0CC] hover:border-[#D6B57A]/50 hover:text-[#D6B57A] cursor-pointer transition-all">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                {{ $whatsappFile ? $whatsappFile->getClientOriginalName() : 'Choose .txt file' }}
                            </label>
                            @if($whatsappFile)
                            <button wire:click="uploadWhatsApp" class="btn-pill btn-gold w-full mt-3 py-2 text-xs" wire:loading.attr="disabled">
                                <span wire:loading.remove wire:target="uploadWhatsApp">Import Messages</span>
                                <span wire:loading wire:target="uploadWhatsApp">Processing...</span>
                            </button>
                            @endif
                        </div>
                    </div>

                    {{-- Messenger --}}
                    <div class="card-premium p-6 bg-white/[0.02] border-white/5 flex flex-col justify-between">
                        <div>
                            <h4 class="text-sm font-bold text-[#F8F5F2] mb-1">Messenger JSON</h4>
                            <p class="text-[11px] text-[#B8C0CC] mb-4">Download your Facebook data as JSON and select messages.</p>
                        </div>
                        <div class="relative">
                            <input type="file" wire:model="messengerFile" accept=".json" id="msg-file" class="hidden">
                            <label for="msg-file" class="w-full flex items-center justify-center gap-2 py-3 px-4 rounded-xl border border-dashed border-white/10 text-xs text-[#B8C0CC] hover:border-[#D6B57A]/50 hover:text-[#D6B57A] cursor-pointer transition-all">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                                {{ $messengerFile ? $messengerFile->getClientOriginalName() : 'Choose .json file' }}
                            </label>
                            @if($messengerFile)
                            <button wire:click="uploadMessenger" class="btn-pill btn-gold w-full mt-3 py-2 text-xs" wire:loading.attr="disabled">Import Messages</button>
                            @endif
                        </div>
                    </div>
                </div>
            </section>

            {{-- Manual Section --}}
            <section class="space-y-6 pt-6 border-t border-white/5">
                <div class="flex items-center gap-3">
                    <div class="w-8 h-8 rounded-lg bg-white/5 flex items-center justify-center text-[#D6B57A]">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                    </div>
                    <h3 class="text-xl font-display font-bold text-[#F8F5F2]">Manual Memories</h3>
                </div>
                
                <div class="space-y-4">
                    <p class="text-xs text-[#B8C0CC] uppercase tracking-widest leading-loose">Share anything you remember: their favorite phrases, how they greeted you, advice they gave, or stories they loved to tell.</p>
                    <textarea 
                        wire:model="manualMemories" 
                        class="input-premium min-h-[200px] font-serif italic text-lg leading-relaxed placeholder-white/10" 
                        placeholder="It was a warm Sunday afternoon when Sarah said..."></textarea>
                    
                    @if(strlen($manualMemories) >= 10)
                    <div class="flex justify-end">
                        <button wire:click="saveManualMemories" class="btn-pill btn-gold py-2 px-6 text-xs" wire:loading.attr="disabled">
                            Save Personal Memories
                        </button>
                    </div>
                    @endif
                </div>
            </section>
        </div>

        @if($chunksCreated > 0)
        <div class="mt-12 p-6 rounded-3xl bg-[#D6B57A]/5 border border-[#D6B57A]/20 flex items-center justify-between">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-full bg-[#D6B57A]/10 flex items-center justify-center text-xl text-[#D6B57A]">✨</div>
                <div>
                    <p class="text-sm font-bold text-[#F8F5F2]">{{ $chunksCreated }} memory chunks created</p>
                    <p class="text-[10px] text-[#B8C0CC] uppercase tracking-widest">Their digital essence is growing stronger.</p>
                </div>
            </div>
        </div>
        @endif

        <div class="flex items-center justify-end mt-12 pt-8 border-t border-white/5">
            <button wire:click="next" class="btn-pill btn-gold px-12">
                Continue to Ethics & Consent
            </button>
        </div>
    </div>
</div>
