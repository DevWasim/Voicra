<div class="h-[calc(100vh-40px)] flex flex-col fade-enter"
     x-data="voiceNoteApp('{{ $conversation?->id ?? '' }}', '{{ $persona->id }}')"
     x-init="scrollToBottom()"
     wire:poll.5s="checkAudio">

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

    {{-- Voice Cloning Overlay --}}
    @if($isCloningVoice)
    <div class="fixed inset-0 bg-[#0F172A]/90 backdrop-blur-xl z-[100] flex items-center justify-center p-6 transition-all duration-700">
        <div class="card-premium max-w-md text-center space-y-6 shadow-[0_0_50px_rgba(214,181,122,0.1)] border-[#D6B57A]/20">
            <div class="relative w-24 h-24 mx-auto mb-8">
                <!-- Outer pulsing rings -->
                <div class="absolute inset-0 rounded-full border border-[#D6B57A]/20 animate-[ping_3s_cubic-bezier(0,0,0.2,1)_infinite]"></div>
                <div class="absolute inset-2 rounded-full border border-[#D6B57A]/40 animate-[ping_3s_cubic-bezier(0,0,0.2,1)_infinite_0.5s]"></div>
                
                <!-- Center core -->
                <div class="absolute inset-4 rounded-full bg-gradient-to-br from-[#D6B57A] to-[#B08E59] shadow-[0_0_30px_rgba(214,181,122,0.5)] flex items-center justify-center">
                    <svg class="w-8 h-8 text-[#0F172A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/></svg>
                </div>
            </div>
            
            <h2 class="text-3xl font-display font-bold text-[#F8F5F2] tracking-tight">Synthesizing Vocal Essence</h2>
            <p class="text-[#B8C0CC] leading-relaxed text-sm">We are deeply analyzing the unique intonation, cadence, and warmth of their voice. This usually takes less than a minute.</p>
            
            <div class="h-1.5 w-full bg-[#1E293B] rounded-full overflow-hidden mt-8">
                <div class="h-full bg-gradient-to-r from-[#D6B57A] to-[#B08E59] w-1/2 animate-[progress_2s_ease-in-out_infinite] rounded-full shadow-[0_0_10px_rgba(214,181,122,0.5)]"></div>
            </div>
            
            <style>
                @keyframes progress {
                    0% { transform: translateX(-100%); }
                    100% { transform: translateX(200%); }
                }
            </style>
        </div>
    </div>
    @endif

    {{-- Chat Header --}}
    <div class="relative z-10 flex items-center gap-4 px-8 py-5 border-b border-white/5 bg-[#0F172A]/60 backdrop-blur-xl shadow-lg">
        <a href="{{ route('dashboard') }}" class="w-10 h-10 flex items-center justify-center rounded-full bg-white/5 hover:bg-white/10 text-[#B8C0CC] hover:text-[#D6B57A] transition-all duration-300">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
        </a>
        <div class="w-14 h-14 p-1 rounded-[20px] border border-white/10 shadow-[0_0_15px_rgba(0,0,0,0.5)] flex items-center justify-center">
            @if($persona->profile_photo_path)
            <img id="persona-avatar" src="@voicraUrl($persona->profile_photo_path)" class="w-full h-full object-cover rounded-2xl" alt="{{ $persona->name }}" style="will-change: transform; transform-origin: center center;">
            @else
            <div id="persona-avatar" class="w-full h-full bg-gradient-to-br from-[#1E293B] to-[#0F172A] flex items-center justify-center text-xl font-display font-bold text-[#D6B57A] rounded-2xl" style="will-change: transform; transform-origin: center center;">
                {{ substr($persona->name, 0, 1) }}
            </div>
            @endif
        </div>
        <div class="flex-1">
            <h3 class="text-lg font-display font-bold text-[#F8F5F2] tracking-wide">{{ $persona->name }}</h3>
            <p class="text-[11px] text-[#D6B57A]/80 uppercase tracking-[0.2em] font-semibold">{{ $persona->relationship }} · Memory Sanctuary</p>
        </div>
        <div class="flex items-center gap-2">
            <button id="voicra-start-call-btn" class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-full bg-gradient-to-br from-[#D6B57A] to-[#B08E59] flex items-center justify-center text-[#0F172A] shadow-[0_0_15px_rgba(214,181,122,0.3)] hover:scale-105 transition-transform" aria-label="Start Live Call">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
            </button>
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

        {{-- Voice Note Error Banner --}}
        @if($voiceNoteError)
        <div class="px-8 py-3 bg-gradient-to-r from-amber-500/10 via-amber-500/5 to-transparent border-b border-amber-500/20 flex items-center justify-between gap-4 backdrop-blur-md">
            <div class="flex items-center gap-3">
                <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
                <p class="text-[12px] font-medium text-amber-300">{{ $voiceNoteError }}</p>
            </div>
            <button wire:click="dismissVoiceNoteError" class="text-amber-400/50 hover:text-amber-400 transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        @endif

        {{-- Crisis Support Banner --}}
        @if($showCrisisBanner)
        <div class="px-8 py-4 bg-gradient-to-r from-[#7C3AED]/15 via-[#7C3AED]/10 to-transparent border-b border-[#7C3AED]/20 backdrop-blur-md">
            <div class="max-w-4xl mx-auto flex items-start gap-3">
                <span class="text-2xl mt-1">🕊️</span>
                <div class="flex-1">
                    <h4 class="text-sm font-bold text-white mb-1">You Don't Have to Carry This Alone</h4>
                    <p class="text-xs text-white/70 leading-relaxed mb-3">You're in a safe space, but professional support is available 24/7:</p>
                    <div class="flex flex-wrap gap-2">
                        <a href="tel:988" class="flex items-center gap-2 bg-[#7C3AED]/20 hover:bg-[#7C3AED]/30 rounded-xl px-4 py-2 transition-colors">
                            <span>📞</span>
                            <div>
                                <span class="text-xs font-bold text-white">988 Lifeline</span>
                                <span class="block text-[10px] text-white/50">Call or text 988</span>
                            </div>
                        </a>
                        <a href="sms:741741" class="flex items-center gap-2 bg-white/5 hover:bg-white/10 rounded-xl px-4 py-2 transition-colors">
                            <span>💬</span>
                            <div>
                                <span class="text-xs font-bold text-white">Crisis Text Line</span>
                                <span class="block text-[10px] text-white/50">Text HOME to 741741</span>
                            </div>
                        </a>
                        @foreach($crisisResources ?? [] as $resource)
                        <a href="{{ $resource['contact'] }}" target="_blank" class="flex items-center gap-2 bg-white/5 hover:bg-white/10 rounded-xl px-4 py-2 transition-colors">
                            <span>{{ $resource['type'] === 'hotline' ? '📞' : '🌐' }}</span>
                            <div>
                                <span class="text-xs font-bold text-white">{{ $resource['title'] }}</span>
                                <span class="block text-[10px] text-white/50">{{ $resource['organization'] }}</span>
                            </div>
                        </a>
                        @endforeach
                    </div>
                </div>
                <button wire:click="dismissCrisisBanner" class="text-white/40 hover:text-white transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        @endif

        {{-- Messages Feed --}}
        <div class="flex-1 overflow-y-auto px-6 py-8 space-y-8 scroll-smooth" id="chat-messages" x-ref="chatMessages">
            @forelse($messages as $msg)
            <div class="flex {{ $msg['role'] === 'user' ? 'justify-end' : 'justify-start' }} group" wire:key="msg-{{ $msg['id'] }}">
                <div class="flex flex-col {{ $msg['role'] === 'user' ? 'items-end' : 'items-start' }} max-w-[80%] lg:max-w-[70%]">
                    
                    <div class="px-6 py-4 rounded-[28px] text-[15px] leading-relaxed shadow-xl backdrop-blur-md transition-all duration-300 hover:shadow-2xl hover:-translate-y-0.5 {{ $msg['role'] === 'user' ? 'bg-gradient-to-br from-[#D6B57A]/10 to-[#D6B57A]/20 border border-[#D6B57A]/30 text-[#F8F5F2] rounded-br-sm' : 'bg-[#1E293B]/80 border border-white/10 text-[#F8F5F2] rounded-bl-sm' }}">
                        
                        {{-- Voice note badge --}}
                        @if(($msg['message_type'] ?? 'text') === 'voice_note' && $msg['role'] === 'user')
                        <div class="flex flex-col gap-2 mb-2">
                            <div class="flex items-center gap-2 text-[#D6B57A]/60">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/></svg>
                                <span class="text-[9px] font-bold uppercase tracking-widest">Voice Note</span>
                            </div>
                            @if($msg['audio_path'] || $msg['audio_url'])
                            <div class="w-full flex items-center gap-3 bg-black/10 border border-white/5 rounded-2xl py-2 px-3 mt-1">
                                <button class="shrink-0 w-10 h-10 rounded-full bg-gradient-to-br from-[#8fada8] to-[#6d8a85] flex items-center justify-center text-[#0F172A] shadow-[0_0_15px_rgba(143,173,168,0.3)] hover:scale-110 transition-transform" @click="playMessageAudio('{{ $msg['id'] }}', true)">
                                    <svg x-show="currentMsgId !== '{{ $msg['id'] }}' || !isPlaying" class="w-4 h-4 ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    <svg x-show="currentMsgId === '{{ $msg['id'] }}' && isPlaying" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6"/></svg>
                                </button>
                                <div class="flex-1 min-w-[200px] flex flex-col gap-1.5 py-1">
                                    <canvas id="waveform-{{ $msg['id'] }}" width="400" height="48" style="width: 100%; height: 48px; border-radius: 8px; background: transparent;"></canvas>
                                    <input type="range" id="scrubber-{{ $msg['id'] }}" min="0" max="100" value="0" step="0.1" class="w-full appearance-none h-[3px] rounded-sm bg-transparent scrubber-input" style="background: linear-gradient(to right, #8fada8 0%, rgba(245,240,232,0.2) 0%);">
                                    <div class="flex justify-between w-full">
                                        <span id="time-current-{{ $msg['id'] }}" style="color: #f5f0e8; font-size: 11px;">0:00</span>
                                        <span id="time-total-{{ $msg['id'] }}" style="color: #f5f0e8; font-size: 11px;">0:00</span>
                                    </div>
                                </div>
                            </div>
                            @endif
                        </div>
                        @endif
                        @if($msg['role'] === 'persona' && ($msg['message_type'] ?? 'text') === 'voice_note')
                            {{-- Do not render text for voice notes --}}
                            <div class="text-xs text-red-500">DEBUG: IT IS VOICE NOTE BUT TEXT IS HIDDEN</div>
                        @else
                        <div class="whitespace-pre-wrap">
                            [DEBUG TYPE: {{ $msg['message_type'] ?? 'null' }}]
                            {!! nl2br(e($msg['content'])) !!}
                        </div>
                        @endif
                        {{-- AI Specific Elements --}}
                        @if($msg['role'] === 'persona')
                        <div class="flex flex-col gap-3 {{ ($msg['message_type'] ?? 'text') === 'voice_note' ? '' : 'mt-4 pt-4 border-t border-white/10' }}">
                            @if($msg['audio_path'] || $msg['audio_url'])
                            <div class="w-full flex items-center gap-3 bg-black/20 hover:bg-[#D6B57A]/10 border border-white/5 hover:border-[#D6B57A]/30 rounded-2xl py-2 px-3 transition-all duration-300">
                                <button class="shrink-0 w-10 h-10 rounded-full bg-gradient-to-br from-[#D6B57A] to-[#B08E59] flex items-center justify-center text-[#0F172A] shadow-[0_0_15px_rgba(214,181,122,0.3)] hover:scale-110 transition-transform" @click="playMessageAudio('{{ $msg['id'] }}', false)">
                                    <svg x-show="currentMsgId !== '{{ $msg['id'] }}' || !isPlaying" class="w-4 h-4 ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    <svg x-show="currentMsgId === '{{ $msg['id'] }}' && isPlaying" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6"/></svg>
                                </button>
                                <div class="flex-1 min-w-[200px] flex flex-col gap-1.5 py-1">
                                    <canvas id="waveform-{{ $msg['id'] }}" width="400" height="48" style="width: 100%; height: 48px; border-radius: 8px; background: transparent;"></canvas>
                                    <input type="range" id="scrubber-{{ $msg['id'] }}" min="0" max="100" value="0" step="0.1" class="w-full appearance-none h-[3px] rounded-sm bg-transparent scrubber-input" style="background: linear-gradient(to right, #c9956c 0%, rgba(245,240,232,0.2) 0%);">
                                    <div class="flex justify-between w-full">
                                        <span id="time-current-{{ $msg['id'] }}" style="color: #f5f0e8; font-size: 11px;">0:00</span>
                                        <span id="time-total-{{ $msg['id'] }}" style="color: #f5f0e8; font-size: 11px;">0:00</span>
                                    </div>
                                </div>
                            </div>
                            @elseif(($msg['message_type'] ?? 'text') === 'voice_note')
                                @if($msg['audio_url'] === '')
                                <div class="flex items-center gap-3 text-red-400/80 py-2">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                                    <span class="text-[11px] font-medium tracking-wide ml-1">Voice synthesis failed due to API limits.</span>
                                </div>
                                @else
                                <div class="flex items-center gap-3 text-[#D6B57A]/80 py-2">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#D6B57A]/80 animate-[bounce_1s_infinite_0ms]"></span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#D6B57A]/80 animate-[bounce_1s_infinite_200ms]"></span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#D6B57A]/80 animate-[bounce_1s_infinite_400ms]"></span>
                                    <span class="text-[10px] font-bold uppercase tracking-[0.2em] ml-1">Synthesizing Voice...</span>
                                </div>
                                @endif
                            @endif

                            @if($msg['confidence_score'] !== null)
                            <div class="ml-auto flex items-center gap-1.5 opacity-40 hover:opacity-100 transition-opacity duration-300 cursor-help" title="Based on {{ $msg['chunks_used'] ?? 0 }} memories">
                                <svg class="w-3.5 h-3.5 text-[#D6B57A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18v-5.25m0 0a6.01 6.01 0 001.5-.189m-1.5.189a6.01 6.01 0 01-1.5-.189m3.75 7.478a12.06 12.06 0 01-4.5 0m3.75 2.383a14.406 14.406 0 01-3 0M14.25 18v-.192c0-.983.658-1.82 1.508-2.316a7.5 7.5 0 10-7.516 0c.85.496 1.508 1.333 1.508 2.316V18"/></svg>
                                @php
                                    $cs = $msg['confidence_score'];
                                    $badgeColor = $cs >= 0.75 ? '#8fada8' : ($cs >= 0.50 ? '#c9956c' : '#e74c3c');
                                @endphp
                                <span class="text-[9px] font-bold uppercase tracking-widest" style="color: {{ $badgeColor }}">{{ round($cs * 100) }}% Resonance</span>
                            </div>
                            @endif
                        </div>
                        @endif
                    </div>
                    
                    <div class="flex items-center gap-2 mt-2 px-3 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                        <span class="text-[9px] uppercase tracking-[0.2em] text-[#B8C0CC]/50">{{ $msg['created_at'] }}</span>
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

            {{-- Typing / Processing Indicator --}}
            @if($isTyping || $isProcessingVoiceNote)
            <div class="flex justify-start">
                <div class="bg-[#1E293B]/80 border border-white/10 rounded-[28px] rounded-bl-sm px-6 py-5 shadow-lg backdrop-blur-md">
                    <div class="flex items-center gap-3">
                        @if($isProcessingVoiceNote)
                        {{-- Animated waveform for voice note processing --}}
                        <div class="flex items-end gap-1 h-5">
                            <span class="w-1 bg-[#D6B57A] rounded-full animate-[voicebar_1.2s_ease-in-out_infinite]" style="height:8px"></span>
                            <span class="w-1 bg-[#D6B57A] rounded-full animate-[voicebar_1.2s_ease-in-out_infinite_0.1s]" style="height:16px"></span>
                            <span class="w-1 bg-[#D6B57A] rounded-full animate-[voicebar_1.2s_ease-in-out_infinite_0.2s]" style="height:10px"></span>
                            <span class="w-1 bg-[#D6B57A] rounded-full animate-[voicebar_1.2s_ease-in-out_infinite_0.3s]" style="height:20px"></span>
                            <span class="w-1 bg-[#D6B57A] rounded-full animate-[voicebar_1.2s_ease-in-out_infinite_0.4s]" style="height:12px"></span>
                        </div>
                        <span class="text-[11px] text-[#D6B57A]/80 font-semibold">Listening to your voice...</span>
                        @else
                        <span class="w-2 h-2 rounded-full bg-[#D6B57A]/60 animate-[bounce_1s_infinite_0ms]"></span>
                        <span class="w-2 h-2 rounded-full bg-[#D6B57A]/60 animate-[bounce_1s_infinite_200ms]"></span>
                        <span class="w-2 h-2 rounded-full bg-[#D6B57A]/60 animate-[bounce_1s_infinite_400ms]"></span>
                        @endif
                    </div>
                </div>
            </div>
            @endif
        </div>

        {{-- Input Area --}}
        <div class="p-6 bg-gradient-to-t from-[#0F172A] via-[#0F172A]/95 to-transparent relative z-20 pb-8">
            <div style="text-align: center; margin-bottom: 12px; z-index: 50; position: relative;">
                <div style="display: inline-flex; background-color: rgba(30, 41, 59, 0.8); backdrop-filter: blur(8px); border-radius: 9999px; padding: 4px; border: 1px solid rgba(255,255,255,0.1); box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);">
                    <button type="button" wire:click="$set('inputMode', 'text')" 
                            style="padding: 6px 16px; border-radius: 9999px; font-size: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.05em; transition: all 0.3s ease; {{ $inputMode === 'text' ? 'background-color: #D6B57A; color: #0F172A; box-shadow: 0 0 15px rgba(214,181,122,0.4);' : 'background-color: transparent; color: rgba(255,255,255,0.5);' }}"
                            onmouseover="if('{{$inputMode}}' !== 'text') this.style.color='white'" 
                            onmouseout="if('{{$inputMode}}' !== 'text') this.style.color='rgba(255,255,255,0.5)'">
                        📝 Text Response
                    </button>
                    <button type="button" wire:click="$set('inputMode', 'voice')" 
                            style="padding: 6px 16px; border-radius: 9999px; font-size: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: 0.05em; transition: all 0.3s ease; {{ $inputMode === 'voice' ? 'background-color: #D6B57A; color: #0F172A; box-shadow: 0 0 15px rgba(214,181,122,0.4);' : 'background-color: transparent; color: rgba(255,255,255,0.5);' }}"
                            onmouseover="if('{{$inputMode}}' !== 'voice') this.style.color='white'" 
                            onmouseout="if('{{$inputMode}}' !== 'voice') this.style.color='rgba(255,255,255,0.5)'">
                        🎙️ Voice Response
                    </button>
                </div>
            </div>
            
            <form wire:submit="sendMessage" class="relative max-w-4xl mx-auto">
                <div class="flex items-end gap-3 bg-[#1E293B]/60 backdrop-blur-xl border border-white/10 rounded-3xl p-2 shadow-[0_10px_40px_rgba(0,0,0,0.5)] focus-within:border-[#D6B57A]/50 focus-within:bg-[#1E293B]/80 transition-all duration-500">
                    
                    @if($inputMode === 'voice')
                    {{-- Voice Mode Layout --}}
                    <div class="flex-1 flex flex-col items-center justify-center py-4 text-center">
                        <template x-if="!isRecording && !isProcessingVoice">
                            <p class="text-[#D6B57A]/80 text-sm mb-4">Tap to share your memory with {{ $persona->name }}</p>
                        </template>
                        <template x-if="isRecording">
                            <div class="flex flex-col items-center gap-2 mb-4">
                                <p class="text-red-400 font-bold animate-pulse text-sm">Recording...</p>
                                <span class="text-2xl text-white/80 font-mono tabular-nums" x-text="`${Math.floor(recordingSeconds/60)}:${String(recordingSeconds%60).padStart(2,'0')}`"></span>
                            </div>
                        </template>
                        <template x-if="isProcessingVoice">
                            <p class="text-[#D6B57A] animate-pulse text-sm mb-4">Processing voice note...</p>
                        </template>
                        
                        <button type="button" 
                                @click="toggleRecording()" 
                                class="w-16 h-16 rounded-full flex items-center justify-center transition-all duration-300 mx-auto"
                                :class="isRecording ? 'bg-[#EF4444] text-white shadow-[0_0_30px_rgba(239,68,68,0.6)] animate-pulse scale-110' : 'bg-gradient-to-br from-[#D6B57A] to-[#B08E59] text-[#0F172A] shadow-[0_0_20px_rgba(214,181,122,0.3)] hover:scale-105'"
                                :disabled="isProcessingVoice"
                                title="Send voice note">
                            <svg x-show="!isRecording" class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/></svg>
                            <svg x-show="isRecording" class="w-8 h-8" fill="currentColor" viewBox="0 0 24 24"><rect x="6" y="6" width="12" height="12" rx="2"/></svg>
                        </button>
                    </div>
                    
                    {{-- Hidden text area just to hold the transcript value so voice-note.js doesn't crash --}}
                    <textarea wire:model="messageInput" class="hidden"></textarea>
                    
                    @else
                    {{-- Text Mode Layout --}}
                    

                    <textarea
                        wire:model="messageInput"
                        class="flex-1 bg-transparent border-none focus:ring-0 focus:outline-none text-[#F8F5F2] placeholder-white/30 text-[15px] py-4 px-2 resize-none max-h-32 min-h-[56px]"
                        :placeholder="isRecording ? 'Recording voice note...' : (isProcessingVoice ? 'Processing voice...' : 'Type a message or share a memory...')"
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
                    @endif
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

    <style>
        @keyframes voicebar {
            0%, 100% { transform: scaleY(0.4); }
            50% { transform: scaleY(1); }
        }
        @keyframes breathe {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.04); }
        }
        .animate-breathe {
            animation: breathe 4s ease-in-out infinite;
            will-change: transform;
        }
        input[type="range"].scrubber-input::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #c9956c;
            cursor: pointer;
        }
        input[type="range"].scrubber-input::-moz-range-thumb {
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #c9956c;
            cursor: pointer;
            border: none;
        }
    </style>

    <script>
        window.voicraPersonaId = '{{ $persona->id }}';
        window.voicraUserId = '{{ auth()->id() ?? "" }}';
        window.voicraPersonaName = `{!! addslashes($persona->name) !!}`;
        const __avatarImgEl = document.getElementById('persona-avatar');
        window.voicraPersonaAvatarUrl = __avatarImgEl && __avatarImgEl.tagName.toLowerCase() === 'img' ? __avatarImgEl.src : '';
        window.voicraElevenVoiceId = '{{ $persona->eleven_voice_id ?? "" }}';
        window.voicraReverbKey = '{{ config("broadcasting.connections.reverb.key") }}';
        window.voicraReverbHost = '{{ config("broadcasting.connections.reverb.options.host") }}';
        window.voicraReverbPort = '{{ config("broadcasting.connections.reverb.options.port") }}';
        window.voicraSanctumToken = '';
    </script>
    @vite(['resources/js/voice-note.js', 'resources/js/echo.js'])
</div>
