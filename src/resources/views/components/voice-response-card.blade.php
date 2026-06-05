@php
$msgId = $msg['id'];
$audioSrc = '/audio-stream/' . $msgId;
$dur = $msg['audio_duration_seconds'] ?? 0;
$hasAudio = !empty($msg['audio_path']) || !empty($msg['audio_url']);
@endphp
<div style="display:flex;flex-direction:column;align-items:flex-start">
@if($hasAudio)
<div class="vb-bubble vb-received"
     x-data="voiceBubble('{{ $msgId }}','{{ $audioSrc }}',{{ $dur }})"
     x-init="init()"
     @audio-play.window="handleGlobalPlay($event.detail)">
    <button class="vb-btn vb-btn-received" @click="togglePlay()" type="button" aria-label="Play">
        <svg x-show="!playing" viewBox="0 0 24 24" fill="currentColor" width="16" height="16"><path d="M8 5v14l11-7z"/></svg>
        <svg x-show="playing" viewBox="0 0 24 24" fill="currentColor" width="16" height="16"><rect x="6" y="5" width="4" height="14" rx="1"/><rect x="14" y="5" width="4" height="14" rx="1"/></svg>
    </button>
    <div class="vb-wave" @click="seekFromClick($event)">
        <template x-for="(h,i) in bars" :key="i">
            <div class="vb-bar" :class="(i/bars.length)<=progress?'vb-bar-played':''" :style="`height:${h}px`"></div>
        </template>
        <div class="vb-dot" :style="`left:${progress*100}%`"></div>
    </div>
    <span class="vb-time" x-text="timeDisplay">0:00</span>
    <div class="vb-avatar">
        @if(!empty($persona->profile_photo_path))
            <img src="@voicraUrl($persona->profile_photo_path)" alt="{{ $persona->name ?? '' }}" style="width:100%;height:100%;object-fit:cover;border-radius:50%">
        @else
            <span style="font-size:12px;font-weight:700;color:#00D4FF;text-transform:uppercase">{{ substr($persona->name ?? 'P',0,1) }}</span>
        @endif
    </div>
    <audio x-ref="audio" preload="metadata" style="display:none">
        <source src="{{ $audioSrc }}" type="audio/webm">
    </audio>
</div>
@else
<div class="vb-bubble vb-received" style="padding:10px 16px;gap:6px">
    <span style="width:6px;height:6px;border-radius:50%;background:#00D4FF;animation:bounce 1s infinite 0ms;display:inline-block"></span>
    <span style="width:6px;height:6px;border-radius:50%;background:#00D4FF;animation:bounce 1s infinite 200ms;display:inline-block"></span>
    <span style="width:6px;height:6px;border-radius:50%;background:#00D4FF;animation:bounce 1s infinite 400ms;display:inline-block"></span>
    <span style="font-size:10px;color:rgba(0,212,255,.8);margin-left:4px;font-weight:700;letter-spacing:.15em">Synthesizing…</span>
</div>
@endif
<div class="vb-meta vb-meta-received" style="margin-top:3px;padding:0 4px">
    <span style="font-size:10px;color:rgba(255,255,255,.4)">{{ \Carbon\Carbon::parse($msg['created_at'])->format('g:i A') }}</span>
</div>
</div>
