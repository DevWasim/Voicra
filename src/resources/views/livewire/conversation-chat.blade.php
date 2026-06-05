<div class="h-[calc(100vh-40px)] flex flex-col fade-enter"
     x-data="voiceNoteApp('{{ $conversation?->id ?? '' }}', '{{ $persona->id }}')"
     x-init="scrollToBottom()"
     wire:poll.5s="checkAudio">

    {{-- Cinematic Background — Deep Indigo Radial --}}
    <div class="absolute inset-0 bg-neo-base pointer-events-none z-0"></div>

    {{-- Session Limit Modal --}}
    @if($showSessionLimit)
    <div class="fixed inset-0 bg-[#0D0D1A]/90 backdrop-blur-xl z-[100] flex items-center justify-center p-6 transition-all duration-700">
        <div class="card-premium max-w-md text-center space-y-6 shadow-[0_0_50px_rgba(245,158,11,0.1)]">
            <div class="text-5xl animate-float">🕊️</div>
            <h2 class="text-3xl font-display font-bold text-[#F0F4FF]">Time for Reflection</h2>
            <p class="text-[#8899BB] leading-relaxed">{{ $sessionLimitMessage }}</p>
            <div class="h-[1px] w-24 mx-auto bg-gradient-to-r from-transparent via-[#F59E0B]/30 to-transparent"></div>
            <p class="text-sm italic text-[#F59E0B]/80 font-serif">Grief needs rest. We'll be here when you're ready.</p>
            <a href="{{ route('dashboard') }}" class="btn-pill btn-gold w-full mt-4 shadow-[0_0_20px_rgba(245,158,11,0.2)] hover:shadow-[0_0_30px_rgba(245,158,11,0.4)] transition-all">Return to Sanctuary</a>
        </div>
    </div>
    @endif

    {{-- Voice Cloning Overlay --}}
    @if($isCloningVoice)
    <div class="fixed inset-0 bg-[#0D0D1A]/90 backdrop-blur-xl z-[100] flex items-center justify-center p-6 transition-all duration-700">
        <div class="card-premium max-w-md text-center space-y-6 shadow-[0_0_50px_rgba(245,158,11,0.1)] border-[#F59E0B]/20">
            <div class="relative w-24 h-24 mx-auto mb-8">
                {{-- Outer pulsing rings --}}
                <div class="absolute inset-0 rounded-full border border-[#F59E0B]/20 animate-[ping_3s_cubic-bezier(0,0,0.2,1)_infinite]"></div>
                <div class="absolute inset-2 rounded-full border border-[#F59E0B]/40 animate-[ping_3s_cubic-bezier(0,0,0.2,1)_infinite_0.5s]"></div>

                {{-- Center core --}}
                <div class="absolute inset-4 rounded-full bg-gradient-to-br from-[#F59E0B] to-[#FBBF24] shadow-[0_0_30px_rgba(245,158,11,0.5)] flex items-center justify-center">
                    <svg class="w-8 h-8 text-[#0D0D1A]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/></svg>
                </div>
            </div>

            <h2 class="text-3xl font-display font-bold text-[#F0F4FF] tracking-tight">Synthesizing Vocal Essence</h2>
            <p class="text-[#8899BB] leading-relaxed text-sm">We are deeply analyzing the unique intonation, cadence, and warmth of their voice. This usually takes less than a minute.</p>

            <div class="h-1.5 w-full bg-[#1A1A2E] rounded-full overflow-hidden mt-8">
                <div class="h-full bg-gradient-to-r from-[#F59E0B] to-[#FBBF24] w-1/2 animate-[shimmer-progress_2s_ease-in-out_infinite] rounded-full shadow-[0_0_10px_rgba(245,158,11,0.5)]"></div>
            </div>

            <style>
                @keyframes shimmer-progress {
                    0% { transform: translateX(-100%); }
                    100% { transform: translateX(200%); }
                }
            </style>
        </div>
    </div>
    @endif

    {{-- ═══════════════════════════════════════════════════
         CHAT HEADER
         ═══════════════════════════════════════════════════ --}}
    <div class="relative z-10 flex items-center gap-4 px-6 sm:px-8 py-5 neo-flat mb-2 mx-4 mt-4 rounded-2xl">
        {{-- Back Arrow --}}
        <a href="{{ route('dashboard') }}" class="w-10 h-10 min-w-[44px] min-h-[44px] flex items-center justify-center rounded-full neo-flat text-[#8899BB] hover:text-[#F59E0B] transition-all duration-300 cursor-pointer" aria-label="Back to dashboard">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
        </a>

        {{-- Persona Avatar (Circular) --}}
        <div class="w-12 h-12 rounded-full border-2 border-[#F59E0B]/30 shadow-[0_0_15px_rgba(0,0,0,0.5)] flex items-center justify-center overflow-hidden flex-shrink-0">
            @if($persona->profile_photo_path)
            <img id="persona-avatar" src="@voicraUrl($persona->profile_photo_path)" class="w-full h-full object-cover rounded-full" alt="{{ $persona->name }}" style="will-change: transform; transform-origin: center center;">
            @else
            <div id="persona-avatar" class="w-full h-full neo-inset flex items-center justify-center text-lg font-display font-bold text-[#F59E0B] rounded-full" style="will-change: transform; transform-origin: center center;">
                {{ substr($persona->name, 0, 1) }}
            </div>
            @endif
        </div>

        {{-- Persona Name & Relationship --}}
        <div class="flex-1 min-w-0">
            <h3 class="text-lg font-display font-bold text-white tracking-wide truncate">{{ $persona->name }}</h3>
            <p class="text-[11px] text-[#F59E0B]/80 uppercase tracking-[0.2em] font-semibold">{{ $persona->relationship }} · Memory Collection</p>
        </div>

        {{-- Action Buttons --}}
        <div class="flex items-center gap-2 flex-shrink-0">
            {{-- Live Call Button --}}
            <button id="voicra-start-call-btn" class="w-11 h-11 min-w-[44px] min-h-[44px] rounded-full neo-flat flex items-center justify-center text-[#F59E0B] transition-all cursor-pointer" aria-label="Start Live Call">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
            </button>

            {{-- LISTENING Badge --}}
            <div class="px-3 py-1.5 rounded-full bg-[#F59E0B]/10 border border-[#F59E0B]/20 flex items-center gap-2 shadow-[0_0_10px_rgba(245,158,11,0.1)]">
                <span class="w-2 h-2 rounded-full bg-[#F59E0B] shadow-[0_0_5px_#F59E0B] animate-pulse"></span>
                <span class="text-[10px] font-bold text-[#F59E0B] uppercase tracking-widest">Listening</span>
            </div>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════
         CHAT BODY
         ═══════════════════════════════════════════════════ --}}
    <div class="relative z-10 flex-1 overflow-hidden flex flex-col">

        {{-- ── Memory Preservation Mode Banner ─────────── --}}
        @if($showWarningBanner || $griefNudge)
        <div x-data="{ bannerVisible: true }" x-show="bannerVisible" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="relative px-6 sm:px-8 py-4 bg-gradient-to-r from-indigo-900/20 via-indigo-800/10 to-transparent border-b border-[#F59E0B]/10 backdrop-blur-md overflow-hidden">
            {{-- Decorative atmospheric lantern image (floated right) --}}
            <div class="absolute right-4 top-0 bottom-0 w-20 opacity-10 pointer-events-none flex items-center">
                <svg width="60" height="80" viewBox="0 0 60 80" fill="none">
                    <ellipse cx="30" cy="28" rx="12" ry="18" fill="#F59E0B"/>
                    <rect x="24" y="44" width="12" height="24" rx="3" fill="#F59E0B"/>
                    <circle cx="30" cy="24" r="5" fill="#FBBF24" opacity="0.6"/>
                    <line x1="30" y1="5" x2="30" y2="12" stroke="#F59E0B" stroke-width="1.5" opacity="0.4"/>
                </svg>
            </div>

            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    {{-- Shield SVG Icon --}}
                    <svg class="w-5 h-5 text-[#F59E0B] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.15em] text-[#F59E0B]">
                            @if($showWarningBanner)
                            Memory Preservation Mode Active
                            @else
                            Gentle Reminder
                            @endif
                        </p>
                        <p class="text-[11px] text-[#8899BB] mt-0.5">
                            @if($showWarningBanner)
                            You are in a safe, private space. All conversations are encrypted and preserved with care.
                            @else
                            Support resources are available if you need them.
                            @endif
                        </p>
                    </div>
                </div>
                @if($showWarningBanner)
                <button wire:click="dismissWarning" @click="bannerVisible = false" class="text-[#F59E0B]/50 hover:text-[#F59E0B] transition-colors min-w-[44px] min-h-[44px] flex items-center justify-center cursor-pointer" aria-label="Dismiss banner">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
                @endif
            </div>
        </div>
        @endif

        {{-- ── Voice Note Error Banner ─────────────────── --}}
        @if($voiceNoteError)
        <div class="px-6 sm:px-8 py-3 bg-gradient-to-r from-amber-500/10 via-amber-500/5 to-transparent border-b border-amber-500/20 flex items-center justify-between gap-4 backdrop-blur-md">
            <div class="flex items-center gap-3">
                <svg class="w-4 h-4 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-2.5L13.732 4c-.77-.833-1.964-.833-2.732 0L4.082 16.5c-.77.833.192 2.5 1.732 2.5z"/></svg>
                <p class="text-[12px] font-medium text-amber-300">{{ $voiceNoteError }}</p>
            </div>
            <button wire:click="dismissVoiceNoteError" class="text-amber-400/50 hover:text-amber-400 transition-colors min-w-[44px] min-h-[44px] flex items-center justify-center cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        @endif

        {{-- ── Crisis Support Banner ───────────────────── --}}
        @if($showCrisisBanner)
        <div class="px-6 sm:px-8 py-4 bg-gradient-to-r from-[#7C3AED]/15 via-[#7C3AED]/10 to-transparent border-b border-[#7C3AED]/20 backdrop-blur-md">
            <div class="max-w-4xl mx-auto flex items-start gap-3">
                <span class="text-2xl mt-1">🕊️</span>
                <div class="flex-1">
                    <h4 class="text-sm font-bold text-white mb-1">You Don't Have to Carry This Alone</h4>
                    <p class="text-xs text-white/70 leading-relaxed mb-3">You're in a safe space, but professional support is available 24/7:</p>
                    <div class="flex flex-wrap gap-2">
                        <a href="tel:988" class="flex items-center gap-2 bg-[#7C3AED]/20 hover:bg-[#7C3AED]/30 rounded-xl px-4 py-2 transition-colors min-h-[44px]">
                            <span>📞</span>
                            <div>
                                <span class="text-xs font-bold text-white">988 Lifeline</span>
                                <span class="block text-[10px] text-white/50">Call or text 988</span>
                            </div>
                        </a>
                        <a href="sms:741741" class="flex items-center gap-2 bg-white/5 hover:bg-white/10 rounded-xl px-4 py-2 transition-colors min-h-[44px]">
                            <span>💬</span>
                            <div>
                                <span class="text-xs font-bold text-white">Crisis Text Line</span>
                                <span class="block text-[10px] text-white/50">Text HOME to 741741</span>
                            </div>
                        </a>
                        @foreach($crisisResources ?? [] as $resource)
                        <a href="{{ $resource['contact'] }}" target="_blank" class="flex items-center gap-2 bg-white/5 hover:bg-white/10 rounded-xl px-4 py-2 transition-colors min-h-[44px]">
                            <span>{{ $resource['type'] === 'hotline' ? '📞' : '🌐' }}</span>
                            <div>
                                <span class="text-xs font-bold text-white">{{ $resource['title'] }}</span>
                                <span class="block text-[10px] text-white/50">{{ $resource['organization'] }}</span>
                            </div>
                        </a>
                        @endforeach
                    </div>
                </div>
                <button wire:click="dismissCrisisBanner" class="text-white/40 hover:text-white transition-colors min-w-[44px] min-h-[44px] flex items-center justify-center cursor-pointer">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>
        @endif

        {{-- ═══════════════════════════════════════════════
             MESSAGES FEED
             ═══════════════════════════════════════════════ --}}
        <div class="flex-1 overflow-y-auto px-4 sm:px-6 py-8 space-y-6 scroll-smooth" id="chat-messages" x-ref="chatMessages">
            @forelse($messages as $msg)

            {{-- Date Separator (shown for first message or date change) --}}
            @if($loop->first || \Carbon\Carbon::parse($msg['created_at'])->format('Y-m-d') !== \Carbon\Carbon::parse($messages[$loop->index - 1]['created_at'] ?? $msg['created_at'])->format('Y-m-d'))
            <div class="flex justify-center my-4">
                <span class="px-4 py-1 rounded-full bg-[#1A1A2E]/60 border border-white/5 text-[10px] text-[#4A5878] uppercase tracking-widest font-semibold">Today</span>
            </div>
            @endif

            <div class="flex {{ $msg['role'] === 'user' ? 'justify-end' : 'justify-start' }} group" wire:key="msg-{{ $msg['id'] }}" style="animation: message-enter 0.4s cubic-bezier(0.4, 0, 0.2, 1) both;">

                {{-- ── USER MESSAGES ────────────────────── --}}
                @if($msg['role'] === 'user')
                <div class="flex flex-col items-end max-w-[80%] lg:max-w-[70%]">

                    @if(($msg['message_type'] ?? 'text') === 'voice_note')
                    {{-- User Voice Note Card --}}
                    @include('components.voice-note-card', ['msg' => $msg])
                    @else
                    {{-- User Text Message --}}
                    <div class="max-w-full">
                        <div class="rounded-2xl rounded-br-sm neo-flat px-6 py-4 text-[15px] leading-relaxed transition-all duration-300">
                            <div class="whitespace-pre-wrap text-[#F0F4FF]">
                                {!! nl2br(e($msg['content'])) !!}
                            </div>
                        </div>
                        <div class="flex items-center gap-2 mt-2 px-3 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                            <span class="text-[9px] uppercase tracking-[0.2em] text-[#8899BB]/50">{{ $msg['created_at'] }}</span>
                            <svg class="w-3 h-3 text-[#F59E0B]/50" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        </div>
                    </div>
                    @endif

                </div>

                {{-- ── PERSONA MESSAGES ─────────────────── --}}
                @else
                <div class="flex flex-col items-start max-w-[80%] lg:max-w-[70%]">

                    @if(($msg['message_type'] ?? 'text') === 'voice_note')
                    {{-- Persona Voice Response Card --}}
                    @include('components.voice-response-card', ['msg' => $msg])
                    @else
                    {{-- Persona Text Message --}}
                    <div class="max-w-full">
                        <div class="rounded-2xl rounded-bl-sm neo-flat px-6 py-4 text-[15px] leading-relaxed transition-all duration-300">
                            <div class="whitespace-pre-wrap text-[#F0F4FF]">
                                {!! nl2br(e($msg['content'])) !!}
                            </div>

                            {{-- Audio Player for text messages with audio --}}
                            @if($msg['audio_path'] || $msg['audio_url'])
                            <div class="mt-4 pt-4 border-t border-white/5">
                                <div class="w-full flex items-center gap-3 neo-inset rounded-2xl py-2 px-3 transition-all duration-300">
                                    <button class="shrink-0 w-10 h-10 min-w-[44px] min-h-[44px] rounded-full neo-flat flex items-center justify-center text-[#F59E0B] transition-transform cursor-pointer" @click="playMessageAudio('{{ $msg['id'] }}', false)">
                                        <svg x-show="currentMsgId !== '{{ $msg['id'] }}' || !isPlaying" class="w-4 h-4 ml-0.5" fill="currentColor" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                        <svg x-show="currentMsgId === '{{ $msg['id'] }}' && isPlaying" class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 9v6m4-6v6"/></svg>
                                    </button>
                                    <div class="flex-1 min-w-[200px] flex flex-col gap-1.5 py-1">
                                        <canvas id="waveform-{{ $msg['id'] }}" width="400" height="48" style="width: 100%; height: 48px; border-radius: 8px; background: transparent;"></canvas>
                                        <input type="range" id="scrubber-{{ $msg['id'] }}" min="0" max="100" value="0" step="0.1" class="w-full appearance-none h-[3px] rounded-sm bg-transparent scrubber-input" style="background: linear-gradient(to right, #F59E0B 0%, rgba(245,240,232,0.2) 0%);">
                                        <div class="flex justify-between w-full">
                                            <span id="time-current-{{ $msg['id'] }}" class="text-[11px] text-amber-400">0:00</span>
                                            <span id="time-total-{{ $msg['id'] }}" class="text-[11px] text-amber-400">0:00</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            @endif

                            {{-- Confidence Score --}}
                            @if($msg['confidence_score'] !== null)
                            <div class="mt-3 pt-3 border-t border-white/10">
                                <div class="ml-auto flex items-center gap-1.5 opacity-40 hover:opacity-100 transition-opacity duration-300 cursor-help" title="Based on {{ $msg['chunks_used'] ?? 0 }} memories">
                                    <svg class="w-3.5 h-3.5 text-[#F59E0B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18v-5.25m0 0a6.01 6.01 0 001.5-.189m-1.5.189a6.01 6.01 0 01-1.5-.189m3.75 7.478a12.06 12.06 0 01-4.5 0m3.75 2.383a14.406 14.406 0 01-3 0M14.25 18v-.192c0-.983.658-1.82 1.508-2.316a7.5 7.5 0 10-7.516 0c.85.496 1.508 1.333 1.508 2.316V18"/></svg>
                                    @php
                                        $cs = $msg['confidence_score'];
                                        $badgeColor = $cs >= 0.75 ? '#8fada8' : ($cs >= 0.50 ? '#F59E0B' : '#e74c3c');
                                    @endphp
                                    <span class="text-[9px] font-bold uppercase tracking-widest" style="color: {{ $badgeColor }}">{{ round($cs * 100) }}% Resonance</span>
                                </div>
                            </div>
                            @endif
                        </div>

                        <div class="flex items-center gap-2 mt-2 px-3 opacity-0 group-hover:opacity-100 transition-opacity duration-300">
                            <span class="text-[9px] uppercase tracking-[0.2em] text-[#8899BB]/50">{{ $msg['created_at'] }}</span>
                        </div>
                    </div>
                    @endif

                </div>
                @endif
            </div>
            @empty
            {{-- Empty State --}}
            <div class="h-full flex flex-col items-center justify-center text-center space-y-6">
                <div class="w-24 h-24 rounded-full bg-[#F59E0B]/5 border border-[#F59E0B]/10 flex items-center justify-center text-4xl shadow-[0_0_50px_rgba(245,158,11,0.05)]" style="animation: gentle-float 6s ease-in-out infinite;">
                    🕯️
                </div>
                <div>
                    <h3 class="text-2xl font-display font-bold text-[#F0F4FF] mb-2">The Silence is Warm</h3>
                    <p class="font-serif italic text-lg text-[#8899BB]/60 max-w-md mx-auto">Share a memory, ask a question, or simply say hello to {{ $persona->name }}...</p>
                </div>
            </div>
            @endforelse

            {{-- Typing / Processing Indicator --}}
            @if($isTyping || $isProcessingVoiceNote)
            <div class="flex justify-start">
                <div class="neo-flat rounded-2xl rounded-bl-sm px-6 py-5">
                    <div class="flex items-center gap-3">
                        @if($isProcessingVoiceNote)
                        {{-- Animated waveform for voice note processing --}}
                        <div class="flex items-end gap-1 h-5">
                            <span class="w-1 bg-[#F59E0B] rounded-full animate-[voicebar_1.2s_ease-in-out_infinite]" style="height:8px"></span>
                            <span class="w-1 bg-[#F59E0B] rounded-full animate-[voicebar_1.2s_ease-in-out_infinite_0.1s]" style="height:16px"></span>
                            <span class="w-1 bg-[#F59E0B] rounded-full animate-[voicebar_1.2s_ease-in-out_infinite_0.2s]" style="height:10px"></span>
                            <span class="w-1 bg-[#F59E0B] rounded-full animate-[voicebar_1.2s_ease-in-out_infinite_0.3s]" style="height:20px"></span>
                            <span class="w-1 bg-[#F59E0B] rounded-full animate-[voicebar_1.2s_ease-in-out_infinite_0.4s]" style="height:12px"></span>
                        </div>
                        <span class="text-[11px] text-[#F59E0B]/80 font-semibold">Listening to your voice...</span>
                        @else
                        <span class="w-2 h-2 rounded-full bg-[#F59E0B]/60 animate-[bounce_1s_infinite_0ms]"></span>
                        <span class="w-2 h-2 rounded-full bg-[#F59E0B]/60 animate-[bounce_1s_infinite_200ms]"></span>
                        <span class="w-2 h-2 rounded-full bg-[#F59E0B]/60 animate-[bounce_1s_infinite_400ms]"></span>
                        @endif
                    </div>
                </div>
            </div>
            @endif
        </div>

        {{-- ═══════════════════════════════════════════════
             INPUT / RECORDING BAR
             ═══════════════════════════════════════════════ --}}
        @include('components.recording-bar')
    </div>

    {{-- Hidden Audio Player --}}
    <audio x-ref="audioPlayer" @ended="isPlaying = false"></audio>

    {{-- Inline Styles for keyframes used in Tailwind arbitrary values --}}
    <style>
        @keyframes voicebar {
            0%, 100% { transform: scaleY(0.4); }
            50% { transform: scaleY(1); }
        }
        @keyframes message-enter {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
        @keyframes gentle-float {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
        }
    </style>

    <script>
window.voiceBubble = function(msgId, audioSrc, durationSec) {
    return {
        msgId, audioSrc, totalDuration: durationSec||0,
        playing:false, elapsed:0, progress:0, bars:[], _tick:null,
        timeDisplay:'0:00',
        init() {
            let h=0, s=String(msgId);
            for(let i=0;i<s.length;i++){h=((h<<5)-h)+s.charCodeAt(i);h|=0;}
            this.bars=Array.from({length:36},()=>{h=((h*1103515245)+12345)&0x7fffffff;return 8+(h%21);});
            this._updateTime();
            const a=this.$refs.audio; if(!a)return;
            a.addEventListener('loadedmetadata',()=>{if(a.duration&&isFinite(a.duration)){this.totalDuration=a.duration;this._updateTime();}});
            a.addEventListener('ended',()=>{this.playing=false;this.elapsed=0;this.progress=0;this._stopTick();this._updateTime();});
            a.addEventListener('pause',()=>{if(!a.ended){this.playing=false;this._stopTick();}});
            a.addEventListener('error',()=>{this.playing=false;this._stopTick();this.timeDisplay='Error';});
        },
        togglePlay() {
            const a=this.$refs.audio; if(!a)return;
            if(this.playing){a.pause();this.playing=false;this._stopTick();return;}
            this.$dispatch('audio-play',{msgId:this.msgId});
            a.play().then(()=>{this.playing=true;this._startTick();}).catch(()=>{this.playing=false;});
        },
        handleGlobalPlay(d){if(d.msgId!==this.msgId&&this.playing){const a=this.$refs.audio;if(a)a.pause();this.playing=false;this._stopTick();}},
        seekFromClick(e){
            const a=this.$refs.audio; if(!a||!a.duration)return;
            const r=e.currentTarget.getBoundingClientRect();
            const p=Math.max(0,Math.min(1,(e.clientX-r.left)/r.width));
            a.currentTime=p*a.duration; this.elapsed=a.currentTime; this.progress=p; this._updateTime();
        },
        _startTick(){this._stopTick();this._tick=setInterval(()=>{const a=this.$refs.audio;if(!a||a.paused||a.ended){this._stopTick();return;}this.elapsed=a.currentTime;this.progress=a.duration?a.currentTime/a.duration:0;this._updateTime();},100);},
        _stopTick(){if(this._tick){clearInterval(this._tick);this._tick=null;}},
        _updateTime(){const f=s=>{if(!isFinite(s)||s<0)return'0:00';return`${Math.floor(s/60)}:${String(Math.floor(s%60)).padStart(2,'0')}`;};this.timeDisplay=this.totalDuration>0?`${f(this.elapsed)} / ${f(this.totalDuration)}`:f(this.elapsed);}
    };
};
</script>

    {{-- Global JS Variables for Voice Engine --}}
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
