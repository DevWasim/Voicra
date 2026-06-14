<div
    @if($active) wire:poll.1500ms="poll" @endif
    x-data
    @voice-ready.window="setTimeout(() => { window.location.href = '{{ route('chat', ['personaId' => $persona->id]) }}'; }, 900)"
    class="vcp-wrap"
>
    <style>
        .vcp-wrap {
            --vcp-surface: rgba(255,255,255,0.03);
            --vcp-border: rgba(255,255,255,0.07);
            --vcp-accent: #34d399;
            --vcp-accent-2: #22d3ee;
            --vcp-text-muted: rgba(255,255,255,0.35);
            width: 100%;
        }
        .vcp-track {
            position: relative; width: 100%; height: 12px; border-radius: 9999px;
            background: var(--vcp-surface); border: 1px solid var(--vcp-border); overflow: hidden;
        }
        .vcp-fill {
            height: 100%; border-radius: 9999px;
            background: linear-gradient(90deg, var(--vcp-accent), var(--vcp-accent-2));
            box-shadow: 0 0 18px rgba(52,211,153,0.45);
            transition: width 1.4s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .vcp-fill::after {
            content: ''; position: absolute; inset: 0;
            background: linear-gradient(90deg, transparent, rgba(255,255,255,0.25), transparent);
            transform: translateX(-100%); animation: vcp-sheen 1.8s infinite;
        }
        @keyframes vcp-sheen { 100% { transform: translateX(100%); } }
    </style>

    <div class="flex items-center justify-between mb-2">
        <span class="text-sm font-semibold text-white/90">{{ $label }}</span>
        <span class="text-sm font-bold text-emerald-300">{{ $percent }}%</span>
    </div>

    <div class="vcp-track">
        <div class="vcp-fill" style="width: {{ $percent }}%"></div>
    </div>

    <p class="mt-2 text-xs uppercase tracking-[0.18em] font-semibold" style="color: var(--vcp-text-muted);">
        {{ $this->etaLabel() }}
    </p>
</div>
