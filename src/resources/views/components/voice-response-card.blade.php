@php
$msgId = $msg['id'];
$audioSrc = '/audio-stream/' . $msgId;
$dur = $msg['audio_duration_seconds'] ?? 0;
$hasAudio = !empty($msg['audio_path']) || !empty($msg['audio_url']);
$content = trim((string) ($msg['content'] ?? ''));
$isProcessing = !$hasAudio && (($msg['message_type'] ?? 'text') === 'voice_note');
$time = $msg['created_at'] ?? '';
@endphp

@if($hasAudio)
<div class="sanctuary-msg-card received"
     x-data="voiceBubble('{{ $msgId }}','{{ $audioSrc }}',{{ $dur }})"
     x-init="init()"
     @audio-play.window="handleGlobalPlay($event.detail)">
    <div class="sanctuary-audio-player">
        <button class="sanctuary-play-btn" @click="togglePlay()" type="button" :aria-label="playing ? 'Pause voice note' : 'Play voice note'">
            <svg x-show="!playing" viewBox="0 0 24 24" fill="currentColor" width="18" height="18"><path d="M8 5v14l11-7z"/></svg>
            <svg x-show="playing" viewBox="0 0 24 24" fill="currentColor" width="18" height="18"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
        </button>
        <div class="sanctuary-wave" @click="seekFromClick($event)" role="slider" aria-label="Seek voice note" tabindex="0">
            <template x-for="(h,i) in bars" :key="i">
                <div class="sanctuary-bar" :class="(i/bars.length)<=progress?'sanctuary-bar-played':''" :style="`height:${h}px`"></div>
            </template>
        </div>
        <span class="sanctuary-audio-time" x-text="timeDisplay">0:00</span>
        <audio x-ref="audio" preload="metadata" style="display:none">
            <source src="{{ $audioSrc }}" type="audio/webm">
        </audio>
    </div>
    <div class="sanctuary-msg-meta">
        {{ $time }}
    </div>
</div>
@elseif($isProcessing)
<div class="sanctuary-msg-card received">
    <div class="sanctuary-processing">
        <span></span><span></span><span></span>
    </div>
    <div class="sanctuary-msg-meta">
        {{ $time }}
    </div>
</div>
@else
<div class="sanctuary-msg-card received">
    <div>{!! nl2br(e($content)) !!}</div>
    <div class="sanctuary-msg-meta">{{ $time }}</div>
</div>
@endif
