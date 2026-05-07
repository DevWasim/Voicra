<div class="h-[calc(100vh-40px)] flex flex-col fade-enter" x-data="chatApp()" x-init="scrollToBottom()" wire:poll.5s="checkAudio">
    <!-- Cinematic Background -->
    <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-[#D6B57A]/[0.03] via-[#0F172A] to-[#0F172A] pointer-events-none z-0"></div>

    {{-- Session Limit Modal --}}
    @if($showSessionLimit)
    <div class="fixed inset-0 bg-[#0F172A]/90 backdrop-blur-xl z-[100] flex items-center justify-center p-6 transition-all duration-700">
        <div class="card-premium max-w-md text-center space-y-6 shadow-[0_0_50px_rgba(214,181,122,0.1)]">
            <div class="text-5xl animate-float">🕊️</div>
            <h2 class="text-3xl font-display font-bold text-[#F8F5F2]">Time for Reflection</h2>
            <p class="text-[#B8C0CC] leading-relaxed">{{ $sessionLimitMessage }}</p>
            <div class="h-[1px] w-24 mx-auto bg-gradient-to-r from-transparent via-[#D6B57A]/30 to-transparent"></div>
            <p class="text-sm italic text-[#D6B57A]/80 font-serif">Grief needs rest. We'll be here when you're ready.</p>
            <a href="{{ route('dashboard') }}" class="btn-pill btn-gold w-full mt-4 shadow-[0_0_20px_rgba(214,181,122,0.2)] hover:shadow-[0_0_30px_rgba(214,181,122,0.4)] transition-all">Return to Sanctuary</a>
        </div>
    </div>
    @endif

    {{-- Chat Header --}}
    <div class="relative z-10 flex items-center gap-4 px-8 py-5 border-b border-white/5 bg-[#0F172A]/60 backdrop-blur-xl shadow-lg">
        <a href="{{ route('dashboard') }}" class="w-10 h-10 flex items-center justify-center rounded-full bg-white/5 hover:bg-white/10 text-[#B8C0CC] hover:text-[#D6B57A] transition-all duration-300">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
        </a>
        <div class="w-12 h-12 rounded-2xl overflow-hidden border border-white/10 shadow-[0_0_15px_rgba(0,0,0,0.5)]">
            @if($persona->profile_photo_path)
            <img src="@voicraUrl($persona->profile_photo_path)" class="w-full h-full object-cover" alt="{{ $persona->name }}">
            @else
            <div class="w-full h-full bg-gradient-to-br from-[#1E293B] to-[#0F172A] flex items-center justify-center text-xl font-display font-bold text-[#D6B57A]">
                {{ substr($persona->name, 0, 1) }}
            </div>
            @endif
        </div>
        <div class="flex-1">
            <h3 class="text-lg font-display font-bold text-[#F8F5F2] tracking-wide">{{ $persona->name }}</h3>
            <p class="text-[11px] text-[#D6B57A]/80 uppercase tracking-[0.2em] font-semibold">{{ $persona->relationship }} · Memory Sanctuary</p>
        </div>
        <div class="flex items-center gap-2">
            <div class="px-3 py-1.5 rounded-full bg-[#D6B57A]/10 border border-[#D6B57A]/20 flex items-center gap-2 shadow-[0_0_10px_rgba(214,181,122,0.1)]">
                <span class="w-2 h-2 rounded-full bg-[#D6B57A] shadow-[0_0_5px_#D6B57A] animate-pulse"></span>
                <span class="text-[10px] font-bold text-[#D6B57A] uppercase tracking-widest">Listening</span>
            </div>
        </div>
    </div>

    {{-- Chat Body --}}
    <div class="relative z-10 flex-1 overflow-hidden flex flex-col">
        
        {{-- Grief Resource Nudge / Warning Banner --}}
        @if($showWarningBanner || $griefNudge)
        <div class="px-8 py-3 bg-gradient-to-r from-[#D6B57A]/10 via-[#D6B57A]/5 to-transparent border-b border-[#D6B57A]/10 flex items-center justify-between gap-4 backdrop-blur-md">
            <div class="flex items-center gap-3">
                <span class="text-[#D6B57A] animate-pulse">✨</span>
                <p class="text-[11px] font-semibold uppercase tracking-[0.1em] text-[#D6B57A]/90">
                    @if($showWarningBanner)
                    Memory Preservation Mode Active — You are in a safe, private space.
                    @else
                    A gentle nudge: Support resources are available if you need them.
                    @endif
                </p>
            </div>
            @if($showWarningBanner)
            <button wire:click="dismissWarning" class="text-[#D6B57A]/50 hover:text-[#D6B57A] transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
            @endif
        </div>
        @endif

        {{-- Messages Feed --}}
        <div class="flex-1 overflow-y-auto px-6 py-8 space-y-8 scroll-smooth" id="chat-messages" x-ref="chatMessages">
            @forelse($messages as $msg)
            <div class="flex {{ $msg['role'] === 'user' ? 'justify-end' : 'justify-start' }} group" wire:key="msg-{{ $msg['id'] }}">
                <div class="flex flex-col {{ $msg['role'] === 'user' ? 'items-end' : 'items-start' }} max-w-[80%] lg:max-w-[70%]">
                    
                    <div class="px-6 py-4 rounded-[28px] text-[15px] leading-relaxed shadow-xl backdrop-blur-md transition-all duration-300 hover:shadow-2xl hover:-translate-y-0.5 {{ $msg['role'] === 'user' ? 'bg-gradient-to-br from-[#D6B57A]/10 to-[#D6B57A]/20 border border-[#D6B57A]/30 text-[#F8F5F2] rounded-br-sm' : 'bg-[#1E293B]/80 border border-white/10 text-[#F8F5F2] rounded-bl-sm' }}">
                        
                        <div class="whitespace-pre-wrap">
                            {!! nl2br(e($msg['content'])) !!}
                        </div>

                        {{-- AI Specific Elements --}}
                        @if($msg['role'] === 'persona')
                        <div class="mt-4 flex items-center gap-4 pt-4 border-t border-white/10">
                            @if($msg['audio_path'])
                            <button class="flex items-center gap-3 bg-black/20 hover:bg-[#D6B57A]/10 border border-white/5 hover:border-[#D6B57A]/30 rounded-full py-1.5 px-3 transition-all duration-300 group/play" @click="playMessageAudio('{{ $msg['id'] }}')">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-br from-[#D6B57A] to-[#B08E59] flex items-center justify-center text-[#0F172A] shadow-[0_0_15px_rgba(214,181,122,0.3)] group-hover/play:scale-110 transition-transform">
                                    <svg x-show="!isPlaying" class="w-3.5 h-3.5 ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    <svg x-show="isPlaying" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6"/></svg>
                                </div>
                                <div class="flex items-center gap-1">
                                    <span class="w-1 h-3 bg-[#D6B57A]/40 rounded-full group-hover/play:bg-[#D6B57A] transition-colors duration-300" :class="{'animate-[pulse_1s_ease-in-out_infinite] bg-[#D6B57A]': isPlaying}"></span>
                                    <span class="w-1 h-5 bg-[#D6B57A]/40 rounded-full group-hover/play:bg-[#D6B57A] transition-colors duration-300 delay-75" :class="{'animate-[pulse_1.2s_ease-in-out_infinite_0.1s] bg-[#D6B57A]': isPlaying}"></span>
                                    <span class="w-1 h-4 bg-[#D6B57A]/40 rounded-full group-hover/play:bg-[#D6B57A] transition-colors duration-300 delay-150" :class="{'animate-[pulse_0.9s_ease-in-out_infinite_0.2s] bg-[#D6B57A]': isPlaying}"></span>
                                    <span class="w-1 h-6 bg-[#D6B57A]/40 rounded-full group-hover/play:bg-[#D6B57A] transition-colors duration-300 delay-200" :class="{'animate-[pulse_1.5s_ease-in-out_infinite_0.3s] bg-[#D6B57A]': isPlaying}"></span>
                                    <span class="w-1 h-3 bg-[#D6B57A]/40 rounded-full group-hover/play:bg-[#D6B57A] transition-colors duration-300 delay-300" :class="{'animate-[pulse_1.1s_ease-in-out_infinite_0.4s] bg-[#D6B57A]': isPlaying}"></span>
                                </div>
                                <span class="text-[9px] font-bold text-[#D6B57A] uppercase tracking-widest pl-1 pr-2">Listen</span>
                            </button>
                            @endif

                            @if($msg['confidence_score'] !== null)
                            <div class="ml-auto flex items-center gap-1.5 opacity-40 hover:opacity-100 transition-opacity duration-300 cursor-help" title="Based on {{ $msg['chunks_used'] ?? 0 }} memories">
                                <svg class="w-3.5 h-3.5 text-[#D6B57A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18v-5.25m0 0a6.01 6.01 0 001.5-.189m-1.5.189a6.01 6.01 0 01-1.5-.189m3.75 7.478a12.06 12.06 0 01-4.5 0m3.75 2.383a14.406 14.406 0 01-3 0M14.25 18v-.192c0-.983.658-1.82 1.508-2.316a7.5 7.5 0 10-7.516 0c.85.496 1.508 1.333 1.508 2.316V18"/></svg>
                                <span class="text-[9px] font-bold text-[#D6B57A] uppercase tracking-widest">{{ round($msg['confidence_score'] * 100) }}% Resonance</span>
                            </div>
                            @endif
                        </div>
                        @endif
                    </div>
                    
                    <div class="flex items-center gap-2 mt-2 px-3 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                        <span class="text-[9px] uppercase tracking-[0.2em] text-[#B8C0CC]/50">{{ \Carbon\Carbon::parse($msg['created_at'])->format('h:i A') }}</span>
                        @if($msg['role'] === 'user')
                        <svg class="w-3 h-3 text-[#D6B57A]/50" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        @endif
                    </div>
                </div>
            </div>
            @empty
            <div class="h-full flex flex-col items-center justify-center text-center space-y-6">
                <div class="w-24 h-24 rounded-full bg-[#D6B57A]/5 border border-[#D6B57A]/10 flex items-center justify-center text-4xl shadow-[0_0_50px_rgba(214,181,122,0.05)] animate-float">
                    🕯️
                </div>
                <div>
                    <h3 class="text-2xl font-display font-bold text-[#F8F5F2] mb-2">The Silence is Warm</h3>
                    <p class="font-serif italic text-lg text-[#B8C0CC]/60 max-w-md mx-auto">Share a memory, ask a question, or simply say hello to {{ $persona->name }}...</p>
                </div>
            </div>
            @endforelse

            {{-- Typing Indicator --}}
            @if($isTyping)
            <div class="flex justify-start">
                <div class="bg-[#1E293B]/80 border border-white/10 rounded-[28px] rounded-bl-sm px-6 py-5 shadow-lg backdrop-blur-md">
                    <div class="flex items-center gap-2">
                        <span class="w-2 h-2 rounded-full bg-[#D6B57A]/60 animate-[bounce_1s_infinite_0ms]"></span>
                        <span class="w-2 h-2 rounded-full bg-[#D6B57A]/60 animate-[bounce_1s_infinite_200ms]"></span>
                        <span class="w-2 h-2 rounded-full bg-[#D6B57A]/60 animate-[bounce_1s_infinite_400ms]"></span>
                    </div>
                </div>
            </div>
            @endif
        </div>

        {{-- Input Area --}}
        <div class="p-6 bg-gradient-to-t from-[#0F172A] via-[#0F172A]/95 to-transparent relative z-20 pb-8">
            <form wire:submit="sendMessage" class="relative max-w-4xl mx-auto">
                <div class="flex items-end gap-3 bg-[#1E293B]/60 backdrop-blur-xl border border-white/10 rounded-3xl p-2 shadow-[0_10px_40px_rgba(0,0,0,0.5)] focus-within:border-[#D6B57A]/50 focus-within:bg-[#1E293B]/80 transition-all duration-500">
                    
                    <button type="button" 
                            @click="toggleSpeechRecognition()" 
                            class="flex-shrink-0 w-12 h-12 rounded-full flex items-center justify-center transition-all duration-300 mb-1 ml-1"
                            :class="isRecording ? 'bg-[#EF4444]/20 text-[#EF4444] shadow-[0_0_20px_rgba(239,68,68,0.4)] animate-pulse' : 'bg-white/5 text-white/40 hover:text-[#D6B57A] hover:bg-white/10'">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/></svg>
                    </button>
                    
                    <textarea
                        wire:model="messageInput"
                        class="flex-1 bg-transparent border-none focus:ring-0 focus:outline-none text-[#F8F5F2] placeholder-white/30 text-[15px] py-4 px-2 resize-none max-h-32 min-h-[56px]"
                        :placeholder="isRecording ? 'Listening to your heart...' : 'Type a message or share a memory...'"
                        autocomplete="off"
                        rows="1"
                        @keydown.enter.prevent="$wire.sendMessage()"
                        @if($showSessionLimit) disabled @endif
                    ></textarea>

                    <button type="submit" 
                            class="flex-shrink-0 w-12 h-12 rounded-full bg-gradient-to-br from-[#D6B57A] to-[#B08E59] flex items-center justify-center text-[#0F172A] transition-all duration-300 hover:scale-105 active:scale-95 disabled:opacity-30 shadow-[0_0_20px_rgba(214,181,122,0.3)] mb-1 mr-1"
                            @if($showSessionLimit) disabled @endif 
                            wire:loading.attr="disabled">
                        <svg wire:loading.remove class="w-5 h-5 ml-1" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 12L3.269 3.126A59.768 59.768 0 0121.485 12 59.77 59.77 0 013.27 20.876L5.999 12zm0 0h7.5"/></svg>
                        <svg wire:loading class="w-5 h-5 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                    </button>
                </div>
            </form>
            <div class="flex items-center justify-center gap-2 mt-4">
                <svg class="w-3 h-3 text-white/20" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                <p class="text-[9px] text-white/30 uppercase tracking-[0.25em] font-bold">End-to-End Encrypted Memorial Session</p>
            </div>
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
                        if (el) {
                            el.scrollTop = el.scrollHeight;
                        }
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
