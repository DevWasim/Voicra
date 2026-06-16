<div class="flex flex-col h-screen bg-[#0a0f1e] text-gray-200" x-data="audioRecorder()">
    <div class="flex items-center px-4 py-4 md:px-8 border-b border-[#1e2a3a] bg-[#0a0f1e]/90 backdrop-blur sticky top-0 z-10 min-h-[72px]">
        <a href="{{ route('conversations.index') }}" class="mr-4 p-2 text-gray-400 hover:text-white transition cursor-pointer min-w-[44px] min-h-[44px] flex items-center justify-center rounded-lg hover:bg-[#1e2a3a]">
            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7" />
            </svg>
        </a>
        <div class="flex items-center">
            <div class="w-10 h-10 rounded-full bg-[#f59e0b] bg-opacity-20 flex items-center justify-center border border-[#f59e0b] border-opacity-30">
                <span class="text-[#f59e0b] font-bold">{{ strtoupper(substr($conversation->persona->name ?? '?', 0, 1)) }}</span>
            </div>
            <div class="ml-3">
                <h2 class="text-lg font-semibold text-white leading-tight">{{ $conversation->persona->name ?? 'Unknown' }}</h2>
                <p class="text-xs text-green-400">Online</p>
            </div>
        </div>
    </div>

    @if($voiceError)
        <div class="px-4 md:px-8 py-3 bg-amber-500/10 border-b border-amber-500/30 text-amber-300 text-sm flex items-center justify-between">
            <span>{{ $voiceError }}</span>
            <button wire:click="dismissVoiceError" class="ml-4 text-amber-400 hover:text-amber-200 cursor-pointer" aria-label="Dismiss">&times;</button>
        </div>
    @endif

    <div class="flex-1 overflow-y-auto p-4 md:p-8 space-y-6" id="messages-container">
        @foreach($conversation->messages as $message)
            @php
                $hasPlayableAudio = $message->audio_path && $message->audio_path !== 'error';
                $audioUrl = $hasPlayableAudio ? url('/audio-stream/' . $message->id) : null;
            @endphp
            <div class="flex w-full {{ $message->role === 'user' ? 'justify-end' : 'justify-start' }}" wire:key="msg-{{ $message->id }}">
                <div class="max-w-[80%] md:max-w-[60%] rounded-2xl p-4 {{ $message->role === 'user' ? 'bg-[#f59e0b] text-[#451a03] rounded-tr-sm' : 'bg-[#1e2a3a] text-gray-200 rounded-tl-sm border border-gray-700/50' }}">
                    @if($hasPlayableAudio)
                        <div class="flex items-center space-x-3 mb-2" x-data="audioPlayer('{{ $audioUrl }}')" data-message-id="{{ $message->id }}">
                            <button @click="togglePlay" class="w-10 h-10 rounded-full {{ $message->role === 'user' ? 'bg-[#451a03] text-[#f59e0b]' : 'bg-[#f59e0b] text-[#451a03]' }} flex items-center justify-center flex-shrink-0 transition-transform hover:scale-105 cursor-pointer min-w-[44px] min-h-[44px]">
                                <svg x-show="!isPlaying" class="w-5 h-5 ml-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM9.555 7.168A1 1 0 008 8v4a1 1 0 001.555.832l3-2a1 1 0 000-1.664l-3-2z" clip-rule="evenodd" />
                                </svg>
                                <svg x-show="isPlaying" class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20" style="display: none;">
                                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zM7 8a1 1 0 012 0v4a1 1 0 11-2 0V8zm5-1a1 1 0 00-1 1v4a1 1 0 102 0V8a1 1 0 00-1-1z" clip-rule="evenodd" />
                                </svg>
                            </button>
                            <div class="flex-1 h-2 bg-black/20 rounded-full overflow-hidden relative">
                                <div class="absolute top-0 left-0 h-full {{ $message->role === 'user' ? 'bg-[#451a03]' : 'bg-[#f59e0b]' }}" :style="`width: ${progress}%`"></div>
                            </div>
                            <span class="text-xs font-medium opacity-75" x-text="formatTime(duration)"></span>
                        </div>
                    @endif
                    <p class="text-base leading-relaxed">{{ $message->content }}</p>
                    <div class="mt-1 text-right">
                        <span class="text-[10px] opacity-60">{{ $message->created_at->format('g:i A') }}</span>
                    </div>
                </div>
            </div>
        @endforeach

        <div wire:loading wire:target="sendMessage" class="flex w-full justify-start">
            <div class="max-w-[60%] rounded-2xl p-4 bg-[#1e2a3a] text-gray-400 rounded-tl-sm border border-gray-700/50 flex items-center space-x-2">
                <span class="w-2 h-2 bg-[#f59e0b] rounded-full animate-bounce" style="animation-delay: 0ms"></span>
                <span class="w-2 h-2 bg-[#f59e0b] rounded-full animate-bounce" style="animation-delay: 150ms"></span>
                <span class="w-2 h-2 bg-[#f59e0b] rounded-full animate-bounce" style="animation-delay: 300ms"></span>
            </div>
        </div>
    </div>

    <div class="p-4 md:p-8 bg-[#0a0f1e] border-t border-[#1e2a3a]">
        <div class="max-w-3xl mx-auto flex items-center justify-center">
            <button
                @mousedown="startRecording"
                @mouseup="stopRecording"
                @mouseleave="stopRecording"
                @touchstart.prevent="startRecording"
                @touchend.prevent="stopRecording"
                :disabled="$wire.isProcessing"
                class="relative flex items-center justify-center w-20 h-20 rounded-full transition-all duration-300 shadow-lg cursor-pointer min-w-[80px] min-h-[80px] disabled:opacity-50 disabled:cursor-not-allowed"
                :class="isRecording ? 'bg-red-500 scale-110 shadow-red-500/50' : 'bg-[#f59e0b] hover:bg-[#d97706] shadow-[#f59e0b]/20'"
            >
                <span x-show="isRecording" class="absolute inset-0 rounded-full border-4 border-red-500 animate-ping opacity-75" style="display: none;"></span>
                <svg class="w-8 h-8 text-[#451a03]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z" />
                </svg>
            </button>
            <p class="ml-6 text-sm text-gray-400 font-medium" x-text="$wire.isProcessing ? 'Thinking...' : (isRecording ? 'Recording... Release to send' : 'Hold to speak')"></p>
        </div>
    </div>

    <script>
        document.addEventListener('alpine:init', () => {
            Alpine.data('audioPlayer', (url) => ({
                audio: null,
                isPlaying: false,
                progress: 0,
                duration: 0,
                init() {
                    this.audio = new Audio(url);
                    this.audio.addEventListener('timeupdate', () => {
                        if (this.audio.duration) {
                            this.progress = (this.audio.currentTime / this.audio.duration) * 100;
                        }
                    });
                    this.audio.addEventListener('loadedmetadata', () => {
                        this.duration = this.audio.duration;
                    });
                    this.audio.addEventListener('ended', () => {
                        this.isPlaying = false;
                        this.progress = 0;
                    });

                    // Auto-play this reply when the backend signals it is ready.
                    const mid = this.$el.getAttribute('data-message-id');
                    window.addEventListener('voicra-play', (e) => {
                        if (!e.detail || !e.detail.url) return;
                        if (e.detail.url === url || (mid && e.detail.url.indexOf(mid) !== -1)) {
                            this.audio.currentTime = 0;
                            this.audio.play().then(() => { this.isPlaying = true; }).catch(() => {});
                        }
                    });
                },
                togglePlay() {
                    if (this.isPlaying) {
                        this.audio.pause();
                        this.isPlaying = false;
                    } else {
                        this.audio.play().then(() => { this.isPlaying = true; }).catch(() => {});
                    }
                },
                formatTime(seconds) {
                    if (!seconds || isNaN(seconds)) return '0:00';
                    const mins = Math.floor(seconds / 60);
                    const secs = Math.floor(seconds % 60);
                    return `${mins}:${secs.toString().padStart(2, '0')}`;
                }
            }));

            Alpine.data('audioRecorder', () => ({
                isRecording: false,
                mediaRecorder: null,
                audioChunks: [],
                init() {
                    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
                        navigator.mediaDevices.getUserMedia({ audio: true })
                            .then(stream => {
                                this.mediaRecorder = new MediaRecorder(stream);
                                this.mediaRecorder.ondataavailable = e => {
                                    this.audioChunks.push(e.data);
                                };
                                this.mediaRecorder.onstop = () => {
                                    const audioBlob = new Blob(this.audioChunks, { type: 'audio/webm' });
                                    this.audioChunks = [];
                                    this.uploadAudio(audioBlob);
                                };
                            })
                            .catch(err => console.error("Microphone access denied:", err));
                    }
                },
                startRecording() {
                    if (this.$wire.isProcessing) return;
                    if (this.mediaRecorder && this.mediaRecorder.state === 'inactive') {
                        this.isRecording = true;
                        this.mediaRecorder.start();
                    }
                },
                stopRecording() {
                    if (this.mediaRecorder && this.mediaRecorder.state === 'recording') {
                        this.isRecording = false;
                        this.mediaRecorder.stop();
                    }
                },
                uploadAudio(blob) {
                    const file = new File([blob], "voice-message.webm", { type: "audio/webm" });
                    @this.upload('audioRecord', file, (uploadedFilename) => {
                        @this.call('sendMessage');
                    }, () => {
                        console.error("Upload failed");
                    });
                }
            }));
        });

        document.addEventListener('livewire:initialized', () => {
            const scrollToBottom = () => {
                setTimeout(() => {
                    const el = document.getElementById('messages-container');
                    if (el) el.scrollTop = el.scrollHeight;
                }, 100);
            };

            Livewire.on('message-sent', scrollToBottom);

            // Auto-play the cloned-voice reply as soon as the turn completes.
            Livewire.on('play-audio', (event) => {
                const url = Array.isArray(event) ? event[0]?.url : event?.url;
                if (url) {
                    setTimeout(() => {
                        window.dispatchEvent(new CustomEvent('voicra-play', { detail: { url } }));
                    }, 150);
                }
                scrollToBottom();
            });

            scrollToBottom();
        });
    </script>
</div>
