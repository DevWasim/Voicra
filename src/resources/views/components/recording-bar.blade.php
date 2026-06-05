{{-- Recording Bar — Bottom input area with mode toggle, text/voice input, and encryption footer --}}
{{-- All wire:model, wire:submit, wire:click, x-data bindings are preserved from the parent --}}

<div class="p-4 sm:p-6 bg-neo-base relative z-20 pb-6 sm:pb-8">

    {{-- Mode Toggle Pills --}}
    <div class="text-center mb-4 z-50 relative">
        <div class="inline-flex neo-inset rounded-full p-1">
            <button type="button" wire:click="$set('inputMode', 'text')"
                    class="px-4 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider transition-all duration-300 cursor-pointer min-h-[44px] flex items-center gap-1.5
                    {{ $inputMode === 'text' ? 'neo-flat text-[#F59E0B]' : 'bg-transparent text-white/50 hover:text-white' }}">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                Text Response
            </button>
            <button type="button" wire:click="$set('inputMode', 'voice')"
                    class="px-4 py-1.5 rounded-full text-xs font-bold uppercase tracking-wider transition-all duration-300 cursor-pointer min-h-[44px] flex items-center gap-1.5
                    {{ $inputMode === 'voice' ? 'neo-flat text-[#F59E0B]' : 'bg-transparent text-white/50 hover:text-white' }}">
                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/></svg>
                Voice Response
            </button>
        </div>
    </div>

    {{-- Input Container --}}
    <form wire:submit="sendMessage" class="relative max-w-4xl mx-auto">
        <div class="neo-inset flex items-end gap-3 rounded-3xl p-2 transition-all duration-500">

            @if($inputMode === 'voice')
            {{-- Voice Mode Layout --}}
            <div class="flex-1 flex flex-col items-center justify-center py-6 text-center">

                {{-- Decorative Waveform Lines (left) --}}
                <div class="flex items-center gap-6 w-full justify-center">
                    {{-- Left waveform decoration --}}
                    <svg class="w-16 h-6 text-[#F59E0B]/20 hidden sm:block" viewBox="0 0 64 24" fill="none">
                        <line x1="0" y1="12" x2="8" y2="12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <line x1="12" y1="8" x2="12" y2="16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <line x1="18" y1="4" x2="18" y2="20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <line x1="24" y1="6" x2="24" y2="18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <line x1="30" y1="9" x2="30" y2="15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <line x1="36" y1="3" x2="36" y2="21" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <line x1="42" y1="7" x2="42" y2="17" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <line x1="48" y1="10" x2="48" y2="14" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <line x1="54" y1="11" x2="64" y2="11" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>

                    <div class="flex flex-col items-center">
                        <template x-if="!isRecording && !isProcessingVoice">
                            <p class="text-[#F59E0B]/80 text-sm italic mb-4 font-serif">Tap to share your memory with {{ $persona->name }}</p>
                        </template>
                        <template x-if="isRecording">
                            <div class="flex flex-col items-center gap-2 mb-4">
                                <p class="text-red-400 font-bold animate-pulse text-sm">Recording...</p>
                                <span class="text-2xl text-white/80 font-mono tabular-nums" x-text="`${Math.floor(recordingSeconds/60)}:${String(recordingSeconds%60).padStart(2,'0')}`"></span>
                            </div>
                        </template>
                        <template x-if="isProcessingVoice">
                            <p class="text-[#F59E0B] animate-pulse text-sm mb-4">Processing voice note...</p>
                        </template>

                        {{-- 56px Golden Microphone Button --}}
                        <button type="button"
                                @click="toggleRecording()"
                                class="w-14 h-14 min-w-[56px] min-h-[56px] rounded-full flex items-center justify-center transition-all duration-300 mx-auto cursor-pointer"
                                :class="isRecording ? 'neo-inset text-red-400 animate-pulse scale-110' : 'neo-flat text-[#F59E0B] hover:neo-inset hover:scale-105'"
                                :disabled="isProcessingVoice"
                                title="Send voice note">
                            <svg x-show="!isRecording" class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/></svg>
                            <svg x-show="isRecording" class="w-7 h-7" fill="currentColor" viewBox="0 0 24 24"><rect x="6" y="6" width="12" height="12" rx="2"/></svg>
                        </button>
                    </div>

                    {{-- Right waveform decoration --}}
                    <svg class="w-16 h-6 text-[#F59E0B]/20 hidden sm:block transform scale-x-[-1]" viewBox="0 0 64 24" fill="none">
                        <line x1="0" y1="12" x2="8" y2="12" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <line x1="12" y1="8" x2="12" y2="16" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <line x1="18" y1="4" x2="18" y2="20" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <line x1="24" y1="6" x2="24" y2="18" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <line x1="30" y1="9" x2="30" y2="15" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <line x1="36" y1="3" x2="36" y2="21" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <line x1="42" y1="7" x2="42" y2="17" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <line x1="48" y1="10" x2="48" y2="14" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                        <line x1="54" y1="11" x2="64" y2="11" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/>
                    </svg>
                </div>
            </div>

            {{-- Hidden textarea for voice transcript --}}
            <textarea wire:model="messageInput" class="hidden"></textarea>

            @else
            {{-- Text Mode Layout --}}
            <textarea
                wire:model="messageInput"
                class="flex-1 bg-transparent border-none focus:ring-0 focus:outline-none text-[#F0F4FF] placeholder-white/30 text-base py-4 px-2 resize-none max-h-32 min-h-[56px]"
                :placeholder="isRecording ? 'Recording voice note...' : (isProcessingVoice ? 'Processing voice...' : 'Type a message or share a memory...')"
                autocomplete="off"
                rows="1"
                @keydown.enter.prevent="$wire.sendMessage()"
                @if($showSessionLimit) disabled @endif
            ></textarea>

            <button type="submit"
                    class="neo-flat flex-shrink-0 w-12 h-12 min-w-[44px] min-h-[44px] rounded-full flex items-center justify-center text-[#F59E0B] transition-all duration-300 hover:neo-inset hover:scale-105 active:scale-95 disabled:opacity-30 mb-1 mr-1 cursor-pointer"
                    @if($showSessionLimit) disabled @endif
                    wire:loading.attr="disabled">
                <svg wire:loading.remove class="w-5 h-5 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/></svg>
                <svg wire:loading class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            </button>
            @endif
        </div>
    </form>

    {{-- Encryption Footer --}}
    <div class="flex items-center justify-center gap-2 mt-4">
        <svg class="w-3 h-3 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
        <p class="text-[10px] text-gray-500 uppercase tracking-[0.25em] font-bold">End-to-End Encrypted Memorial Session</p>
    </div>
</div>
