@php
$msgId = $msg['id'];
$audioSrc = '/audio-stream/' . $msgId;
$dur = $msg['audio_duration_seconds'] ?? 0;
$totalDisplay = floor($dur/60).':'.str_pad(floor($dur%60),2,'0',STR_PAD_LEFT);
@endphp
<style>
.vb-wrap{display:flex;flex-direction:column;align-items:flex-end}
.vb-bubble{display:flex;align-items:center;gap:8px;padding:6px 10px 6px 6px;border-radius:18px;min-height:52px;max-height:64px;max-width:320px;width:fit-content;position:relative;box-sizing:border-box}
.vb-sent{background:rgba(0,212,255,.12);border:1px solid rgba(0,212,255,.28)}
.vb-received{background:rgba(24,20,50,.95)}
.vb-btn{width:40px;height:40px;min-width:44px;min-height:44px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;border:none;cursor:pointer;transition:transform 150ms ease}
.vb-btn:hover{transform:scale(1.05)}.vb-btn:active{transform:scale(.95)}
.vb-btn-sent{background:#fff;color:#0A0A0F}.vb-btn-received{background:#00D4FF;color:#0A0A0F}
.vb-btn svg:first-of-type{margin-left:2px}
.vb-wave{flex:1;display:flex;align-items:center;gap:3px;height:32px;position:relative;cursor:pointer;min-width:80px;min-height:44px;padding:6px 0}
.vb-bar{width:2px;border-radius:1px;flex-shrink:0;background:rgba(0,212,255,.35);transition:background 150ms ease}
.vb-bar-played{background:#00D4FF}
.vb-dot{position:absolute;top:50%;width:8px;height:8px;border-radius:50%;background:#00D4FF;transform:translate(-50%,-50%);pointer-events:none;box-shadow:0 0 5px rgba(0,212,255,.6);transition:left 100ms linear}
.vb-time{font-family:ui-monospace,monospace;font-size:11px;color:rgba(255,255,255,.65);white-space:nowrap;flex-shrink:0;min-width:68px;text-align:right;user-select:none}
.vb-avatar{width:32px;height:32px;border-radius:50%;overflow:hidden;flex-shrink:0;background:rgba(0,212,255,.12);display:flex;align-items:center;justify-content:center}
.vb-meta{display:flex;align-items:center;gap:4px;margin-top:3px;padding:0 4px}
.vb-meta span{font-size:10px;color:rgba(255,255,255,.4)}
.vb-meta-sent{justify-content:flex-end}.vb-meta-received{justify-content:flex-start}
</style>
<div class="vb-wrap">
<div class="vb-bubble vb-sent"
     x-data="voiceBubble('{{ $msgId }}','{{ $audioSrc }}',{{ $dur }})"
     x-init="init()"
     @audio-play.window="handleGlobalPlay($event.detail)">
    <button class="vb-btn vb-btn-sent" @click="togglePlay()" type="button" aria-label="Play">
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
    <audio x-ref="audio" preload="metadata" style="display:none">
        <source src="{{ $audioSrc }}" type="audio/webm">
    </audio>
</div>
<div class="vb-meta vb-meta-sent">
    <span>{{ \Carbon\Carbon::parse($msg['created_at'])->format('g:i A') }}</span>
    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="rgba(255,255,255,.4)"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
</div>
</div>
