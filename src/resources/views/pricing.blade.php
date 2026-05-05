<x-site-shell :title="__('landing.meta_title')">
    @php
        $plans = [
            'free' => [
                'name' => __('landing.plan_free_name'),
                'desc' => __('landing.plan_free_desc'),
                'price' => 0,
                'cta' => __('landing.plan_free_cta'),
                'featured' => false,
                'features' => [
                    __('landing.plan_free_li_1'),
                    __('landing.plan_free_li_2'),
                    __('landing.plan_free_li_3'),
                    __('landing.plan_free_li_4'),
                ],
            ],
            'premium' => [
                'name' => __('landing.plan_premium_name'),
                'desc' => __('landing.plan_premium_desc'),
                'price' => 19,
                'cta' => __('landing.plan_premium_cta'),
                'featured' => true,
                'tag' => __('landing.plan_premium_tag'),
                'features' => [
                    __('landing.plan_premium_li_1'),
                    __('landing.plan_premium_li_2'),
                    __('landing.plan_premium_li_3'),
                    __('landing.plan_premium_li_4'),
                    __('landing.plan_premium_li_5'),
                ],
            ],
            'legacy' => [
                'name' => __('landing.plan_legacy_name'),
                'desc' => __('landing.plan_legacy_desc'),
                'price' => 49,
                'cta' => __('landing.plan_legacy_cta'),
                'featured' => false,
                'features' => [
                    __('landing.plan_legacy_li_1'),
                    __('landing.plan_legacy_li_2'),
                    __('landing.plan_legacy_li_3'),
                    __('landing.plan_legacy_li_4'),
                    __('landing.plan_legacy_li_5'),
                    __('landing.plan_legacy_li_6'),
                ],
            ],
        ];
    @endphp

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
        .price-grid { display: grid; gap: 22px; padding: 60px 0;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }
        .price-card { position: relative; padding: 36px 28px; border-radius: 22px;
            background: linear-gradient(180deg, rgba(28, 28, 58, 0.7), rgba(20, 20, 43, 0.4));
            border: 1px solid var(--line); transition: all .3s; }
        .price-card.featured { border-color: rgba(214, 164, 114, 0.5);
            background: linear-gradient(180deg, rgba(214, 164, 114, 0.08), rgba(20, 20, 43, 0.6));
            box-shadow: 0 24px 60px rgba(0,0,0,0.4), 0 0 0 1px rgba(214, 164, 114, 0.15); }
        .price-card:hover { transform: translateY(-4px); border-color: var(--amber); }
        .price-tag { position: absolute; top: -12px; right: 24px; padding: 4px 12px;
            background: var(--amber); color: #1a1a2e; font-size: 0.74rem; font-weight: 700;
            letter-spacing: 0.08em; text-transform: uppercase; border-radius: 999px; }
        .price-card h3 { font-family: 'Fraunces', serif; font-weight: 500;
            font-size: 1.4rem; margin: 0 0 8px; }
        .price-card .desc { color: var(--text-dim); font-size: 0.9rem;
            min-height: 40px; margin-bottom: 18px; }
        .price-card .amt { font-family: 'Fraunces', serif; font-size: 2.6rem; font-weight: 500;
            color: var(--text); line-height: 1; }
        .price-card .amt small { font-size: 0.9rem; color: var(--text-muted); font-weight: 400;
            font-family: 'Inter', sans-serif; margin-left: 4px; }
        .price-card ul { list-style: none; padding: 0; margin: 24px 0; }
        .price-card li { padding: 8px 0; font-size: 0.92rem; color: var(--text-muted);
            border-bottom: 1px dashed var(--line); display: flex; align-items: center; gap: 10px; }
        .price-card li:last-child { border-bottom: none; }
        .price-card li::before { content: "✓"; color: var(--amber-bright); font-weight: 700; }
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

    <section class="lp-wrap">
        <div class="price-grid">
            @foreach ($plans as $key => $plan)
                <article class="price-card {{ $plan['featured'] ? 'featured' : '' }}">
                    @if (!empty($plan['tag']))
                        <span class="price-tag">{{ $plan['tag'] }}</span>
                    @endif
                    <h3>{{ $plan['name'] }}</h3>
                    <p class="desc">{{ $plan['desc'] }}</p>
                    <div class="amt">${{ $plan['price'] }}<small>{{ __('landing.per_month') }}</small></div>
                    <ul>
                        @foreach ($plan['features'] as $f)
                            <li>{{ $f }}</li>
                        @endforeach
                    </ul>
                    <a href="{{ route('register') }}" class="btn {{ $plan['featured'] ? 'btn-primary' : 'btn-ghost' }}" style="width:100%;">{{ $plan['cta'] }}</a>
                </article>
            @endforeach
        </div>
        <p class="footnote">{{ __('pages.pricing_faq_link') }}</p>
    </section>
</x-site-shell>
