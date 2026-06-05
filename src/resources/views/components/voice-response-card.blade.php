{{-- voice-response-card.blade.php — AI persona voice response (WhatsApp-style compact pill) --}}
{{-- Props: $msg (array with id, content, audio_path, audio_url, audio_duration_seconds, confidence_score, chunks_used, created_at, message_type) --}}

@php
    $msgId = $msg['id'];
    $audioSrc = '/audio-stream/' . $msgId;
    $durationSec = $msg['audio_duration_seconds'] ?? 0;
    $durationMin = floor($durationSec / 60);
    $durationSecRem = str_pad(floor($durationSec % 60), 2, '0', STR_PAD_LEFT);
    $totalDisplay = $durationMin . ':' . $durationSecRem;
    $hasAudio = $msg['audio_path'] || $msg['audio_url'];
    $isSynthesizing = !$hasAudio && ($msg['message_type'] ?? 'text') === 'voice_note' && $msg['audio_url'] !== '';
    $isFailed = !$hasAudio && ($msg['message_type'] ?? 'text') === 'voice_note' && $msg['audio_url'] === '';
@endphp

@if($hasAudio)
<div class="voicra-voice-bubble voicra-voice-bubble--received"
     x-data="voiceBubble('{{ $msgId }}', '{{ $audioSrc }}', {{ $durationSec }}, false)"
     x-init="init()"
     @audio-play.window="handleGlobalPlay($event.detail)"
>
    {{-- Play/Pause Button --}}
    <button class="voicra-vb__play voicra-vb__play--received"
            @click="togglePlay()"
            type="button"
            aria-label="Play voice message">
        <svg x-show="!playing" class="voicra-vb__icon" viewBox="0 0 24 24" fill="currentColor">
            <path d="M8 5v14l11-7z"/>
        </svg>
        <svg x-show="playing" class="voicra-vb__icon" viewBox="0 0 24 24" fill="currentColor">
            <rect x="6" y="5" width="4" height="14" rx="1"/>
            <rect x="14" y="5" width="4" height="14" rx="1"/>
        </svg>
    </button>

    {{-- Waveform --}}
    <div class="voicra-vb__waveform" @click="seekFromClick($event)" id="vb-waveform-{{ $msgId }}">
        <template x-for="(bar, i) in bars" :key="i">
            <div class="voicra-vb__bar"
                 :style="`height:${bar}px`"
                 :class="{ 'voicra-vb__bar--played': (i / bars.length) <= progress, 'voicra-vb__bar--received': true }">
            </div>
        </template>
        {{-- Scrubber dot --}}
        <div class="voicra-vb__scrubber"
             :style="`left: ${progress * 100}%`">
        </div>
    </div>

    {{-- Time Display --}}
    <span class="voicra-vb__time" x-text="timeDisplay">0:00 / {{ $totalDisplay }}</span>

    {{-- Persona Avatar (32px) --}}
    <div class="voicra-vb__avatar">
        @if($persona->profile_photo_path ?? false)
        <img src="@voicraUrl($persona->profile_photo_path)" alt="{{ $persona->name }}" class="voicra-vb__avatar-img">
        @else
        <span class="voicra-vb__avatar-letter">{{ substr($persona->name ?? 'P', 0, 1) }}</span>
        @endif
    </div>

    {{-- Hidden audio element --}}
    <audio x-ref="audio" preload="metadata" style="display:none">
        <source src="{{ $audioSrc }}" type="audio/webm">
    </audio>
</div>
@elseif($isFailed)
{{-- Synthesis failed state --}}
<div class="voicra-voice-bubble voicra-voice-bubble--received voicra-voice-bubble--error">
    <svg class="w-4 h-4 text-red-400/80 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
    <span class="text-[11px] text-red-400/80 font-medium tracking-wide">Voice synthesis failed</span>
</div>
@elseif($isSynthesizing)
{{-- Synthesizing state --}}
<div class="voicra-voice-bubble voicra-voice-bubble--received voicra-voice-bubble--synth">
    <span class="w-1.5 h-1.5 rounded-full bg-[#00D4FF] animate-[bounce_1s_infinite_0ms]"></span>
    <span class="w-1.5 h-1.5 rounded-full bg-[#00D4FF] animate-[bounce_1s_infinite_200ms]"></span>
    <span class="w-1.5 h-1.5 rounded-full bg-[#00D4FF] animate-[bounce_1s_infinite_400ms]"></span>
    <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#00D4FF]/80 ml-1">Synthesizing Voice...</span>
</div>
@endif

{{-- Timestamp (outside bubble) --}}
<div class="voicra-vb__meta voicra-vb__meta--received">
    <span>{{ $msg['created_at'] }}</span>
</div>
