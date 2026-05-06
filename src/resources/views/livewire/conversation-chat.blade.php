<div class="h-[calc(100vh-40px)] flex flex-col fade-enter" x-data="chatApp()" x-init="scrollToBottom()" wire:poll.5s="checkAudio">

    {{-- Session Limit Modal --}}
    @if($showSessionLimit)
    <div class="fixed inset-0 bg-[#0F172A]/90 backdrop-blur-xl z-[100] flex items-center justify-center p-6">
        <div class="card-premium max-w-md text-center space-y-6">
            <div class="text-5xl">🕊️</div>
            <h2 class="text-3xl font-display font-bold text-[#F8F5F2]">Time for Reflection</h2>
            <p class="text-[#B8C0CC]">{{ $sessionLimitMessage }}</p>
            <p class="text-sm italic text-[#D6B57A]/60 font-serif">Grief needs rest. We'll be here when you're ready.</p>
            <a href="{{ route('dashboard') }}" class="btn-pill btn-gold w-full">Return to Sanctuary</a>
        </div>
    </div>
    @endif

    {{-- Chat Header --}}
    <div class="chat-header">
        <a href="{{ route('dashboard') }}" class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-white/5 text-[#B8C0CC] hover:text-[#F8F5F2] transition-colors mr-2">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/></svg>
        </a>
        <div class="chat-header-avatar">
            @if($persona->profile_photo_path)
            <img src="@voicraUrl($persona->profile_photo_path)" class="w-full h-full object-cover" alt="{{ $persona->name }}">
            @else
            {{ substr($persona->name, 0, 1) }}
            @endif
        </div>
        <div class="chat-header-info flex-1">
            <h3>{{ $persona->name }}</h3>
            <p>{{ $persona->relationship }} · Memory Sanctuary</p>
        </div>
        <div class="flex items-center gap-2">
            <div class="status-badge status-badge-ready">
                <span class="status-dot"></span>
                <span>Listening</span>
            </div>
        </div>
    </div>

    {{-- Chat Body --}}
    <div class="flex-1 overflow-hidden flex flex-col bg-white/[0.01]">
        
        {{-- Grief Resource Nudge / Warning Banner --}}
        @if($showWarningBanner || $griefNudge)
        <div class="px-6 py-3 bg-[#D6B57A]/5 border-b border-[#D6B57A]/10 flex items-center justify-between gap-4">
            <div class="flex items-center gap-3">
                <span class="text-[#D6B57A]">✨</span>
                <p class="text-[11px] font-medium uppercase tracking-[0.1em] text-[#D6B57A]/80">
                    @if($showWarningBanner)
                    Memory Preservation Mode Active — You are in a safe, private space.
                    @else
                    A gentle nudge: Support resources are available if you need them.
                    @endif
                </p>
            </div>
            @if($showWarningBanner)
            <button wire:click="dismissWarning" class="text-[#D6B57A]/40 hover:text-[#D6B57A] transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            @endif
        </div>
        @endif

        {{-- Messages Feed --}}
        <div class="flex-1 overflow-y-auto px-6 py-8 space-y-6 scroll-smooth" id="chat-messages" x-ref="chatMessages">
            @forelse($messages as $msg)
            <div class="flex {{ $msg['role'] === 'user' ? 'justify-end' : 'justify-start' }} group" wire:key="msg-{{ $msg['id'] }}">
                <div class="flex flex-col {{ $msg['role'] === 'user' ? 'items-end' : 'items-start' }} max-w-[75%]">
                    
                    <div class="message-bubble {{ $msg['role'] === 'user' ? 'message-user' : 'message-persona' }}">
                        <div class="text-[15px] leading-relaxed">
                            {!! nl2br(e($msg['content'])) !!}
                        </div>

                        {{-- AI Specific Elements --}}
                        @if($msg['role'] === 'persona')
                        <div class="mt-4 flex items-center gap-4 pt-3 border-t border-white/5">
                            @if($msg['audio_path'])
                            <button class="audio-player-premium group/play" @click="playMessageAudio('{{ $msg['id'] }}')">
                                <div class="audio-play-btn group-hover/play:scale-110">
                                    <svg x-show="!isPlaying" class="w-3.5 h-3.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    <svg x-show="isPlaying" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6"/></svg>
                                </div>
                                <div class="waveform-bar">
                                    <span class="h-2"></span><span class="h-4"></span><span class="h-3"></span><span class="h-5"></span><span class="h-2"></span><span class="h-3"></span><span class="h-4"></span>
                                </div>
                                <span class="text-[10px] font-bold text-[#D6B57A] uppercase tracking-widest">Listen</span>
                            </button>
                            @endif

                            @if($msg['confidence_score'] !== null)
                            <div class="ml-auto flex items-center gap-1.5 opacity-30 hover:opacity-100 transition-opacity duration-300 cursor-help" title="Based on {{ $msg['chunks_used'] ?? 0 }} memories">
                                <svg class="w-3 h-3 text-[#D6B57A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                <span class="text-[9px] font-bold text-[#D6B57A] uppercase tracking-widest">{{ round($msg['confidence_score'] * 100) }}% Resonance</span>
                            </div>
                            @endif
                        </div>
                        @endif
                    </div>
                    
                    <span class="text-[10px] uppercase tracking-[0.2em] text-white/15 mt-2 px-2">{{ $msg['created_at'] }}</span>
                </div>
            </div>
            @empty
            <div class="h-full flex flex-col items-center justify-center text-center space-y-4">
                <div class="empty-state-icon">
                    🕯️
                </div>
                <p class="font-serif italic text-xl text-[#F8F5F2]/30">The silence is warm. Share a memory with {{ $persona->name }}...</p>
            </div>
            @endforelse

            {{-- Typing Indicator --}}
            @if($isTyping)
            <div class="flex justify-start">
                <div class="message-bubble message-persona py-4 px-6">
                    <div class="typing-dots">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                </div>
            </div>
            @endif
        </div>

        {{-- Input Area --}}
        <div class="p-5 bg-white/[0.02] border-t border-white/5">
            <form wire:submit="sendMessage" class="relative max-w-4xl mx-auto">
                <div class="flex items-center gap-3 bg-[#0F172A]/40 backdrop-blur-md border border-white/8 rounded-full px-4 py-2 focus-within:border-[#D6B57A]/40 transition-all duration-500">
                    <button type="button" 
                            @click="toggleSpeechRecognition()" 
                            class="flex-shrink-0 w-10 h-10 rounded-full flex items-center justify-center transition-all duration-300"
                            :class="isRecording ? 'bg-[#EF4444]/20 text-[#EF4444] shadow-[0_0_15px_rgba(239,68,68,0.4)]' : 'text-white/30 hover:text-[#D6B57A]'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/></svg>
                    </button>
                    
                    <input
                        type="text"
                        wire:model="messageInput"
                        class="flex-1 bg-transparent border-none focus:ring-0 focus:outline-none text-[#F8F5F2] placeholder-white/20 text-sm py-2"
                        :placeholder="isRecording ? 'Listening to your heart...' : 'Type a message or memory...'"
                        autocomplete="off"
                        @keydown.enter="$wire.sendMessage()"
                        @if($showSessionLimit) disabled @endif
                    >

                    <button type="submit" 
                            class="flex-shrink-0 w-10 h-10 rounded-full bg-[#D6B57A] flex items-center justify-center text-[#0F172A] transition-all duration-300 hover:scale-105 active:scale-95 disabled:opacity-30"
                            @if($showSessionLimit) disabled @endif 
                            wire:loading.attr="disabled">
                        <svg wire:loading.remove class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                        <svg wire:loading class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </button>
                </div>
            </form>
            <p class="text-center text-[10px] text-white/8 mt-3 uppercase tracking-[0.25em]">Encrypted & Private Memorial Session</p>
        </div>
    </div>

    {{-- Hidden Audio Player --}}
    <audio x-ref="audioPlayer" @ended="isPlaying = false"></audio>

    <script>
        function chatApp() {
            return {
                isRecording: false,
                isPlaying: false,
                recognition: null,

                scrollToBottom() {
                    this.$nextTick(() => {
                        const el = this.$refs.chatMessages;
                        if (el) el.scrollTop = el.scrollHeight;
                    });
                },

                toggleSpeechRecognition() {
                    if (!('webkitSpeechRecognition' in window || 'SpeechRecognition' in window)) {
                        alert('Speech recognition is not supported in this browser.');
                        return;
                    }

                    if (this.isRecording) {
                        this.recognition?.stop();
                        this.isRecording = false;
                        return;
                    }

                    const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
                    this.recognition = new SpeechRecognition();
                    this.recognition.continuous = false;
                    this.recognition.interimResults = false;
                    this.recognition.lang = 'en-US';

                    this.recognition.onresult = (event) => {
                        const transcript = event.results[0][0].transcript;
                        @this.set('messageInput', transcript);
                    };

                    this.recognition.onend = () => { this.isRecording = false; };
                    this.recognition.start();
                    this.isRecording = true;
                },

                playMessageAudio(messageId) {
                    fetch(`/api/conversations/{{ $conversation?->id ?? 0 }}/audio/${messageId}`, {
                        headers: { 'Accept': 'application/json' }
                    })
                    .then(r => r.json())
                    .then(data => {
                        if (data.audio_url) {
                            this.$refs.audioPlayer.src = data.audio_url;
                            this.$refs.audioPlayer.play();
                            this.isPlaying = true;
                        }
                    });
                },

                init() {
                    Livewire.on('scroll-to-bottom', () => this.scrollToBottom());
                    Livewire.on('play-audio', ({ url }) => {
                        this.$refs.audioPlayer.src = url;
                        this.$refs.audioPlayer.play();
                        this.isPlaying = true;
                    });
                }
            };
        }
    </script>
</div>
