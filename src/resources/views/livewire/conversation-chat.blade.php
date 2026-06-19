<div class="h-[calc(100vh-40px)] flex flex-col fade-enter sanctuary-bg"
     x-data="voiceNoteApp('{{ $conversation?->id ?? '' }}', '{{ $persona->id }}')"
     x-init="scrollToBottom()"
     wire:poll.5s="checkAudio">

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

    {{-- Plan Quota Reached Modal --}}
    @if($quotaBlocked)
    <div class="fixed inset-0 bg-[#0D0D1A]/90 backdrop-blur-xl z-[100] flex items-center justify-center p-6 transition-all duration-700">
        <div class="card-premium max-w-md text-center space-y-6 shadow-[0_0_50px_rgba(245,158,11,0.15)]">
            <div class="text-5xl animate-float">🌙</div>
            <h2 class="text-3xl font-display font-bold text-[#F0F4FF]">You've reached your monthly limit</h2>
            <p class="text-[#8899BB] leading-relaxed">{{ $quotaMessage }}</p>
            <div class="h-[1px] w-24 mx-auto bg-gradient-to-r from-transparent via-[#F59E0B]/30 to-transparent"></div>
            <p class="text-sm italic text-[#F59E0B]/80 font-serif">Upgrade to keep their memory close, without limits.</p>
            <button type="button" wire:click="openUpgrade"
                    class="btn-pill btn-gold w-full mt-4 shadow-[0_0_20px_rgba(245,158,11,0.2)] hover:shadow-[0_0_30px_rgba(245,158,11,0.4)] transition-all">
                Upgrade my plan
            </button>
            <a href="{{ route('dashboard') }}" class="block text-sm text-[#8899BB] hover:text-white transition-colors">Return to Sanctuary</a>
        </div>
    </div>
    @endif

    {{-- Live Voice Coming Soon Modal --}}
    <div x-data="{ show: false }" 
         @open-live-voice-modal.window="show = true" 
         x-cloak
         x-show="show" 
         class="fixed inset-0 z-[200] flex items-center justify-center p-6">
         
        {{-- Backdrop --}}
        <div x-show="show" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="absolute inset-0 bg-[#0D0D1A]/80 backdrop-blur-xl"
             @click="show = false"></div>
             
        {{-- Modal Card --}}
        <div x-show="show" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-8 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-8 scale-95"
             class="relative w-full max-w-md bg-gradient-to-b from-[#1A1A2E] to-[#0D0D1A] border border-[#F59E0B]/20 rounded-3xl p-8 text-center shadow-[0_0_50px_rgba(245,158,11,0.15)] overflow-hidden">
            
            <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-transparent via-[#F59E0B] to-transparent opacity-50"></div>
            
            <div class="mx-auto w-16 h-16 rounded-full bg-[#F59E0B]/10 border border-[#F59E0B]/30 flex items-center justify-center mb-6 shadow-[0_0_20px_rgba(245,158,11,0.2)]">
                <svg class="w-8 h-8 text-[#F59E0B]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 18.75a6 6 0 006-6v-1.5m-6 7.5a6 6 0 01-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 01-3-3V4.5a3 3 0 116 0v8.25a3 3 0 01-3 3z"/></svg>
            </div>

            <h2 class="text-2xl font-display font-bold text-[#F0F4FF] mb-3">Live Voice is Evolving</h2>
            
            <p class="text-[#8899BB] leading-relaxed text-sm mb-6">
                We are carefully crafting an immersive real-time voice experience. This feature is currently in the sanctuary workshop and will be an exclusive addition for our <span class="text-[#F59E0B] font-semibold">Premium</span> members once perfected.
            </p>
            
            <button @click="show = false" class="w-full py-3 rounded-full bg-white/5 hover:bg-white/10 border border-white/10 text-white font-medium transition-colors cursor-pointer">
                I'll wait gracefully
            </button>
        </div>
    </div>

    {{-- Settings Modal --}}
    <div x-data="{ show: false }" 
         @open-settings-modal.window="show = true" 
         x-cloak
         x-show="show" 
         class="fixed inset-0 z-[200] flex items-center justify-center p-6">
         
        {{-- Backdrop --}}
        <div x-show="show" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="absolute inset-0 bg-[#0D0D1A]/80 backdrop-blur-xl"
             @click="show = false"></div>
             
        {{-- Modal Card --}}
        <div x-show="show" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0 translate-y-8 scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 scale-100"
             x-transition:leave-end="opacity-0 translate-y-8 scale-95"
             class="relative w-full max-w-lg bg-gradient-to-b from-[#1A1A2E] to-[#0D0D1A] border border-[#F59E0B]/20 rounded-3xl p-8 shadow-[0_0_50px_rgba(245,158,11,0.15)] overflow-hidden">
            
            <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r from-transparent via-[#F59E0B] to-transparent opacity-50"></div>
            
            <h2 class="text-2xl font-display font-bold text-[#F0F4FF] mb-2 text-center">Settings</h2>
            <p class="text-[#8899BB] text-sm text-center mb-8">Update how {{ $persona->name }} speaks.</p>

            <div class="flex flex-col gap-4">
                {{-- Brief & Direct (Premium) --}}
                <label class="block {{ !Auth::user()->isPremium() ? 'opacity-40 cursor-not-allowed' : 'cursor-pointer' }}">
                    <input type="radio" wire:model="responseStyle" value="short" wire:click="updateResponseStyle('short')" class="sr-only peer" @if(!Auth::user()->isPremium()) disabled @endif>
                    <div class="flex items-center gap-4 p-4 rounded-xl border border-white/10 bg-white/5 peer-checked:border-purple-400/40 peer-checked:bg-purple-500/10 transition-all hover:bg-white/10">
                        <div class="flex-1">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-bold text-white">Brief & Direct</span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider bg-purple-400/10 text-purple-400 border border-purple-400/20">Premium</span>
                            </div>
                            <p class="text-xs text-white/50 mt-1">Concise, focused replies — 1 to 2 sentences</p>
                        </div>
                    </div>
                </label>

                {{-- Warm & Natural (Free) --}}
                <label class="block cursor-pointer">
                    <input type="radio" wire:model="responseStyle" value="natural" wire:click="updateResponseStyle('natural')" class="sr-only peer">
                    <div class="flex items-center gap-4 p-4 rounded-xl border border-white/10 bg-white/5 peer-checked:border-cyan-400/40 peer-checked:bg-cyan-500/10 transition-all hover:bg-white/10">
                        <div class="flex-1">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-bold text-white">Warm & Natural</span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider bg-cyan-400/10 text-cyan-400 border border-cyan-400/20">Free</span>
                            </div>
                            <p class="text-xs text-white/50 mt-1">Balanced, human-like conversation</p>
                        </div>
                    </div>
                </label>

                {{-- Deep & Detailed (Premium) --}}
                <label class="block {{ !Auth::user()->isPremium() ? 'opacity-40 cursor-not-allowed' : 'cursor-pointer' }}">
                    <input type="radio" wire:model="responseStyle" value="detailed" wire:click="updateResponseStyle('detailed')" class="sr-only peer" @if(!Auth::user()->isPremium()) disabled @endif>
                    <div class="flex items-center gap-4 p-4 rounded-xl border border-white/10 bg-white/5 peer-checked:border-amber-400/40 peer-checked:bg-amber-500/10 transition-all hover:bg-white/10">
                        <div class="flex-1">
                            <div class="flex items-center gap-2">
                                <span class="text-sm font-bold text-white">Deep & Detailed</span>
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[9px] font-bold uppercase tracking-wider bg-amber-400/10 text-amber-400 border border-amber-400/20">Premium</span>
                            </div>
                            <p class="text-xs text-white/50 mt-1">Rich stories, memories, and elaborate answers</p>
                        </div>
                    </div>
                </label>
            </div>
            
            <button @click="show = false" class="w-full mt-8 py-3 rounded-full bg-[#F59E0B]/10 hover:bg-[#F59E0B]/20 border border-[#F59E0B]/30 text-[#F59E0B] font-medium transition-colors cursor-pointer">
                Done
            </button>
        </div>
    </div>

    {{-- Voice Cloning Overlay --}}
    @if($isCloningVoice)
    <div class="fixed inset-0 bg-[#0D0D1A]/90 backdrop-blur-xl z-[100] flex items-center justify-center p-6 transition-all duration-700">
        <div class="card-premium max-w-md text-center space-y-6 shadow-[0_0_50px_rgba(245,158,11,0.1)] border-[#F59E0B]/20">
            <div class="relative w-24 h-24 mx-auto mb-8">
                <div class="absolute inset-0 rounded-full border border-[#F59E0B]/20 animate-[ping_3s_cubic-bezier(0,0,0.2,1)_infinite]"></div>
                <div class="absolute inset-2 rounded-full border border-[#F59E0B]/40 animate-[ping_3s_cubic-bezier(0,0,0.2,1)_infinite_0.5s]"></div>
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
    <div class="relative z-10 flex items-center gap-4 px-6 py-4 sanctuary-header">
        {{-- Back Arrow --}}
        <a href="{{ route('dashboard') }}" class="w-10 h-10 flex items-center justify-center rounded-full text-white/50 hover:text-white hover:bg-white/10 transition-all cursor-pointer" aria-label="Back to dashboard">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.5 19.5L3 12m0 0l7.5-7.5M3 12h18"/></svg>
        </a>

        {{-- Persona Avatar --}}
        <div class="sanctuary-avatar">
            @if($persona->profile_photo_path)
            <img id="persona-avatar" src="@voicraUrl($persona->profile_photo_path)" class="w-full h-full object-cover" alt="{{ $persona->name }}">
            @else
            <div id="persona-avatar" class="text-xl font-display font-bold text-[#F59E0B]">
                {{ substr($persona->name, 0, 1) }}
            </div>
            @endif
        </div>

        {{-- Persona Name & Relationship --}}
        <div class="flex-1">
            <h3 class="text-xl font-display font-bold text-white tracking-wide">{{ $persona->name }}</h3>
            <p class="text-[11px] text-[#F59E0B]/80 uppercase tracking-[0.2em] font-medium">{{ $persona->relationship }} · Memory Collection</p>
        </div>

        {{-- Action Buttons --}}
        <div class="flex items-center gap-3">
            {{-- LISTENING Badge --}}
            <div class="px-3 py-1.5 rounded-full bg-[#F59E0B]/10 border border-[#F59E0B]/20 flex items-center gap-2 shadow-[0_0_10px_rgba(245,158,11,0.1)]">
                <span class="w-2 h-2 rounded-full bg-[#F59E0B] shadow-[0_0_5px_#F59E0B] animate-pulse"></span>
                <span class="text-[10px] font-bold text-[#F59E0B] uppercase tracking-widest">Listening</span>
            </div>

            {{-- Memory Feature Badge --}}
            @if($this->hasMemory)
                {{-- Paid user: Memory Active badge --}}
                <div class="px-3 py-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/20 flex items-center gap-2 shadow-[0_0_10px_rgba(16,185,129,0.1)] cursor-default"
                     title="I remember you across conversations">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 shadow-[0_0_5px_rgb(52,211,153)] animate-pulse"></span>
                    <span class="text-[10px] font-bold text-emerald-400 uppercase tracking-widest">Memory Active</span>
                </div>
            @else
                {{-- Free user: Locked upgrade badge --}}
                <button type="button"
                        wire:click="openUpgrade"
                        class="px-3 py-1.5 rounded-full bg-white/5 border border-white/10 flex items-center gap-2 hover:bg-white/10 transition-colors cursor-pointer"
                        title="Upgrade your plan to enable persistent memory">
                    <svg class="w-3.5 h-3.5 text-white/40" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                    <span class="text-[10px] font-medium text-white/40 uppercase tracking-wider">Memory</span>
                </button>
            @endif

            {{-- Settings Button --}}
            <button type="button" @click="$dispatch('open-settings-modal')" class="w-10 h-10 flex items-center justify-center rounded-full text-white/50 hover:text-[#F59E0B] hover:bg-[#F59E0B]/10 transition-all cursor-pointer" aria-label="Settings">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
            </button>

            {{-- Live Call Button --}}
            <button type="button" @click="$dispatch('open-live-voice-modal')" class="px-4 py-2 rounded-full bg-gradient-to-r from-[#F59E0B] to-[#D97706] text-[#0D0D1A] font-bold text-sm flex items-center gap-2 shadow-[0_0_15px_rgba(245,158,11,0.3)] hover:shadow-[0_0_25px_rgba(245,158,11,0.5)] transition-all transform hover:scale-105 active:scale-95 cursor-pointer">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/></svg>
                <span>Live Voice</span>
            </button>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════
         CHAT BODY
         ═══════════════════════════════════════════════════ --}}
    <div class="relative z-10 flex-1 overflow-hidden flex flex-col">

        {{-- ── Memory Preservation Mode Banner ─────────── --}}
        @if($showWarningBanner || $griefNudge)
        <div x-data="{ bannerVisible: true }" x-show="bannerVisible" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0" class="relative px-6 sm:px-8 py-4 bg-gradient-to-r from-indigo-900/20 via-indigo-800/10 to-transparent border-b border-[#F59E0B]/10 backdrop-blur-md overflow-hidden">
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <svg class="w-5 h-5 text-[#F59E0B] flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z"/></svg>
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-[0.15em] text-[#F59E0B]">
                            @if($showWarningBanner) Memory Preservation Mode Active @else Gentle Reminder @endif
                        </p>
                        <p class="text-[11px] text-[#8899BB] mt-0.5">
                            @if($showWarningBanner) You are in a safe, private space. All conversations are encrypted and preserved with care. @else Support resources are available if you need them. @endif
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
        <div class="flex-1 overflow-y-auto sanctuary-feed scroll-smooth" id="chat-messages" x-ref="chatMessages">
            @forelse($messages as $msg)

            {{-- Date Separator (shown for first message or date change) --}}
            @if($loop->first || \Carbon\Carbon::parse($msg['created_at'])->format('Y-m-d') !== \Carbon\Carbon::parse($messages[$loop->index - 1]['created_at'] ?? $msg['created_at'])->format('Y-m-d'))
            <div class="flex justify-center my-4">
                <span class="px-4 py-1 rounded-full bg-white/5 border border-white/10 text-[10px] text-white/40 uppercase tracking-[0.2em] font-bold">Today</span>
            </div>
            @endif

            <div class="sanctuary-msg-wrapper {{ $msg['role'] === 'user' ? 'sent' : 'received' }}" wire:key="msg-{{ $msg['id'] }}">

                {{-- ── USER MESSAGES ────────────────────── --}}
                @if($msg['role'] === 'user')
                    @if(($msg['message_type'] ?? 'text') === 'voice_note' || !empty($msg['audio_path']) || !empty($msg['audio_url']))
                    {{-- User Voice Note Card --}}
                    @include('components.voice-note-card', ['msg' => $msg])
                    @else
                    <div class="sanctuary-msg-card sent">
                        <div>{!! nl2br(e($msg['content'])) !!}</div>
                        <div class="sanctuary-msg-meta">
                            {{ $msg['created_at'] }}
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" class="w-3 h-3"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        </div>
                    </div>
                    @endif

                {{-- ── PERSONA MESSAGES ─────────────────── --}}
                @else
                    @if(($msg['message_type'] ?? 'text') === 'voice_note' || !empty($msg['audio_path']) || !empty($msg['audio_url']))
                    {{-- Persona Voice Response Card --}}
                    @include('components.voice-response-card', ['msg' => $msg])
                    @else
                    <div class="sanctuary-msg-card received">
                        <div>{!! nl2br(e($msg['content'])) !!}</div>
                        <div class="sanctuary-msg-meta">{{ $msg['created_at'] }}</div>
                    </div>
                    @endif
                @endif
            </div>
            @empty
            {{-- Empty State --}}
            <div class="h-full flex flex-col items-center justify-center text-center space-y-6">
                <div class="w-24 h-24 rounded-full bg-[#F59E0B]/5 border border-[#F59E0B]/10 flex items-center justify-center text-4xl shadow-[0_0_50px_rgba(245,158,11,0.05)] animate-float">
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
            <div class="sanctuary-msg-wrapper received">
                <div class="sanctuary-msg-card received">
                    <div class="sanctuary-processing">
                        <span></span><span></span><span></span>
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
