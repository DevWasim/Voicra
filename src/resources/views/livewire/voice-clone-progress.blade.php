<div
    x-data="voiceCloneProgress({
        endpoint: @js($this->progressUrl),
        redirectUrl: @js($this->redirectUrl),
        percent: @js($percent),
        label: @js($label),
        eta: @js($etaSeconds),
    })"
    x-init="start()"
    class="vcp-wrap"
    wire:ignore
>
    <style>
        .vcp-wrap {
            --vcp-surface: rgba(255,255,255,0.03);
            --vcp-border: rgba(255,255,255,0.07);
            --vcp-accent: #34d399;
            --vcp-accent-2: #22d3ee;
            --vcp-text-muted: rgba(255,255,255,0.35);
            --progress-width: 0%;
            width: 100%;
        }
        .vcp-track {
            position: relative; width: 100%; height: 12px; border-radius: 9999px;
            background: var(--vcp-surface); border: 1px solid var(--vcp-border); overflow: hidden;
        }
        .vcp-fill {
            position: relative;
            height: 100%; border-radius: 9999px;
            width: var(--progress-width);
            background: linear-gradient(90deg, var(--vcp-accent), var(--vcp-accent-2));
            /* Glowing accent fill per spec: accent @0.4 opacity, 4px spread. */
            box-shadow: 0 0 12px 4px rgba(52, 211, 153, 0.4);
            transition: width 1.2s cubic-bezier(0.22, 1, 0.36, 1);
        }
        /* Living shimmer sweeping across the fill. */
        .vcp-fill::after {
            content: ''; position: absolute; inset: 0; border-radius: 9999px;
            background: linear-gradient(
                90deg,
                transparent 0%,
                rgba(255,255,255,0.0) 35%,
                rgba(255,255,255,0.35) 50%,
                rgba(255,255,255,0.0) 65%,
                transparent 100%
            );
            background-size: 200% 100%;
            animation: vcp-shimmer 1.8s linear infinite;
        }
        @keyframes vcp-shimmer {
            0%   { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }
        /* Label cross-fade between stage transitions. */
        .vcp-label { transition: opacity 0.2s ease; }
        .vcp-label.is-fading { opacity: 0; }
    </style>

    <div class="flex items-center justify-between mb-2">
        <span class="vcp-label text-sm font-semibold text-white/90" x-ref="label" x-text="label"></span>
        <span class="text-sm font-bold text-emerald-300"><span x-text="percent"></span>%</span>
    </div>

    <div class="vcp-track">
        <div class="vcp-fill" x-ref="fill"></div>
    </div>

    <p class="mt-2 text-xs uppercase tracking-[0.18em] font-semibold" style="color: var(--vcp-text-muted);" x-text="etaLabel"></p>

    @script
    <script>
        Alpine.data('voiceCloneProgress', (config) => ({
            endpoint: config.endpoint,
            redirectUrl: config.redirectUrl,
            percent: config.percent || 0,
            label: config.label || 'Preparing…',
            eta: config.eta,
            etaLabel: '',
            timer: null,
            done: false,

            start() {
                this.applyWidth();
                this.computeEta();
                // Smooth client-side polling — NOT wire:poll — every 1500ms.
                this.timer = setInterval(() => this.tick(), 1500);
                // Kick once immediately so the bar reacts without waiting a full interval.
                this.tick();
            },

            applyWidth() {
                this.$root.style.setProperty('--progress-width', Math.max(0, Math.min(100, this.percent)) + '%');
            },

            computeEta() {
                if (this.percent >= 100) {
                    this.etaLabel = 'Memorial is ready ✓';
                } else if (this.eta === null || this.eta === undefined) {
                    this.etaLabel = 'Estimating…';
                } else if (this.eta < 5) {
                    this.etaLabel = 'Almost done…';
                } else {
                    this.etaLabel = 'About ' + this.eta + ' seconds remaining';
                }
            },

            setLabel(next) {
                if (next === this.label) return;
                const el = this.$refs.label;
                el.classList.add('is-fading');
                setTimeout(() => {
                    this.label = next;
                    el.classList.remove('is-fading');
                }, 200);
            },

            async tick() {
                if (this.done) return;
                try {
                    const res = await fetch(this.endpoint, {
                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                        credentials: 'same-origin',
                    });
                    if (!res.ok) return;
                    const data = await res.json();

                    if (typeof data.percent === 'number') {
                        this.percent = data.percent;
                        this.applyWidth();
                    }
                    if (typeof data.label === 'string') {
                        this.setLabel(data.label);
                    }
                    this.eta = (data.eta_seconds === null || data.eta_seconds === undefined)
                        ? null : data.eta_seconds;
                    this.computeEta();

                    const usable = ['ready_basic', 'enhancing', 'ready'].includes(data.voice_status);
                    if (this.percent >= 100 || usable) {
                        this.finish();
                    }
                } catch (e) {
                    // Network blip — keep polling; the next tick may succeed.
                }
            },

            finish() {
                if (this.done) return;
                this.done = true;
                this.percent = 100;
                this.applyWidth();
                this.computeEta();
                if (this.timer) clearInterval(this.timer);
                // Let the completed state breathe before redirecting.
                setTimeout(() => { window.location.href = this.redirectUrl; }, 1200);
            },
        }));
    </script>
    @endscript
</div>
