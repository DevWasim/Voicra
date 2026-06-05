import VoicraLiveCall from './live-call.js';

/*
TRANSCRIPTION: Using browser Web Speech API (free, zero cost). To switch to Whisper for higher accuracy, set TRANSCRIPTION_ENGINE=whisper in admin settings and ensure the Whisper Docker container is running
*/

/**
 * Voicra Voice Note Engine
 * Web Speech API capture, waveform visualization, Echo real-time delivery
 */

/* ──────────────────────────────────────────────────────────
   voiceBubble — WhatsApp-style per-bubble Alpine component
   ────────────────────────────────────────────────────────── */
window.voiceBubble = function(msgId, audioSrc, durationSec, isSent) {
    return {
        msgId: msgId,
        audioSrc: audioSrc,
        totalDuration: durationSec || 0,
        isSent: isSent,
        playing: false,
        elapsed: 0,
        progress: 0,
        bars: [],
        _tickInterval: null,
        timeDisplay: '0:00 / 0:00',

        init() {
            // Generate deterministic waveform bars seeded from msgId
            this.bars = this._generateBars(msgId, 35);
            this._updateTimeDisplay();

            // Listen for audio metadata to get accurate duration
            const audio = this.$refs.audio;
            if (audio) {
                audio.addEventListener('loadedmetadata', () => {
                    if (audio.duration && isFinite(audio.duration)) {
                        this.totalDuration = audio.duration;
                        this._updateTimeDisplay();
                    }
                });

                audio.addEventListener('ended', () => {
                    this.playing = false;
                    this.elapsed = 0;
                    this.progress = 0;
                    this._stopTick();
                    this._updateTimeDisplay();
                });

                audio.addEventListener('pause', () => {
                    if (!audio.ended) {
                        this.playing = false;
                        this._stopTick();
                    }
                });

                audio.addEventListener('error', () => {
                    this.playing = false;
                    this._stopTick();
                    this.timeDisplay = 'Error';
                });
            }
        },

        togglePlay() {
            const audio = this.$refs.audio;
            if (!audio) return;

            if (this.playing) {
                audio.pause();
                this.playing = false;
                this._stopTick();
            } else {
                // Dispatch global event to pause all other audio
                this.$dispatch('audio-play', { msgId: this.msgId });

                audio.play().then(() => {
                    this.playing = true;
                    this._startTick();
                }).catch(e => {
                    console.error('Audio play failed:', e);
                    this.playing = false;
                });
            }
        },

        handleGlobalPlay(detail) {
            // Another bubble started playing — pause this one
            if (detail.msgId !== this.msgId && this.playing) {
                const audio = this.$refs.audio;
                if (audio) audio.pause();
                this.playing = false;
                this._stopTick();
            }
        },

        seekFromClick(event) {
            const audio = this.$refs.audio;
            if (!audio || !audio.duration) return;

            const waveEl = event.currentTarget;
            const rect = waveEl.getBoundingClientRect();
            const clickX = event.clientX - rect.left;
            const pct = Math.max(0, Math.min(1, clickX / rect.width));

            audio.currentTime = pct * audio.duration;
            this.elapsed = audio.currentTime;
            this.progress = pct;
            this._updateTimeDisplay();
        },

        _startTick() {
            this._stopTick();
            this._tickInterval = setInterval(() => {
                const audio = this.$refs.audio;
                if (!audio || audio.paused || audio.ended) {
                    this._stopTick();
                    return;
                }
                this.elapsed = audio.currentTime;
                this.progress = audio.duration ? (audio.currentTime / audio.duration) : 0;
                this._updateTimeDisplay();
            }, 100);
        },

        _stopTick() {
            if (this._tickInterval) {
                clearInterval(this._tickInterval);
                this._tickInterval = null;
            }
        },

        _updateTimeDisplay() {
            const e = this._formatTime(this.elapsed);
            const t = this._formatTime(this.totalDuration);
            this.timeDisplay = `${e} / ${t}`;
        },

        _formatTime(seconds) {
            if (isNaN(seconds) || !isFinite(seconds) || seconds < 0) return '0:00';
            const m = Math.floor(seconds / 60);
            const s = Math.floor(seconds % 60);
            return `${m}:${s.toString().padStart(2, '0')}`;
        },

        _generateBars(seed, count) {
            // Simple deterministic pseudo-random from string hash
            let hash = 0;
            const str = String(seed);
            for (let i = 0; i < str.length; i++) {
                hash = ((hash << 5) - hash) + str.charCodeAt(i);
                hash |= 0;
            }
            const bars = [];
            for (let i = 0; i < count; i++) {
                hash = ((hash * 1103515245) + 12345) & 0x7fffffff;
                // Heights between 8px and 28px
                bars.push(8 + (hash % 21));
            }
            return bars;
        }
    };
};


/* ──────────────────────────────────────────────────────────
   voiceNoteApp — Main chat-level Alpine component
   Handles recording, submission, Echo, live call init
   ────────────────────────────────────────────────────────── */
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

        // Audio playback (kept for text-message inline audio players in conversation-chat.blade.php)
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
            toast.style.backgroundColor = '#F59E0B';
            toast.style.color = '#1E293B';
            toast.style.padding = '12px 24px';
            toast.style.borderRadius = '30px';
            toast.style.fontSize = '14px';
            toast.style.fontWeight = '600';
            toast.style.zIndex = '9999';
            toast.style.opacity = '0';
            toast.style.transition = 'all 0.3s ease-out';
            toast.style.boxShadow = '0 10px 25px rgba(245,158,11,0.3)';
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
                const inputEl = document.querySelector('textarea[wire\\:model="messageInput"]');
                if (inputEl) inputEl.focus();
                return;
            }

            try {
                this.recordingSeconds = 0;
                this.finalTranscript = null;
                this.finalConfidence = null;
                this.recordedAudioBlob = null;

                // ─── 1. Start MediaRecorder to capture actual voice audio ───
                navigator.mediaDevices.getUserMedia({
                    audio: {
                        channelCount: 1,
                        echoCancellation: true,
                        noiseSuppression: true,
                        autoGainControl: true,
                    }
                }).then((stream) => {
                    this.mediaStream = stream;
                    this.audioChunks = [];

                    const mimeType = MediaRecorder.isTypeSupported('audio/webm;codecs=opus')
                        ? 'audio/webm;codecs=opus'
                        : 'audio/webm';
                    this.mediaRecorder = new MediaRecorder(stream, { mimeType });

                    this.mediaRecorder.ondataavailable = (e) => {
                        if (e.data && e.data.size > 0) {
                            this.audioChunks.push(e.data);
                        }
                    };

                    this.mediaRecorder.onstop = () => {
                        // Build the audio blob from recorded chunks
                        if (this.audioChunks.length > 0) {
                            this.recordedAudioBlob = new Blob(this.audioChunks, { type: mimeType });
                        }
                        // Clean up the media stream
                        if (this.mediaStream) {
                            this.mediaStream.getTracks().forEach(t => t.stop());
                            this.mediaStream = null;
                        }
                        // Now submit both transcript + audio
                        this._submitVoiceNote();
                    };

                    this.mediaRecorder.start(250); // collect chunks every 250ms
                }).catch((err) => {
                    console.error('Microphone access failed:', err);
                    this.showToast("Microphone access denied — please allow access in your browser settings", 3000);
                });

                // ─── 2. Start Speech Recognition for live transcript ────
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
                    }
                };

                this.recognition.onend = () => {
                    clearInterval(this.recordingTimer);
                    this.isRecording = false;

                    const inputEl = document.querySelector('textarea[wire\\:model="messageInput"]');
                    if (inputEl) inputEl.style.opacity = '1';

                    // Stop MediaRecorder — its onstop handler will call _submitVoiceNote
                    if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') {
                        this.mediaRecorder.stop();
                    } else {
                        // MediaRecorder wasn't running — submit with transcript only
                        this._submitVoiceNote();
                    }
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
                    // Stop MediaRecorder on error too
                    if (this.mediaRecorder && this.mediaRecorder.state !== 'inactive') {
                        this.mediaRecorder.stop();
                    }
                };

                this.recognition.start();
                this.isRecording = true;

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

        /**
         * Submit the captured voice note (audio blob + transcript) to the backend.
         * Called after both MediaRecorder and SpeechRecognition have finished.
         */
        _submitVoiceNote() {
            const inputEl = document.querySelector('textarea[wire\\:model="messageInput"]');

            // Capture values immediately before any async operations
            const transcript = this.finalTranscript;
            const confidence = this.finalConfidence || 1.0;
            const audioBlob = this.recordedAudioBlob;

            // Clear state synchronously to prevent double-submit
            this.finalTranscript = null;
            this.finalConfidence = null;
            this.recordedAudioBlob = null;

            if (transcript && transcript.trim().length > 0) {
                this.isProcessingVoice = true;

                // Convert audio blob to base64 if we have one
                if (audioBlob && audioBlob.size > 0) {
                    const reader = new FileReader();
                    reader.onloadend = () => {
                        const audioBase64 = reader.result; // data:audio/webm;base64,...
                        this.$wire.handleVoiceText(
                            transcript,
                            confidence,
                            personaId,
                            audioBase64
                        );
                        if (inputEl) {
                            inputEl.value = '';
                            inputEl.dispatchEvent(new Event('input'));
                        }
                    };
                    reader.readAsDataURL(audioBlob);
                } else {
                    // No audio blob — send transcript only
                    this.$wire.handleVoiceText(
                        transcript,
                        confidence,
                        personaId
                    );
                    if (inputEl) {
                        inputEl.value = '';
                        inputEl.dispatchEvent(new Event('input'));
                    }
                }
            } else {
                this.showToast("Couldn't hear that clearly — please try again or type your message", 2000);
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

        /**
         * Play inline audio for text-type persona messages (non voice_note messages
         * that still have audio_path/audio_url). These still use the old canvas waveform.
         */
        playMessageAudio(msgId, isUserMessage = false) {
            this.isUserMessage = isUserMessage;
            this.currentMsgId = msgId;

            // Dispatch global pause event so voice bubbles also pause
            window.dispatchEvent(new CustomEvent('audio-play', { detail: { msgId: '__inline_' + msgId } }));

            this.playAudioUrl(`/audio-stream/${msgId}`, msgId);
        },

        playAudioUrl(url, msgId = 'external') {
            if (this.currentAudio) {
                this.currentAudio.pause();
                this.currentAudio.src = '';
                if (this.animFrameId) cancelAnimationFrame(this.animFrameId);
                this.currentAudio = null;
            }

            this.currentMsgId = msgId;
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
            const themeColor = this.isUserMessage ? '#7C3AED' : '#F59E0B';

            // Use the hidden <audio> element or create a new one
            this.currentAudio = new Audio();
            // Important: do NOT use crossOrigin='anonymous' because the audio-stream route requires session cookies
            // this.currentAudio.crossOrigin = 'use-credentials';
            this.currentAudio.preload = 'auto';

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
                scrubber.oninput = (e) => {
                    if (this.currentAudio && this.currentAudio.duration) {
                        this.currentAudio.currentTime = (e.target.value / 100) * this.currentAudio.duration;
                    }
                };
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
            });

            this.currentAudio.addEventListener('error', (e) => {
                console.error('Audio load error:', this.currentAudio.error);
                this.isPlaying = false;
                if (timeCurrent) timeCurrent.textContent = 'Error';
            });

            // Set source and play
            this.currentAudio.src = url;
            this.currentAudio.play().then(() => {
                console.log('Audio playing:', url);
            }).catch(e => {
                console.error("Audio play failed:", e);
                this.isPlaying = false;
            });
        },

        setupEcho() {
            if (!window.Echo || !conversationId) return;

            window.Echo.private(`conversation.${conversationId}`)
                .listen('.voice.response.ready', (e) => {
                    this.isProcessingVoice = false;
                    this.$wire.set('isProcessingVoiceNote', false);
                    this.$wire.loadMessages();
                    this.$nextTick(() => {
                        this.scrollToBottom();
                        if (e.audioUrl) {
                            // Auto-play the cloned voice response
                            setTimeout(() => this.playAudioUrl(e.audioUrl, e.messageId || 'external'), 500);
                        }
                    });
                })
                .listen('.voice.note.error', (e) => {
                    this.isProcessingVoice = false;
                    this.$wire.set('voiceNoteError', e.errorMessage);
                    this.$wire.set('isProcessingVoiceNote', false);
                });
        },

        _initialized: false,

        init() {
            if (this._initialized) return;
            this._initialized = true;

            Livewire.on('scroll-to-bottom', () => this.scrollToBottom());
            Livewire.on('voice-processing-complete', () => {
                this.isProcessingVoice = false;
            });
            Livewire.on('play-audio', (data) => {
                this.isProcessingVoice = false;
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
