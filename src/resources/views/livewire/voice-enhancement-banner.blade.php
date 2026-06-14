<div>
    @if($active)
        <div
            wire:poll.3000ms="poll"
            x-data="{ show: true }"
            x-show="show"
            x-transition:leave="transition ease-in duration-500"
            x-transition:leave-start="opacity-100 translate-y-0"
            x-transition:leave-end="opacity-0 translate-y-4"
            @if(! $active) x-init="show = false" @endif
            class="veb-chip"
            role="status"
            aria-live="polite"
        >
            <style>
                .veb-chip {
                    position: fixed; bottom: 24px; right: 24px; z-index: 9999;
                    display: flex; align-items: center; gap: 12px;
                    padding: 12px 18px; border-radius: 9999px;
                    background: rgba(13, 13, 26, 0.55);
                    border: 1px solid rgba(52, 211, 153, 0.25);
                    backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);
                    box-shadow: 0 12px 40px rgba(0,0,0,0.35);
                    color: #f0f4ff; font-size: 13px; font-weight: 600;
                    font-family: 'Inter', sans-serif;
                }
                .veb-dot {
                    width: 8px; height: 8px; border-radius: 50%;
                    background: #34d399; box-shadow: 0 0 10px #34d399;
                    animation: veb-pulse 1.6s ease-in-out infinite;
                }
                @keyframes veb-pulse {
                    0%, 100% { opacity: 1; transform: scale(1); }
                    50% { opacity: 0.35; transform: scale(0.6); }
                }
                .veb-spin { animation: veb-rotate 1.4s linear infinite; }
                @keyframes veb-rotate { 100% { transform: rotate(360deg); } }
            </style>

            <span class="veb-dot"></span>
            <span>✨ Perfecting {{ $persona->name }}'s voice…</span>
            <svg class="veb-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#34d399" stroke-width="2.5">
                <path stroke-linecap="round" d="M21 12a9 9 0 1 1-6.219-8.56"/>
            </svg>
        </div>
    @endif
</div>
