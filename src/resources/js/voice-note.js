/**
 * Voicra Voice Note Engine
 * MediaRecorder capture, waveform visualization, Echo real-time delivery
 */
window.voiceNoteApp = function(conversationId, personaId) {
    return {
        // Recording state
        isRecording: false,
        isPlaying: false,
        isProcessingVoice: false,
        mediaRecorder: null,
        audioChunks: [],
        recordingTimer: null,
        recordingSeconds: 0,
        maxDuration: 60,

        // Audio playback
        currentAudio: null,
        audioContext: null,
        analyserNode: null,
        animFrameId: null,

        // Waveform
        waveformBars: new Array(32).fill(4),

        scrollToBottom() {
            this.$nextTick(() => {
                const el = this.$refs.chatMessages;
                if (el) el.scrollTop = el.scrollHeight;
            });
        },

        async startRecording() {
            try {
                const stream = await navigator.mediaDevices.getUserMedia({
                    audio: {
                        channelCount: 1,
                        sampleRate: 16000,
                        echoCancellation: true,
                        noiseSuppression: true
                    }
                });

                this.audioChunks = [];
                this.recordingSeconds = 0;
                this.mediaRecorder = new MediaRecorder(stream, {
                    mimeType: MediaRecorder.isTypeSupported('audio/webm;codecs=opus')
                        ? 'audio/webm;codecs=opus' : 'audio/webm'
                });

                this.mediaRecorder.ondataavailable = (e) => {
                    if (e.data.size > 0) this.audioChunks.push(e.data);
                };

                this.mediaRecorder.onstop = () => {
                    stream.getTracks().forEach(t => t.stop());
                    clearInterval(this.recordingTimer);
                    this.processRecording();
                };

                this.mediaRecorder.start();
                this.isRecording = true;

                // Auto-stop after max duration
                this.recordingTimer = setInterval(() => {
                    this.recordingSeconds++;
                    if (this.recordingSeconds >= this.maxDuration) {
                        this.stopRecording();
                    }
                }, 1000);

            } catch (err) {
                console.error('Microphone access denied:', err);
                alert('Please allow microphone access to send voice notes.');
            }
        },

        stopRecording() {
            if (this.mediaRecorder && this.mediaRecorder.state === 'recording') {
                this.mediaRecorder.stop();
                this.isRecording = false;
            }
        },

        toggleRecording() {
            if (this.isRecording) {
                this.stopRecording();
            } else {
                this.startRecording();
            }
        },

        processRecording() {
            if (this.audioChunks.length === 0) return;

            const blob = new Blob(this.audioChunks, { type: 'audio/webm;codecs=opus' });
            const reader = new FileReader();

            reader.onloadend = () => {
                this.isProcessingVoice = true;
                this.$wire.handleVoiceNote(reader.result);
            };

            reader.readAsDataURL(blob);
        },

        playMessageAudio(msgId) {
            fetch(`/api/conversations/${conversationId}/audio/${msgId}`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.audio_url) this.playAudioUrl(data.audio_url);
            });
        },

        playAudioUrl(url) {
            if (this.currentAudio) {
                this.currentAudio.pause();
                this.currentAudio = null;
            }

            this.currentAudio = new Audio(url);
            this.isPlaying = true;

            // Web Audio API for waveform
            if (!this.audioContext) {
                this.audioContext = new (window.AudioContext || window.webkitAudioContext)();
            }

            const source = this.audioContext.createMediaElementSource(this.currentAudio);
            this.analyserNode = this.audioContext.createAnalyser();
            this.analyserNode.fftSize = 64;
            source.connect(this.analyserNode);
            this.analyserNode.connect(this.audioContext.destination);

            this.currentAudio.play();
            this.animateWaveform();

            this.currentAudio.onended = () => {
                this.isPlaying = false;
                cancelAnimationFrame(this.animFrameId);
                this.waveformBars = new Array(32).fill(4);
            };
        },

        animateWaveform() {
            if (!this.analyserNode || !this.isPlaying) return;
            const data = new Uint8Array(this.analyserNode.frequencyBinCount);
            this.analyserNode.getByteFrequencyData(data);
            this.waveformBars = Array.from(data).slice(0, 32).map(v => Math.max(4, (v / 255) * 40));
            this.animFrameId = requestAnimationFrame(() => this.animateWaveform());
        },

        setupEcho() {
            if (!window.Echo || !conversationId) return;

            window.Echo.private(`conversation.${conversationId}`)
                .listen('.voice.response.ready', (e) => {
                    this.isProcessingVoice = false;
                    this.$wire.loadMessages();
                    this.$nextTick(() => {
                        this.scrollToBottom();
                        if (e.audioUrl) {
                            setTimeout(() => this.playAudioUrl(e.audioUrl), 500);
                        }
                    });
                })
                .listen('.voice.note.error', (e) => {
                    this.isProcessingVoice = false;
                    this.$wire.set('voiceNoteError', e.errorMessage);
                    this.$wire.set('isProcessingVoiceNote', false);
                });
        },

        init() {
            Livewire.on('scroll-to-bottom', () => this.scrollToBottom());
            Livewire.on('play-audio', ({ url }) => this.playAudioUrl(url));
            this.setupEcho();
        }
    };
};
