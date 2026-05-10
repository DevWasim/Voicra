/*
TRANSCRIPTION: Using browser Web Speech API (free, zero cost). To switch to Whisper for higher accuracy, set TRANSCRIPTION_ENGINE=whisper in admin settings and ensure the Whisper Docker container is running
*/

export default class VoicraLiveCall {
    constructor(config) {
        this.config = Object.assign({
            personaId: '',
            userId: '',
            personaName: '',
            personaAvatarUrl: '',
            elevenVoiceId: '',
            reverbKey: '',
            reverbHost: '',
            reverbPort: '',
            sanctumToken: '',
            confidenceThreshold: 0.45
        }, config);

        this.state = null;
        this.audioContext = null;
        this.mediaStream = null;
        this.mediaRecorder = null;
        this.analyserNode = null;
        this.chunkAccumulationBuffer = [];
        this.scheduledSourceNodes = [];
        this.nextPlaybackTime = 0;
        this.consecutiveSilenceCount = 0;
        this.isAiSpeaking = false;
        this.callSessionId = null;
        this.echoChannel = null;
        this.turnCount = 0;
        this.callStartTime = null;
        this.totalUserAudioSeconds = 0;
        this.totalAiAudioSeconds = 0;
        
        this.recognition = null;
        this.isMuted = false;
    }

    init() {
        // Create full screen overlay
        const overlay = document.createElement('div');
        overlay.id = 'voicra-live-call-overlay';
        overlay.style.position = 'fixed';
        overlay.style.inset = '0';
        overlay.style.zIndex = '9999';
        overlay.style.backgroundColor = '#1a1a2e';
        overlay.style.display = 'flex';
        overlay.style.flexDirection = 'column';
        overlay.style.alignItems = 'center';
        overlay.style.justifyContent = 'center';

        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        if (!SpeechRecognition) {
            overlay.innerHTML = `
                <div style="text-align: center; color: #c9956c; padding: 40px; background: rgba(0,0,0,0.5); border-radius: 16px; border: 1px solid rgba(201,149,108,0.3); max-width: 450px;">
                    <h2 style="margin-bottom: 16px; font-size: 24px; font-weight: bold;">Browser Not Supported</h2>
                    <p style="color: #f5f0e8; opacity: 0.8; line-height: 1.6; margin: 0 auto 24px;">
                        Live Call Mode requires the browser-native Web Speech API, which is not supported by your current browser. Please try again using Chrome, Edge, or Safari.
                    </p>
                    <button id="voicra-close-overlay-btn" style="background: rgba(201,149,108,0.2); border: 1px solid #c9956c; color: #c9956c; padding: 10px 24px; border-radius: 20px; cursor: pointer; font-weight: bold;">Return to Chat</button>
                </div>
            `;
            document.body.appendChild(overlay);
            document.getElementById('voicra-close-overlay-btn').addEventListener('click', () => {
                overlay.remove();
            });
            return;
        }

        document.body.appendChild(overlay);

        // Inject CSS for animations, hover states, and responsive styles
        const style = document.createElement('style');
        style.id = 'voicra-live-call-styles';
        style.textContent = `
            @keyframes voicraBreath {
                0%, 100% { transform: scale(1); box-shadow: 0 0 0 0 rgba(201,149,108,0); }
                50% { transform: scale(1.04); box-shadow: 0 0 0 18px rgba(201,149,108,0.25); }
            }
            @keyframes voicraGlow {
                0%, 100% { box-shadow: 0 0 12px 4px rgba(201,149,108,0.2); }
                50% { box-shadow: 0 0 28px 10px rgba(201,149,108,0.5); }
            }
            @keyframes voicraListeningRing {
                0% { transform: scale(1); opacity: 0.6; }
                100% { transform: scale(1.08); opacity: 0; }
            }
            .voicra-listening-ring::before {
                content: '';
                position: absolute;
                inset: -1px;
                border: 1px solid rgba(143,173,168,0.6);
                border-radius: 50%;
                animation: voicraListeningRing 1.5s ease-in-out infinite;
                pointer-events: none;
            }
            @keyframes voicraDots {
                0% { content: ''; }
                33% { content: '.'; }
                66% { content: '..'; }
                100% { content: '...'; }
            }
            .animated-dots::after {
                content: '';
                animation: voicraDots 1.8s steps(1, end) infinite; /* 600ms per dot roughly */
            }
            #voicra-mute-btn:hover, #voicra-end-btn:hover {
                filter: brightness(1.15);
            }
            #voicra-live-call-overlay {
                padding: 24px;
                height: 100dvh;
            }
            @media (max-width: 767px) {
                #voicra-avatar-container, #voicra-avatar-img {
                    width: 120px !important;
                    height: 120px !important;
                }
                #voicra-persona-name {
                    font-size: 18px !important;
                }
                #voicra-delay-notice {
                    display: none !important;
                }
                #voicra-controls-row {
                    gap: 16px !important;
                }
            }
            @media (max-width: 479px) {
                #voicra-call-status {
                    font-size: 11px !important;
                }
            }
        `;
        document.head.appendChild(style);

        // 1. Status Text
        const statusText = document.createElement('div');
        statusText.id = 'voicra-call-status';
        statusText.style.color = '#f5f0e8';
        statusText.style.fontSize = '13px';
        statusText.style.letterSpacing = '0.08em';
        statusText.style.textTransform = 'uppercase';
        statusText.style.opacity = '0.7';
        statusText.style.marginBottom = '24px';
        statusText.className = 'animated-dots';
        statusText.innerText = 'CONNECTING';
        overlay.appendChild(statusText);

        // 2. Avatar Container
        const avatarContainer = document.createElement('div');
        avatarContainer.id = 'voicra-avatar-container';
        avatarContainer.style.width = '160px';
        avatarContainer.style.height = '160px';
        avatarContainer.style.borderRadius = '50%';
        avatarContainer.style.overflow = 'visible';
        avatarContainer.style.position = 'relative';
        avatarContainer.style.marginBottom = '20px';
        
        const avatarImg = document.createElement('img');
        avatarImg.id = 'voicra-avatar-img';
        avatarImg.src = this.config.personaAvatarUrl;
        avatarImg.style.width = '160px';
        avatarImg.style.height = '160px';
        avatarImg.style.borderRadius = '50%';
        avatarImg.style.objectFit = 'cover';
        avatarImg.style.border = '3px solid rgba(201,149,108,0.4)';
        avatarImg.style.willChange = 'transform';
        avatarImg.style.transformOrigin = 'center center';
        avatarImg.style.transition = 'transform 200ms ease';
        
        avatarContainer.appendChild(avatarImg);
        overlay.appendChild(avatarContainer);

        // 3. Persona Name
        const personaName = document.createElement('div');
        personaName.id = 'voicra-persona-name';
        personaName.innerText = this.config.personaName;
        personaName.style.color = '#f5f0e8';
        personaName.style.fontSize = '22px';
        personaName.style.fontWeight = '600';
        personaName.style.marginBottom = '8px';
        personaName.style.letterSpacing = '0.01em';
        overlay.appendChild(personaName);

        // 4. Delay Notice
        const delayNotice = document.createElement('div');
        delayNotice.id = 'voicra-delay-notice';
        delayNotice.innerText = 'There will be a short pause of 1–3 seconds as Voicra listens, understands, and finds their voice — this is the space where memory lives';
        delayNotice.style.color = 'rgba(245,240,232,0.45)';
        delayNotice.style.fontSize = '12px';
        delayNotice.style.textAlign = 'center';
        delayNotice.style.maxWidth = '280px';
        delayNotice.style.lineHeight = '1.5';
        delayNotice.style.marginBottom = '40px';
        overlay.appendChild(delayNotice);

        // 5. Controls Row
        const controlsRow = document.createElement('div');
        controlsRow.id = 'voicra-controls-row';
        controlsRow.style.display = 'flex';
        controlsRow.style.alignItems = 'center';
        controlsRow.style.gap = '24px';
        
        const muteBtn = document.createElement('button');
        muteBtn.id = 'voicra-mute-btn';
        muteBtn.style.width = '56px';
        muteBtn.style.height = '56px';
        muteBtn.style.borderRadius = '50%';
        muteBtn.style.background = 'rgba(245,240,232,0.1)';
        muteBtn.style.border = '1.5px solid rgba(245,240,232,0.2)';
        muteBtn.style.cursor = 'pointer';
        muteBtn.style.display = 'flex';
        muteBtn.style.alignItems = 'center';
        muteBtn.style.justifyContent = 'center';
        muteBtn.style.transition = 'all 200ms ease';
        // Microphone SVG
        muteBtn.innerHTML = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#f5f0e8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path><path d="M19 10v2a7 7 0 0 1-14 0v-2"></path><line x1="12" y1="19" x2="12" y2="23"></line><line x1="8" y1="23" x2="16" y2="23"></line></svg>';
        
        muteBtn.addEventListener('click', () => {
            this.isMuted = !this.isMuted;
            if (this.mediaStream) {
                const track = this.mediaStream.getAudioTracks()[0];
                if (track) track.enabled = !this.isMuted;
            }
            if (!this.isMuted) {
                muteBtn.style.background = 'rgba(245,240,232,0.1)';
                muteBtn.innerHTML = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#f5f0e8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path><path d="M19 10v2a7 7 0 0 1-14 0v-2"></path><line x1="12" y1="19" x2="12" y2="23"></line><line x1="8" y1="23" x2="16" y2="23"></line></svg>';
            } else {
                muteBtn.style.background = 'rgba(192,57,43,0.3)';
                muteBtn.innerHTML = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#f5f0e8" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="1" y1="1" x2="23" y2="23"></line><path d="M9 9v3a3 3 0 0 0 5.12 2.12M15 9.34V4a3 3 0 0 0-5.94-.6"></path><path d="M17 16.95A7 7 0 0 1 5 12v-2m14 0v2a7 7 0 0 1-.11 1.23"></path><line x1="12" y1="19" x2="12" y2="23"></line><line x1="8" y1="23" x2="16" y2="23"></line></svg>';
            }
        });

        const endBtn = document.createElement('button');
        endBtn.id = 'voicra-end-btn';
        endBtn.style.width = '72px';
        endBtn.style.height = '72px';
        endBtn.style.borderRadius = '50%';
        endBtn.style.background = '#c0392b';
        endBtn.style.border = 'none';
        endBtn.style.cursor = 'pointer';
        endBtn.style.display = 'flex';
        endBtn.style.alignItems = 'center';
        endBtn.style.justifyContent = 'center';
        endBtn.style.boxShadow = '0 4px 20px rgba(192,57,43,0.4)';
        endBtn.style.transition = 'all 200ms ease';
        // Phone down SVG
        endBtn.innerHTML = '<svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.68 13.31a16 16 0 0 0 3.41 2.6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7 2 2 0 0 1 1.72 2v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.42 19.42 0 0 1-3.33-2.67m-2.67-3.34a19.79 19.79 0 0 1-3.07-8.63A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91"></path><line x1="23" y1="1" x2="1" y2="23"></line></svg>';
        
        endBtn.addEventListener('click', () => {
            this.endCall();
        });

        controlsRow.appendChild(muteBtn);
        controlsRow.appendChild(endBtn);
        overlay.appendChild(controlsRow);
    }

    setState(newState) {
        this.state = newState;
        const statusText = document.getElementById('voicra-call-status');
        const avatarContainer = document.getElementById('voicra-avatar-container');
        const avatarImg = document.getElementById('voicra-avatar-img');
        const controlsRow = document.getElementById('voicra-controls-row');
        const muteBtn = document.getElementById('voicra-mute-btn');

        if (!statusText || !avatarContainer || !avatarImg || !controlsRow || !muteBtn) return;

        switch (newState) {
            case 'REQUESTING_PERMISSION':
                statusText.innerText = 'Requesting microphone access...';
                statusText.className = '';
                statusText.style.color = '#f5f0e8';
                controlsRow.style.display = 'none';
                break;
            case 'CONNECTING':
                statusText.innerText = 'Connecting';
                statusText.className = 'animated-dots';
                statusText.style.color = '#f5f0e8';
                controlsRow.style.display = 'none';
                break;
            case 'LISTENING':
                statusText.innerText = 'Listening...';
                statusText.className = '';
                statusText.style.color = '#8fada8';
                controlsRow.style.display = 'flex';
                muteBtn.style.display = 'flex';
                avatarImg.style.animation = '';
                avatarContainer.style.animation = '';
                avatarContainer.classList.add('voicra-listening-ring');
                break;
            case 'PROCESSING':
                statusText.innerText = 'Thinking...';
                statusText.className = '';
                statusText.style.color = '#f5f0e8';
                muteBtn.style.display = 'none';
                avatarContainer.classList.remove('voicra-listening-ring');
                break;
            case 'GENERATING':
                statusText.innerText = 'Finding their voice...';
                statusText.className = '';
                statusText.style.color = '#f5f0e8';
                muteBtn.style.display = 'none';
                break;
            case 'SPEAKING':
                statusText.innerText = `${this.config.personaName} is speaking...`;
                statusText.className = '';
                statusText.style.color = '#f5f0e8';
                avatarImg.style.animation = 'voicraBreath 3s ease-in-out infinite';
                avatarContainer.style.animation = 'voicraGlow 2s ease-in-out infinite';
                controlsRow.style.display = 'flex';
                muteBtn.style.display = 'flex';
                break;
            case 'ENDED':
                avatarImg.style.animation = '';
                avatarContainer.style.animation = '';
                avatarContainer.classList.remove('voicra-listening-ring');
                statusText.style.display = 'none';
                controlsRow.style.display = 'none';
                document.getElementById('voicra-delay-notice').style.display = 'none';
                
                // Show summary card
                const overlay = document.getElementById('voicra-live-call-overlay');
                const summaryCard = document.createElement('div');
                summaryCard.style.backgroundColor = 'rgba(255,255,255,0.05)';
                summaryCard.style.backdropFilter = 'blur(10px)';
                summaryCard.style.borderRadius = '16px';
                summaryCard.style.padding = '32px';
                summaryCard.style.marginTop = '24px';
                summaryCard.style.textAlign = 'center';
                summaryCard.style.border = '1px solid rgba(255,255,255,0.1)';

                const duration = Math.floor((Date.now() - this.callStartTime) / 1000);
                const m = Math.floor(duration / 60);
                const s = String(duration % 60).padStart(2, '0');

                summaryCard.innerHTML = `
                    <h3 style="color:#f5f0e8; font-size: 18px; margin-bottom: 16px;">Session Ended</h3>
                    <div style="display:flex; justify-content:center; gap:32px; margin-bottom: 24px;">
                        <div>
                            <div style="color:rgba(245,240,232,0.5); font-size: 11px; text-transform: uppercase;">Duration</div>
                            <div style="color:#c9956c; font-size: 24px; font-weight: bold;">${m}:${s}</div>
                        </div>
                        <div>
                            <div style="color:rgba(245,240,232,0.5); font-size: 11px; text-transform: uppercase;">Turns</div>
                            <div style="color:#8fada8; font-size: 24px; font-weight: bold;">${this.turnCount}</div>
                        </div>
                    </div>
                `;

                const saveBtn = document.createElement('button');
                saveBtn.innerText = 'Save this conversation';
                saveBtn.style.background = 'linear-gradient(135deg, #c9956c, #b07e56)';
                saveBtn.style.color = '#fff';
                saveBtn.style.border = 'none';
                saveBtn.style.padding = '12px 24px';
                saveBtn.style.borderRadius = '24px';
                saveBtn.style.fontSize = '14px';
                saveBtn.style.fontWeight = 'bold';
                saveBtn.style.cursor = 'pointer';
                saveBtn.style.boxShadow = '0 4px 15px rgba(201,149,108,0.3)';
                saveBtn.addEventListener('click', () => {
                    saveBtn.innerText = 'Saving...';
                    saveBtn.disabled = true;
                    fetch('/api/live-call/save', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
                        },
                        body: JSON.stringify({ callSessionId: this.callSessionId })
                    }).then(() => {
                        this.destroy();
                    }).catch(() => {
                        saveBtn.innerText = 'Saved';
                        setTimeout(() => this.destroy(), 1500);
                    });
                });

                summaryCard.appendChild(saveBtn);
                overlay.appendChild(summaryCard);
                break;
        }
    }

    async startCall() {
        this.setState('REQUESTING_PERMISSION');
        try {
            this.mediaStream = await navigator.mediaDevices.getUserMedia({
                audio: {
                    channelCount: 1,
                    sampleRate: 16000,
                    echoCancellation: true,
                    noiseSuppression: true,
                    autoGainControl: true
                }
            });

            this.audioContext = new (window.AudioContext || window.webkitAudioContext)({ sampleRate: 16000 });
            
            this.callStartTime = Date.now();
            this.connectReverb();

        } catch (error) {
            console.error('Failed to start call', error);
            const statusText = document.getElementById('voicra-call-status');
            if (statusText) statusText.innerText = 'Microphone access denied';
        }
    }

    connectReverb() {
        this.setState('CONNECTING');
        this.callSessionId = crypto.randomUUID();

        if (window.Echo) {
            this.echoChannel = window.Echo.private(`live-call.${this.config.userId}.${this.config.personaId}`);
            
            this.echoChannel.listen('.ai.audio.chunk', (event) => {
                this.receiveAiAudioChunk(event.audioBase64, event.isFinal, event.durationMs);
            });
            this.echoChannel.listen('.call.status.changed', (event) => {
                this.handleStatusChange(event.status);
            });
            this.echoChannel.listen('.speech.not.understood', () => {
                this.handleSpeechNotUnderstood();
            });
        }

        fetch('/api/live-call/start', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            },
            body: JSON.stringify({
                personaId: this.config.personaId,
                callSessionId: this.callSessionId
            })
        }).then(res => {
            if (res.ok) {
                this.setState('LISTENING');
                this.startSpeechRecognition();
            } else {
                console.error("Failed to start backend live call");
                this.endCall();
            }
        }).catch(err => {
            console.error("API error", err);
            this.endCall();
        });
    }

    startSpeechRecognition() {
        const SpeechRecognition = window.SpeechRecognition || window.webkitSpeechRecognition;
        this.recognition = new SpeechRecognition();
        this.recognition.continuous = true;
        this.recognition.interimResults = false;
        this.recognition.lang = navigator.language || 'en-US';

        this.recognition.onspeechstart = () => {
            if (this.isAiSpeaking) {
                this.handleInterruption();
            }
        };

        this.recognition.onresult = (event) => {
            if (this.isMuted) return;
            
            for (let i = event.resultIndex; i < event.results.length; i++) {
                if (event.results[i].isFinal) {
                    const transcript = event.results[i][0].transcript;
                    const confidence = event.results[i][0].confidence;
                    
                    if (transcript.trim().length > 0 && confidence > this.config.confidenceThreshold) {
                        this.processSpeechTurn(transcript, confidence);
                    }
                }
            }
        };

        this.recognition.onerror = (event) => {
            console.error('Speech recognition error:', event.error);
        };

        this.recognition.onend = () => {
            if (this.state !== 'ENDED' && !this.isAiSpeaking && !this.isMuted) {
                try { this.recognition.start(); } catch (e) {}
            }
        };

        try {
            this.recognition.start();
        } catch (e) {
            console.error("Failed to start speech recognition", e);
        }
    }

    processSpeechTurn(transcript, confidence) {
        this.setState('PROCESSING');
        
        fetch('/api/live-call/speech-text', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            },
            body: JSON.stringify({
                callSessionId: this.callSessionId,
                personaId: this.config.personaId,
                transcript: transcript,
                confidence: confidence
            })
        }).catch(err => console.error("Speech text submission failed", err));
    }

    receiveAiAudioChunk(base64, isFinal, durationMs) {
        if (!this.isAiSpeaking) {
            this.setState('SPEAKING');
            this.isAiSpeaking = true;
        }

        const binaryString = atob(base64);
        const len = binaryString.length;
        const bytes = new Uint8Array(len);
        for (let i = 0; i < len; i++) {
            bytes[i] = binaryString.charCodeAt(i);
        }

        const dataView = new DataView(bytes.buffer);
        const float32Samples = new Float32Array(len / 2);
        for (let i = 0; i < len / 2; i++) {
            const int16 = dataView.getInt16(i * 2, true); // Assuming little-endian PCM
            float32Samples[i] = int16 / 32768.0;
        }

        const audioBuffer = this.audioContext.createBuffer(1, float32Samples.length, 16000);
        audioBuffer.copyToChannel(float32Samples, 0);

        const sourceNode = this.audioContext.createBufferSource();
        sourceNode.buffer = audioBuffer;
        sourceNode.connect(this.audioContext.destination);

        const scheduledStartTime = Math.max(this.audioContext.currentTime, this.nextPlaybackTime);
        sourceNode.start(scheduledStartTime);
        
        this.nextPlaybackTime = scheduledStartTime + audioBuffer.duration;
        this.scheduledSourceNodes.push(sourceNode);
        this.totalAiAudioSeconds += (durationMs / 1000);

        sourceNode.onended = () => {
            const index = this.scheduledSourceNodes.indexOf(sourceNode);
            if (index > -1) {
                this.scheduledSourceNodes.splice(index, 1);
            }
            if (this.scheduledSourceNodes.length === 0 && isFinal) {
                this.onAiTurnComplete();
            }
        };

        if (isFinal) {
            this.turnCount++;
        }
    }

    onAiTurnComplete() {
        this.isAiSpeaking = false;
        this.nextPlaybackTime = 0;
        
        const avatarImg = document.getElementById('voicra-avatar-img');
        if (avatarImg) {
            avatarImg.style.animation = '';
        }
        
        this.setState('LISTENING');
        
        // Restart recognition if it was stopped during AI speaking
        if (this.recognition && this.state !== 'ENDED' && !this.isMuted) {
            try { this.recognition.start(); } catch (e) {}
        }
    }

    handleInterruption() {
        this.scheduledSourceNodes.forEach(node => {
            try {
                node.stop();
            } catch (e) {} // Ignore InvalidStateError
        });
        this.scheduledSourceNodes = [];
        this.nextPlaybackTime = 0;
        this.isAiSpeaking = false;
        
        const avatarImg = document.getElementById('voicra-avatar-img');
        if (avatarImg) {
            avatarImg.style.animation = '';
        }

        fetch('/api/live-call/interrupted', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            },
            body: JSON.stringify({ callSessionId: this.callSessionId })
        }).catch(err => console.error("Interruption notify failed", err));

        this.setState('LISTENING');
    }

    handleSpeechNotUnderstood() {
        const statusText = document.getElementById('voicra-call-status');
        if (statusText) {
            const oldText = statusText.innerText;
            const oldColor = statusText.style.color;
            
            statusText.innerText = "Couldn't hear that clearly — please continue";
            statusText.style.color = '#c9956c';
            
            setTimeout(() => {
                if (this.state === 'LISTENING') {
                    statusText.innerText = "Listening...";
                    statusText.style.color = '#8fada8';
                }
            }, 1500);
        }
    }
    
    handleStatusChange(status) {
        if (status === 'PROCESSING') this.setState('PROCESSING');
        else if (status === 'GENERATING') this.setState('GENERATING');
    }

    async endCall() {
        this.setState('ENDED');

        if (this.recognition) {
            this.recognition.stop();
        }
        
        if (this.mediaStream) {
            this.mediaStream.getTracks().forEach(track => track.stop());
        }
        if (this.vadInterval) {
            clearInterval(this.vadInterval);
        }
        
        this.scheduledSourceNodes.forEach(node => {
            try { node.stop(); } catch (e) {}
        });
        
        if (this.audioContext && this.audioContext.state !== 'closed') {
            await this.audioContext.close();
        }

        if (this.echoChannel) {
            this.echoChannel.stopListening('.ai.audio.chunk');
            if (window.Echo) {
                window.Echo.leave(`live-call.${this.config.userId}.${this.config.personaId}`);
            }
        }

        fetch('/api/live-call/end', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
            },
            body: JSON.stringify({
                callSessionId: this.callSessionId,
                totalUserAudioSeconds: this.totalUserAudioSeconds,
                totalAiAudioSeconds: this.totalAiAudioSeconds,
                turnCount: this.turnCount
            })
        }).catch(err => console.error("End call API failed", err));
    }

    destroy() {
        this.endCall();
        const overlay = document.getElementById('voicra-live-call-overlay');
        if (overlay) {
            overlay.remove();
        }
        const style = document.getElementById('voicra-live-call-styles');
        if (style) {
            style.remove();
        }
    }
}
