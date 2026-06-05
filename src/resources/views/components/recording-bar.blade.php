{{-- Cinematic floating composer --}}
<div class="sanctuary-composer-container">
    <form wire:submit="sendMessage" class="w-full">
        <div class="sanctuary-composer">
            
            {{-- Mode Toggle --}}
            <div class="sanctuary-mode-toggle">
                <button type="button" wire:click="$set('inputMode', 'text')" 
                        class="sanctuary-toggle-btn {{ $inputMode === 'text' ? 'active' : '' }}" title="Text Mode">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h10M4 18h16"/></svg>
                </button>
                <button type="button" wire:click="$set('inputMode', 'voice')" 
                        class="sanctuary-toggle-btn {{ $inputMode === 'voice' ? 'active' : '' }}" title="Voice Mode">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/></svg>
                </button>
            </div>

            @if($inputMode === 'voice')
            <div class="sanctuary-record-ui">
                <template x-if="!isRecording && !isProcessingVoice">
                    <span class="text-white/50 text-sm italic">Ready to listen...</span>
                </template>

                <template x-if="isRecording">
                    <div class="flex items-center gap-4 w-full">
                        <div class="sanctuary-record-dot"></div>
                        <span class="sanctuary-record-time" x-text="`${Math.floor(recordingSeconds/60)}:${String(recordingSeconds%60).padStart(2,'0')}`"></span>
                        <div class="sanctuary-live-wave">
                            <span></span><span></span><span></span><span></span><span></span>
                        </div>
                    </div>
                </template>

                <template x-if="isProcessingVoice">
                    <div class="sanctuary-processing" style="padding-left:0;">
                        <span style="background:#F59E0B;"></span>
                        <span style="background:#F59E0B;"></span>
                        <span style="background:#F59E0B;"></span>
                        <span class="ml-2 text-[#F59E0B] text-sm">Processing...</span>
                    </div>
                </template>
            </div>

            <button type="button"
                    @click="toggleRecording()"
                    class="sanctuary-action-btn"
                    :class="isRecording ? 'danger' : 'gold'"
                    :disabled="isProcessingVoice"
                    :aria-label="isRecording ? 'Stop recording' : 'Start voice note'">
                <svg x-show="!isRecording" class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.7" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/></svg>
                <svg x-show="isRecording" class="w-6 h-6" fill="currentColor" viewBox="0 0 24 24"><rect x="8" y="8" width="8" height="8" rx="2"/></svg>
            </button>
            <textarea wire:model="messageInput" class="hidden"></textarea>

            @else
            <textarea
                wire:model="messageInput"
                class="sanctuary-textarea"
                :placeholder="isRecording ? 'Recording voice note...' : (isProcessingVoice ? 'Processing voice...' : 'Type a message...')"
                autocomplete="off"
                rows="1"
                @keydown.enter.prevent="$wire.sendMessage()"
                @if($showSessionLimit) disabled @endif
            ></textarea>

            <button type="submit"
                    class="sanctuary-action-btn gold disabled:opacity-30"
                    @if($showSessionLimit) disabled @endif
                    wire:loading.attr="disabled"
                    aria-label="Send message">
                <svg wire:loading.remove class="w-5 h-5 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/></svg>
                <svg wire:loading class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
            </button>
            @endif

        </div>
    </form>
</div>
