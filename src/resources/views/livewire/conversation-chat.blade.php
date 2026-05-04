<div class="voicra-chat" x-data="chatApp()" x-init="scrollToBottom()" wire:poll.5s="checkAudio">

    {{-- Session Limit Modal --}}
    @if($showSessionLimit)
    <div class="session-limit-overlay">
        <div class="session-limit-modal">
            <div class="limit-icon">🕊️</div>
            <h2>Take a break</h2>
            <p>{{ $sessionLimitMessage }}</p>
            <p class="limit-subtext">Grief needs rest too. Come back whenever you're ready.</p>
            <a href="{{ route('dashboard') }}" class="btn-primary">Return Home</a>
        </div>
    </div>
    @endif

    {{-- Grief Resource Nudge --}}
    @if($griefNudge)
    <div class="grief-nudge" x-show="showNudge" x-transition>
        <div class="nudge-content">
            <p>{{ $griefNudge['message'] }}</p>
            <div class="nudge-resources">
                @foreach($griefNudge['resources'] as $resource)
                <a href="{{ $resource['url'] }}" target="_blank" rel="noopener">
                    {{ $resource['name'] }}
                    @if(isset($resource['note']))
                    <span class="nudge-note">{{ $resource['note'] }}</span>
                    @endif
                </a>
                @endforeach
            </div>
            <button wire:click="dismissNudge" class="nudge-dismiss">Continue to conversation</button>
        </div>
    </div>
    @endif

    {{-- Warning Banner (first session) --}}
    @if($showWarningBanner)
    <div class="warning-banner" x-show="showWarning" x-transition.opacity>
        <div class="warning-inner">
            <span class="warning-icon">💜</span>
            <p>Voicra is an AI memorial. Responses are generated, not from the actual person. <strong>You are safe here.</strong></p>
            <button wire:click="dismissWarning" class="warning-dismiss">&times;</button>
        </div>
    </div>
    @endif

    {{-- Persona Header --}}
    <div class="chat-header">
        <div class="persona-avatar-container">
            <div class="persona-avatar breathing">
                @if($persona->profile_photo_path)
                <img src="@voicraUrl($persona->profile_photo_path)" 
                     alt="{{ $persona->name }}"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex'">
                <div class="avatar-placeholder" style="display: none;">{{ substr($persona->name, 0, 1) }}</div>
                @else
                <div class="avatar-placeholder">{{ substr($persona->name, 0, 1) }}</div>
                @endif
            </div>
            <div class="persona-info">
                <h2>{{ $persona->name }}</h2>
                <span class="persona-relationship">Your {{ $persona->relationship }}</span>
            </div>
        </div>
        <button wire:click="endConversation" class="btn-end-chat" title="End conversation">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
        </button>
    </div>

    {{-- Messages Feed --}}
    <div class="chat-messages" id="chat-messages" x-ref="chatMessages">
        @forelse($messages as $msg)
        <div class="message message-{{ $msg['role'] }}" wire:key="msg-{{ $msg['id'] }}">
            <div class="message-bubble">
                <p>{!! nl2br(e($msg['content'])) !!}</p>

                {{-- Confidence Badge (persona messages only) --}}
                @if($msg['role'] === 'persona' && $msg['confidence_score'] !== null)
                <div class="confidence-badge" style="--badge-color: {{ $msg['confidence_color'] }}" x-data="{ showTooltip: false }">
                    <button @mouseenter="showTooltip = true" @mouseleave="showTooltip = false" class="badge-trigger">
                        {{ round($msg['confidence_score'] * 100) }}%
                    </button>
                    <div x-show="showTooltip" x-transition class="badge-tooltip">
                        This response is based on {{ $msg['chunks_used'] ?? 0 }} memories
                        @if($msg['confidence_score'] < 0.7)
                        — below 70% means limited data was available on this topic
                        @endif
                    </div>
                </div>
                @endif

                {{-- Audio Play Button --}}
                @if($msg['audio_path'])
                <button class="audio-play-btn" @click="playMessageAudio('{{ $msg['id'] }}')" title="Listen">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor"><path d="M8 5v14l11-7z"/></svg>
                </button>
                @endif
            </div>
            <span class="message-time">{{ $msg['created_at'] }}</span>
        </div>
        @empty
        <div class="chat-empty">
            <p>Say hello to {{ $persona->name }}...</p>
        </div>
        @endforelse

        {{-- Typing Indicator --}}
        @if($isTyping)
        <div class="message message-persona typing-indicator">
            <div class="message-bubble">
                <div class="typing-dots">
                    <span></span><span></span><span></span>
                </div>
            </div>
        </div>
        @endif
    </div>

    {{-- Input Area --}}
    <div class="chat-input-area">
        <form wire:submit="sendMessage" class="chat-form">
            <div class="input-wrapper">
                <input
                    type="text"
                    wire:model="messageInput"
                    :placeholder="isRecording ? 'Listening...' : 'Type a message...'"
                    class="chat-input"
                    autocomplete="off"
                    @keydown.enter="$wire.sendMessage()"
                    @if($showSessionLimit) disabled @endif
                >
                <button type="button" class="mic-btn" @click="toggleSpeechRecognition()" title="Voice input" :class="{ 'mic-active': isRecording }">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/>
                        <path d="M19 10v2a7 7 0 0 1-14 0v-2"/>
                        <line x1="12" y1="19" x2="12" y2="23"/>
                        <line x1="8" y1="23" x2="16" y2="23"/>
                    </svg>
                </button>
                <button type="submit" class="send-btn" @if($showSessionLimit) disabled @endif wire:loading.attr="disabled">
                    <svg wire:loading.remove width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/></svg>
                    <svg wire:loading width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="animate-spin"><path d="M12 2v4m0 12v4M4.93 4.93l2.83 2.83m8.48 8.48l2.83 2.83M2 12h4m12 0h4M4.93 19.07l2.83-2.83m8.48-8.48l2.83-2.83"/></svg>
                </button>
            </div>
        </form>
    </div>

    {{-- Hidden Audio Player --}}
    <audio x-ref="audioPlayer" @ended="isPlaying = false"></audio>

    <script>
        function chatApp() {
            return {
                isRecording: false,
                isPlaying: false,
                showWarning: true,
                showNudge: true,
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
                    fetch(`/api/conversations/{{ $conversation?->id }}/audio/${messageId}`, {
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
                    });
                }
            };
        }
    </script>
</div>
