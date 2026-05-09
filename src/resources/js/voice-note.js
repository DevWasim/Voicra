import VoicraLiveCall from './live-call.js';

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

        currentMsgId: null,
        isUserMessage: false,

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

        playMessageAudio(msgId, isUserMessage = false) {
            this.isUserMessage = isUserMessage;
            this.currentMsgId = msgId;
            fetch(`/api/conversations/${conversationId}/audio/${msgId}`, {
                headers: { 'Accept': 'application/json' }
            })
            .then(r => r.json())
            .then(data => {
                if (data.audio_url) this.playAudioUrl(data.audio_url, msgId);
            });
        },

        playAudioUrl(url, msgId = 'external') {
            if (this.currentAudio) {
                this.currentAudio.pause();
                if (this.animFrameId) cancelAnimationFrame(this.animFrameId);
                this.currentAudio = null;
            }

            this.currentMsgId = msgId;
            this.currentAudio = new Audio(url);
            this.isPlaying = true;

            const formatTime = (seconds) => {
                if (isNaN(seconds) || !isFinite(seconds)) return "0:00";
                const m = Math.floor(seconds / 60);
                const s = Math.floor(seconds % 60);
                return `${m}:${s.toString().padStart(2, '0')}`;
            };

            const scrubber = document.getElementById(`scrubber-${msgId}`);
            const timeCurrent = document.getElementById(`time-current-${msgId}`);
            const timeTotal = document.getElementById(`time-total-${msgId}`);
            const avatar = document.getElementById('persona-avatar');
            const themeColor = this.isUserMessage ? '#8fada8' : '#c9956c';

            this.currentAudio.addEventListener('loadedmetadata', () => {
                if (timeTotal) timeTotal.textContent = formatTime(this.currentAudio.duration);
            });

            this.currentAudio.addEventListener('timeupdate', () => {
                if (!this.currentAudio) return;
                const pct = (this.currentAudio.currentTime / this.currentAudio.duration) * 100;
                if (scrubber) {
                    scrubber.value = pct || 0;
                    scrubber.style.background = `linear-gradient(to right, ${themeColor} ${pct}%, rgba(245,240,232,0.2) ${pct}%)`;
                }
                if (timeCurrent) {
                    timeCurrent.textContent = formatTime(this.currentAudio.currentTime);
                }
            });

            if (scrubber) {
                scrubber.addEventListener('input', (e) => {
                    if (this.currentAudio && this.currentAudio.duration) {
                        this.currentAudio.currentTime = (e.target.value / 100) * this.currentAudio.duration;
                    }
                });
            }

            this.currentAudio.addEventListener('play', () => {
                if (avatar && !this.isUserMessage) avatar.classList.add('animate-breathe');
            });

            this.currentAudio.addEventListener('pause', () => {
                if (avatar) avatar.classList.remove('animate-breathe');
            });

            this.currentAudio.addEventListener('ended', () => {
                this.isPlaying = false;
                if (avatar) avatar.classList.remove('animate-breathe');
                if (this.animFrameId) cancelAnimationFrame(this.animFrameId);
                this.drawStaticWaveform(msgId);
            });

            if (!this.audioContext) {
                this.audioContext = new (window.AudioContext || window.webkitAudioContext)();
            }
            if (this.audioContext.state === 'suspended') {
                this.audioContext.resume();
            }

            const source = this.audioContext.createMediaElementSource(this.currentAudio);
            
            if (!this.analyserNode) {
                this.analyserNode = this.audioContext.createAnalyser();
                this.analyserNode.fftSize = 256;
                this.analyserNode.connect(this.audioContext.destination);
            }
            
            source.connect(this.analyserNode);

            this.currentAudio.play().then(() => {
                this.animateWaveform(msgId);
            }).catch(e => console.error("Audio play failed:", e));
        },

        drawStaticWaveform(msgId) {
            const canvas = document.getElementById(`waveform-${msgId}`);
            if (!canvas) return;
            const ctx = canvas.getContext('2d');
            ctx.clearRect(0, 0, canvas.width, canvas.height);
            
            const barWidth = (canvas.width / 128) * 2.5;
            ctx.fillStyle = 'rgba(201,149,108,0.3)';
            
            for (let i = 0; i < 128; i++) {
                ctx.fillRect(i * barWidth, canvas.height - 4, barWidth - 2, 4);
            }
        },

        animateWaveform(msgId) {
            if (!this.analyserNode || !this.isPlaying || this.currentMsgId !== msgId) return;
            
            const canvas = document.getElementById(`waveform-${msgId}`);
            if (!canvas) {
                this.animFrameId = requestAnimationFrame(() => this.animateWaveform(msgId));
                return;
            }
            
            const ctx = canvas.getContext('2d');
            const dataArray = new Uint8Array(this.analyserNode.frequencyBinCount);
            this.analyserNode.getByteFrequencyData(dataArray);

            ctx.clearRect(0, 0, canvas.width, canvas.height);

            const barWidth = (canvas.width / dataArray.length) * 2.5;
            ctx.fillStyle = this.isUserMessage ? '#8fada8' : '#c9956c';

            for (let i = 0; i < dataArray.length; i++) {
                const h = (dataArray[i] / 255) * canvas.height;
                const x = i * barWidth;
                const y = canvas.height - h;
                ctx.fillRect(x, y, barWidth - 2, h);
            }

            this.animFrameId = requestAnimationFrame(() => this.animateWaveform(msgId));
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
            Livewire.on('play-audio', ({ url }) => this.playAudioUrl(url, 'external'));
            this.setupEcho();

            const startCallBtn = document.getElementById('voicra-start-call-btn');
            if (startCallBtn) {
                startCallBtn.addEventListener('click', () => {
                    window.voicraLiveCallInstance = new VoicraLiveCall({
                        personaId: window.voicraPersonaId,
                        userId: window.voicraUserId,
                        personaName: window.voicraPersonaName,
                        personaAvatarUrl: window.voicraPersonaAvatarUrl,
                        elevenVoiceId: window.voicraElevenVoiceId,
                        reverbKey: window.voicraReverbKey,
                        reverbHost: window.voicraReverbHost,
                        reverbPort: window.voicraReverbPort,
                        sanctumToken: window.voicraSanctumToken
                    });
                    window.voicraLiveCallInstance.init();
                    window.voicraLiveCallInstance.startCall();
                });
            }
        },

        destroy() {
            if (window.voicraLiveCallInstance) {
                window.voicraLiveCallInstance.destroy();
                window.voicraLiveCallInstance = null;
            }
            if (this.animFrameId) cancelAnimationFrame(this.animFrameId);
            if (this.currentAudio) {
                this.currentAudio.pause();
                this.currentAudio.src = '';
            }
            if (this.audioContext && this.audioContext.state !== 'closed') {
                this.audioContext.close();
            }
        }
    };
};
