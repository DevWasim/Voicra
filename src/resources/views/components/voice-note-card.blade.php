{{-- voice-note-card.blade.php — User sent voice message (WhatsApp-style compact pill) --}}
{{-- Props: $msg (array with id, content, audio_path, audio_url, audio_duration_seconds, created_at, message_type) --}}

@php
    $msgId = $msg['id'];
    $audioSrc = '/audio-stream/' . $msgId;
    $durationSec = $msg['audio_duration_seconds'] ?? 0;
    $durationMin = floor($durationSec / 60);
    $durationSecRem = str_pad(floor($durationSec % 60), 2, '0', STR_PAD_LEFT);
    $totalDisplay = $durationMin . ':' . $durationSecRem;
@endphp

<div class="voicra-voice-bubble voicra-voice-bubble--sent"
     x-data="voiceBubble('{{ $msgId }}', '{{ $audioSrc }}', {{ $durationSec }}, true)"
     x-init="init()"
     @audio-play.window="handleGlobalPlay($event.detail)"
>
    {{-- Play/Pause Button --}}
    <button class="voicra-vb__play voicra-vb__play--sent"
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
                 :class="{ 'voicra-vb__bar--played': (i / bars.length) <= progress, 'voicra-vb__bar--sent': true }">
            </div>
        </template>
        {{-- Scrubber dot --}}
        <div class="voicra-vb__scrubber"
             :style="`left: ${progress * 100}%`">
        </div>
    </div>

    {{-- Time Display --}}
    <span class="voicra-vb__time" x-text="timeDisplay">0:00 / {{ $totalDisplay }}</span>

    {{-- Hidden audio element --}}
    <audio x-ref="audio" preload="metadata" style="display:none">
        <source src="{{ $audioSrc }}" type="audio/webm">
    </audio>
</div>

{{-- Timestamp & read receipt (outside bubble) --}}
<div class="voicra-vb__meta voicra-vb__meta--sent">
    <span>{{ $msg['created_at'] }}</span>
    <svg class="voicra-vb__check" viewBox="0 0 24 24" fill="none" stroke="currentColor">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
    </svg>
</div>
