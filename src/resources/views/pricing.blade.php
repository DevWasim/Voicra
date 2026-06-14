<x-site-shell :title="__('landing.meta_title')">
    <x-slot:extraStyles>
        .page-hero { padding: 80px 0 40px; position: relative; overflow: hidden; text-align: center; }
        .page-hero::before { content: ""; position: absolute; inset: 0;
            background: radial-gradient(ellipse 70% 60% at 50% 0%, rgba(214, 164, 114, 0.18), transparent 60%); }
        .page-hero .eyebrow { display: inline-block; padding: 6px 14px; border-radius: 999px;
            font-size: 0.74rem; letter-spacing: 0.12em; text-transform: uppercase;
            color: var(--amber-bright); border: 1px solid rgba(214, 164, 114, 0.3);
            background: rgba(214, 164, 114, 0.06); position: relative; }
        .page-hero h1 { font-family: 'Fraunces', serif; font-weight: 400;
            font-size: clamp(2.2rem, 4.5vw, 3.6rem); line-height: 1.05;
            letter-spacing: -0.02em; margin: 22px 0 18px; position: relative; }
        .page-hero p { color: var(--text-muted); font-size: 1.1rem; max-width: 600px;
            margin: 0 auto; position: relative; }

        /* Billing toggle */
        .billing-toggle { display: flex; justify-content: center; margin: 36px 0 8px; }
        .billing-toggle-inner {
            display: inline-flex; align-items: center; gap: 0;
            background: rgba(255,255,255,0.04); border: 1px solid var(--line);
            border-radius: 999px; padding: 4px;
        }
        .billing-toggle-btn {
            padding: 10px 24px; border-radius: 999px; font-size: 0.88rem; font-weight: 600;
            cursor: pointer; transition: all 0.3s cubic-bezier(.16,1,.3,1);
            color: var(--text-muted); background: transparent; border: none; font-family: inherit;
            white-space: nowrap;
        }
        .billing-toggle-btn.active {
            background: linear-gradient(135deg, var(--amber), var(--amber-deep));
            color: #1a1a2e;
            box-shadow: 0 4px 16px rgba(214, 164, 114, 0.3);
        }
        .billing-toggle-btn:hover:not(.active) { color: var(--text); }
        .annual-savings {
            display: inline-block; padding: 3px 10px; border-radius: 999px;
            font-size: 0.72rem; font-weight: 700; letter-spacing: 0.06em;
            background: rgba(127, 199, 192, 0.15); color: var(--teal);
            border: 1px solid rgba(127, 199, 192, 0.25);
            margin-left: 8px; vertical-align: middle;
        }

        .price-grid { display: grid; gap: 22px; padding: 40px 0 60px;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }
        .price-card { position: relative; padding: 36px 28px; border-radius: 22px;
            background: linear-gradient(180deg, rgba(28, 28, 58, 0.7), rgba(20, 20, 43, 0.4));
            border: 1px solid var(--line); transition: all .3s;
            display: flex; flex-direction: column; }
        .price-card.featured { border-color: rgba(214, 164, 114, 0.5);
            background: linear-gradient(180deg, rgba(214, 164, 114, 0.08), rgba(20, 20, 43, 0.6));
            box-shadow: 0 24px 60px rgba(0,0,0,0.4), 0 0 0 1px rgba(214, 164, 114, 0.15); }
        .price-card:hover { transform: translateY(-4px); border-color: var(--amber); }
        .price-tag { position: absolute; top: -12px; left: 50%; transform: translateX(-50%); padding: 4px 14px;
            background: linear-gradient(135deg, var(--amber-bright), var(--amber)); color: #1a1a2e;
            font-size: 0.72rem; font-weight: 700;
            letter-spacing: 0.08em; text-transform: uppercase; border-radius: 999px;
            white-space: nowrap; }
        .price-card h3 { font-family: 'Fraunces', serif; font-weight: 500;
            font-size: 1.4rem; margin: 0 0 6px; }
        .price-card .tagline { color: var(--text-dim); font-size: 0.88rem;
            min-height: 24px; margin-bottom: 18px; }
        .price-card .amt { font-family: 'Fraunces', serif; font-size: 2.8rem; font-weight: 500;
            color: var(--text); line-height: 1; }
        .price-card .amt small { font-size: 0.9rem; color: var(--text-muted); font-weight: 400;
            font-family: 'Inter', sans-serif; margin-left: 4px; }
        .price-card .billed-note { font-size: 0.8rem; color: var(--text-dim); margin-top: 6px; min-height: 20px; }
        .price-card .desc { color: var(--text-muted); font-size: 0.9rem; margin: 16px 0; line-height: 1.5; }
        .price-card ul { list-style: none; padding: 0; margin: 12px 0 24px; flex-grow: 1; }
        .price-card li { padding: 8px 0; font-size: 0.92rem; color: var(--text-muted);
            border-bottom: 1px dashed var(--line); display: flex; align-items: center; gap: 10px; }
        .price-card li:last-child { border-bottom: none; }
        .price-card li::before { content: "✓"; color: var(--amber-bright); font-weight: 700; flex-shrink: 0; }
        .price-card li.highlighted { color: var(--text); font-weight: 600; }
        .price-card li.highlighted::before { color: var(--teal); }
        .price-card .cta-sublabel { text-align: center; font-size: 0.78rem; color: var(--text-dim); margin-top: 10px; }
        .footnote { text-align: center; padding: 0 0 60px; color: var(--text-dim); font-size: 0.9rem; }
        .footnote a { color: var(--amber-bright); border-bottom: 1px dashed var(--amber-bright); }
    </x-slot:extraStyles>

    <section class="page-hero">
        <div class="lp-wrap">
            <span class="eyebrow">{{ __('landing.pricing_eyebrow') }}</span>
            <h1 class="serif">{{ __('pages.pricing_title') }}</h1>
            <p>{{ __('pages.pricing_lead') }}</p>
        </div>
    </section>

    {{-- Billing toggle --}}
    <section class="lp-wrap" style="padding-top: 0; padding-bottom: 0;">
        <div class="billing-toggle" id="billing-toggle">
            <div class="billing-toggle-inner">
                <button class="billing-toggle-btn active" data-period="monthly" onclick="setBillingPeriod('monthly')">Monthly</button>
                <button class="billing-toggle-btn" data-period="annual" onclick="setBillingPeriod('annual')">
                    Yearly <span class="annual-savings">Save ~20%</span>
                </button>
            </div>
        </div>
    </section>

    <section class="lp-wrap" style="padding-top: 0;">
        <div class="price-grid">
            @foreach ($plans as $plan)
                <article class="price-card {{ $plan->is_featured ? 'featured' : '' }}">
                    @if ($plan->badge_text)
                        <span class="price-tag">{{ $plan->badge_text }}</span>
                    @endif
                    <h3>{{ $plan->name }}</h3>
                    <p class="tagline">{{ $plan->tagline }}</p>

                    {{-- Monthly price (visible by default) --}}
                    <div class="price-monthly" data-price-monthly>
                        <div class="amt">${{ number_format($plan->monthly_price, 0) }}<small>/month</small></div>
                        <div class="billed-note">&nbsp;</div>
                    </div>

                    {{-- Annual price (hidden by default) --}}
                    <div class="price-annual" data-price-annual style="display: none;">
                        <div class="amt">
                            ${{ $plan->annual_price ? number_format($plan->annual_price / 12, 0) : '0' }}<small>/month</small>
                        </div>
                        <div class="billed-note">
                            @if($plan->annual_price && $plan->annual_price > 0)
                                Billed ${{ number_format($plan->annual_price, 0) }} per year
                            @else
                                &nbsp;
                            @endif
                        </div>
                    </div>

                    @if($plan->description)
                        <p class="desc">{{ $plan->description }}</p>
                    @endif

                    <ul>
                        @foreach ($plan->activeFeatures as $feature)
                            <li class="{{ $feature->is_highlighted ? 'highlighted' : '' }}">
                                {{ $feature->label }}
                                @if($feature->highlight_note)
                                    <span style="font-size: 0.78rem; color: var(--text-dim); font-weight: 400;">({{ $feature->highlight_note }})</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>

                    @if($plan->paddle_price_id_monthly && !in_array($plan->slug, ['free', 'memory'], true))
                        <button type="button"
                                onclick="startCheckout('{{ $plan->slug }}', currentPeriod)"
                                class="btn {{ $plan->is_featured ? 'btn-primary' : 'btn-ghost' }}" style="width:100%;">
                            {{ $plan->cta_label ?? 'Get started' }}
                        </button>
                    @else
                        <a href="{{ auth()->check() ? route('dashboard') : route('register') }}"
                           class="btn {{ $plan->is_featured ? 'btn-primary' : 'btn-ghost' }}" style="width:100%;">
                            {{ $plan->cta_label ?? 'Get started' }}
                        </a>
                    @endif
                    @if($plan->cta_sublabel)
                        <p class="cta-sublabel">{{ $plan->cta_sublabel }}</p>
                    @endif
                </article>
            @endforeach
        </div>
        <p class="footnote">{{ __('pages.pricing_faq_link') }}</p>
    </section>

    <script>
        // Tracks the billing period selected via the toggle. Read by startCheckout().
        var currentPeriod = 'monthly';

        // Navigate to the checkout-intent route, which stores the plan choice in
        // the session and routes the visitor through register/login if needed.
        function startCheckout(slug, period) {
            window.location.href = '/checkout/intent/' + slug + '/' + period;
        }

        function setBillingPeriod(period) {
            currentPeriod = period;

            var btns = document.querySelectorAll('.billing-toggle-btn');
            btns.forEach(function(b) {
                b.classList.toggle('active', b.getAttribute('data-period') === period);
            });

            var monthlyEls = document.querySelectorAll('[data-price-monthly]');
            var annualEls = document.querySelectorAll('[data-price-annual]');

            if (period === 'annual') {
                monthlyEls.forEach(function(el) { el.style.display = 'none'; });
                annualEls.forEach(function(el) { el.style.display = 'block'; });
            } else {
                monthlyEls.forEach(function(el) { el.style.display = 'block'; });
                annualEls.forEach(function(el) { el.style.display = 'none'; });
            }
        }
    </script>
</x-site-shell>
