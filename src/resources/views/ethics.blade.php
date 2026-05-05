<x-site-shell :title="__('pages.ethics_h1') . ' — Voicra'">
    <x-slot:extraStyles>
        .page-hero { padding: 90px 0 40px; position: relative; overflow: hidden; text-align: center; }
        .page-hero::before { content: ""; position: absolute; inset: 0;
            background: radial-gradient(ellipse 70% 60% at 50% 0%, rgba(214, 164, 114, 0.18), transparent 60%); }
        .page-hero .eyebrow { display: inline-block; padding: 6px 14px; border-radius: 999px;
            font-size: 0.74rem; letter-spacing: 0.12em; text-transform: uppercase;
            color: var(--amber-bright); border: 1px solid rgba(214, 164, 114, 0.3);
            background: rgba(214, 164, 114, 0.06); position: relative; }
        .page-hero h1 { font-family: 'Fraunces', serif; font-weight: 400;
            font-size: clamp(2.2rem, 4.5vw, 3.6rem); line-height: 1.05;
            letter-spacing: -0.02em; margin: 22px auto 18px; max-width: 720px;
            position: relative; }
        .page-hero .lead { color: var(--text-muted); font-size: 1.1rem;
            max-width: 640px; margin: 0 auto; position: relative; }
        .principles { display: grid; gap: 22px; padding: 60px 0;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
        .principle { padding: 32px 28px; border-radius: 20px;
            background: linear-gradient(180deg, rgba(28, 28, 58, 0.6), rgba(20, 20, 43, 0.4));
            border: 1px solid var(--line); position: relative; overflow: hidden;
            transition: all .35s cubic-bezier(.4,0,.2,1); }
        .principle:hover { transform: translateY(-4px); border-color: rgba(214, 164, 114, 0.35); }
        .principle .ico { width: 44px; height: 44px; border-radius: 12px;
            background: linear-gradient(135deg, rgba(214,164,114,0.2), rgba(214,164,114,0.05));
            border: 1px solid rgba(214, 164, 114, 0.3); display: flex; align-items: center;
            justify-content: center; color: var(--amber-bright); margin-bottom: 18px; }
        .principle h3 { font-family: 'Fraunces', serif; font-weight: 500;
            font-size: 1.25rem; margin: 0 0 10px; }
        .principle p { color: var(--text-muted); font-size: 0.95rem; margin: 0; line-height: 1.65; }

        .ethics-cta { padding: 60px 0 80px; }
        .ethics-cta-card { padding: 48px; border-radius: 24px; text-align: center;
            background: linear-gradient(135deg, rgba(214, 164, 114, 0.08), rgba(75, 79, 140, 0.10));
            border: 1px solid rgba(214, 164, 114, 0.2); }
        .ethics-cta-card h2 { font-family: 'Fraunces', serif; font-weight: 500;
            font-size: 1.8rem; margin: 0 0 12px; }
        .ethics-cta-card p { color: var(--text-muted); margin: 0 auto 24px; max-width: 560px; }
    </x-slot:extraStyles>

    <section class="page-hero">
        <div class="lp-wrap">
            <span class="eyebrow">{{ __('pages.ethics_eyebrow') }}</span>
            <h1 class="serif">{{ __('pages.ethics_h1') }}</h1>
            <p class="lead">{{ __('pages.ethics_lead') }}</p>
        </div>
    </section>

    <section class="lp-wrap">
        <div class="principles">
            <article class="principle">
                <div class="ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg></div>
                <h3>{{ __('pages.ethics_principle_consent_title') }}</h3>
                <p>{{ __('pages.ethics_principle_consent_body') }}</p>
            </article>

            <article class="principle">
                <div class="ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg></div>
                <h3>{{ __('pages.ethics_principle_clarity_title') }}</h3>
                <p>{{ __('pages.ethics_principle_clarity_body') }}</p>
            </article>

            <article class="principle">
                <div class="ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg></div>
                <h3>{{ __('pages.ethics_principle_privacy_title') }}</h3>
                <p>{{ __('pages.ethics_principle_privacy_body') }}</p>
            </article>

            <article class="principle">
                <div class="ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg></div>
                <h3>{{ __('pages.ethics_principle_safety_title') }}</h3>
                <p>{{ __('pages.ethics_principle_safety_body') }}</p>
            </article>

            <article class="principle">
                <div class="ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg></div>
                <h3>{{ __('pages.ethics_principle_grief_title') }}</h3>
                <p>{{ __('pages.ethics_principle_grief_body') }}</p>
            </article>

            <article class="principle">
                <div class="ico"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg></div>
                <h3>{{ __('pages.ethics_principle_transparency_title') }}</h3>
                <p>{{ __('pages.ethics_principle_transparency_body') }}</p>
            </article>
        </div>
    </section>

    <section class="ethics-cta">
        <div class="lp-wrap">
            <div class="ethics-cta-card">
                <h2 class="serif">{{ __('pages.ethics_cta_title') }}</h2>
                <p>{{ __('pages.ethics_cta_body') }}</p>
                <a href="{{ route('home') }}" class="btn btn-primary">{{ __('pages.ethics_cta_button') }}</a>
            </div>
        </div>
    </section>
</x-site-shell>
