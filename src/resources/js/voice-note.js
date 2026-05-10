import VoicraLiveCall from './live-call.js';

/*
TRANSCRIPTION: Using browser Web Speech API (free, zero cost). To switch to Whisper for higher accuracy, set TRANSCRIPTION_ENGINE=whisper in admin settings and ensure the Whisper Docker container is running
*/

/**
 * Voicra Voice Note Engine
 * Web Speech API capture, waveform visualization, Echo real-time delivery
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

        recognition: null,

        showToast(message, duration = 2500, withLink = false) {
            const toast = document.createElement('div');
            toast.style.position = 'fixed';
            toast.style.bottom = '100px';
            toast.style.left = '50%';
            toast.style.transform = 'translate(-50%, 20px)';
            toast.style.backgroundColor = '#c9956c';
            toast.style.color = '#1E293B';
            toast.style.padding = '12px 24px';
            toast.style.borderRadius = '30px';
            toast.style.fontSize = '14px';
            toast.style.fontWeight = '600';
            toast.style.zIndex = '9999';
            toast.style.opacity = '0';
            toast.style.transition = 'all 0.3s ease-out';
            toast.style.boxShadow = '0 10px 25px rgba(201,149,108,0.3)';
            toast.style.display = 'flex';
            toast.style.alignItems = 'center';
            toast.style.gap = '8px';
            toast.innerHTML = withLink ? `<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"></path></svg> <span>${message}</span>` : message;
            
            document.body.appendChild(toast);
            
            requestAnimationFrame(() => {
                toast.style.opacity = '1';
                toast.style.transform = 'translate(-50%, 0)';
            });

            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translate(-50%, -20px)';
                setTimeout(() => toast.remove(), 300);
            }, duration);
        },

        startRecording() {
            const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
            if (!SpeechRecognition) {
                this.showToast("Your browser doesn't support voice input — please type your message instead", 4000);
                // Reveal text input automatically (it's always visible in this design, so focus it)
                const inputEl = document.querySelector('textarea[wire\\:model="messageInput"]');
                if (inputEl) inputEl.focus();
                return;
            }

            try {
                this.recordingSeconds = 0;
                this.recognition = new SpeechRecognition();
                this.recognition.continuous = false;
                this.recognition.interimResults = true;
                this.recognition.lang = navigator.language || 'en-US';
                this.recognition.maxAlternatives = 1;

                this.recognition.onresult = (event) => {
                    const lastResult = event.results[event.results.length - 1];
                    const transcript = lastResult[0].transcript;
                    const confidence = lastResult[0].confidence;
                    
                    const inputEl = document.querySelector('textarea[wire\\:model="messageInput"]');
                    if (inputEl) {
                        inputEl.value = transcript;
                        inputEl.style.opacity = lastResult.isFinal ? '1' : '0.6';
                        inputEl.dispatchEvent(new Event('input'));
                    }

                    if (lastResult.isFinal) {
                        this.finalTranscript = transcript;
                        this.finalConfidence = confidence;
                        this.recognition.stop();
                    }
                };

                this.recognition.onend = () => {
                    clearInterval(this.recordingTimer);
                    this.isRecording = false;
                    
                    const inputEl = document.querySelector('textarea[wire\\:model="messageInput"]');
                    if (inputEl) inputEl.style.opacity = '1';

                    if (this.finalTranscript && this.finalTranscript.trim().length > 0) {
                        this.isProcessingVoice = true;
                        this.$wire.handleVoiceText(this.finalTranscript, this.finalConfidence || 1.0, personaId);
                        if (inputEl) {
                            inputEl.value = '';
                            inputEl.dispatchEvent(new Event('input'));
                        }
                    } else {
                        this.showToast("Couldn't hear that clearly — please try again or type your message", 2000);
                    }
                    this.finalTranscript = null;
                    this.finalConfidence = null;
                };

                this.recognition.onerror = (event) => {
                    clearInterval(this.recordingTimer);
                    this.isRecording = false;
                    if (event.error === 'no-speech') {
                        this.showToast("No speech detected — tap the mic and speak clearly", 2500);
                    } else if (event.error === 'audio-capture') {
                        this.showToast("Microphone not found — please check your device settings", 2500);
                    } else if (event.error === 'not-allowed') {
                        this.showToast("Microphone permission denied — please allow access in your browser settings", 2500, true);
                    } else if (event.error === 'network') {
                        this.showToast("Network error during voice recognition — please check your connection", 2500);
                    }
                };

                this.recognition.start();
                this.isRecording = true;
                this.finalTranscript = null;
                this.finalConfidence = null;

                // Auto-stop after max duration
                this.recordingTimer = setInterval(() => {
                    this.recordingSeconds++;
                    if (this.recordingSeconds >= this.maxDuration) {
                        this.stopRecording();
                    }
                }, 1000);

            } catch (err) {
                console.error('Speech recognition error:', err);
                this.showToast("Failed to start voice recognition.", 2500);
            }
        },

        stopRecording() {
            if (this.recognition && this.isRecording) {
                this.recognition.stop();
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
            Livewire.on('play-audio', (data) => {
                const url = Array.isArray(data) ? data[0]?.url : data?.url;
                if (url) this.playAudioUrl(url, 'external');
            });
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
