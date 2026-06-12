<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="{{ __('landing.meta_description') }}">
    <meta name="theme-color" content="#0b0b1a">
    <title>{{ __('landing.meta_title') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300;9..144,400;9..144,500;9..144,600&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <style>
        :root {
            --pad: clamp(20px, 5vw, 96px);
            --bg: #0b0b1a;
            --bg-2: #12122a;
            --glass: rgba(255, 255, 255, 0.04);
            --glass-strong: rgba(255, 255, 255, 0.07);
            --line: rgba(245, 240, 232, 0.09);
            --line-strong: rgba(245, 240, 232, 0.2);
            --text: #f5f0e8;
            --muted: #a4abc0;
            --dim: #6b7186;
            --amber: #e0a96f;
            --amber-soft: #f0c896;
            --rose: #e9aab1;
            --teal: #7fc7c0;
            --indigo: #6366f1;
            --ease: cubic-bezier(.16, 1, .3, 1);
            --radius: 22px;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        *:focus { outline: none; }
        *:focus-visible { outline: 2px solid var(--amber-soft); outline-offset: 3px; border-radius: 8px; }

        html { scroll-behavior: smooth; }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', system-ui, sans-serif;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        .serif { font-family: 'Fraunces', Georgia, serif; font-weight: 400; letter-spacing: -0.02em; }
        a { color: inherit; text-decoration: none; }
        button { font: inherit; color: inherit; background: none; border: none; cursor: pointer; }
        ul { list-style: none; }
        img, svg { display: block; }

        .skip-link {
            position: absolute; left: -9999px; top: 12px; z-index: 200;
            background: var(--amber); color: #1a1206; padding: 10px 18px; border-radius: 10px; font-weight: 600;
        }
        .skip-link:focus { left: 12px; }

        /* ---------- Ambient background ---------- */
        .ambient {
            position: fixed; inset: 0; z-index: 0; pointer-events: none; overflow: hidden;
        }
        .ambient::before {
            content: ''; position: absolute; inset: -20%;
            background:
                radial-gradient(38% 45% at 18% 12%, rgba(99, 102, 241, 0.16), transparent 70%),
                radial-gradient(42% 50% at 85% 20%, rgba(224, 169, 111, 0.10), transparent 70%),
                radial-gradient(50% 55% at 50% 105%, rgba(127, 199, 192, 0.08), transparent 70%);
            animation: drift 26s ease-in-out infinite alternate;
        }
        @keyframes drift {
            from { transform: translate3d(-2%, -1%, 0) scale(1); }
            to   { transform: translate3d(2%, 2%, 0) scale(1.06); }
        }
        .stars { position: absolute; inset: 0; }
        .stars span {
            position: absolute; width: 2px; height: 2px; border-radius: 50%;
            background: rgba(245, 240, 232, 0.55);
            animation: twinkle 5s ease-in-out infinite;
        }
        @keyframes twinkle { 0%, 100% { opacity: .12; } 50% { opacity: .8; } }

        main, header.nav, footer { position: relative; z-index: 1; }

        /* ---------- Nav ---------- */
        .nav {
            position: fixed; top: 0; left: 0; right: 0; z-index: 100;
            display: flex; align-items: center; justify-content: space-between; gap: 16px;
            padding: 14px var(--pad);
            background: rgba(11, 11, 26, 0.55);
            backdrop-filter: blur(18px); -webkit-backdrop-filter: blur(18px);
            border-bottom: 1px solid transparent;
            transition: border-color .4s var(--ease), background .4s var(--ease);
        }
        .nav.scrolled { border-bottom-color: var(--line); background: rgba(11, 11, 26, 0.82); }

        .brand { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 1.12rem; letter-spacing: -.01em; }
        .brand-mark {
            display: flex; align-items: flex-end; gap: 2.5px; height: 22px;
        }
        .brand-mark i {
            width: 3.5px; border-radius: 3px; background: linear-gradient(180deg, var(--amber-soft), var(--amber));
            animation: eq 1.4s ease-in-out infinite;
        }
        .brand-mark i:nth-child(1) { height: 40%; animation-delay: 0s; }
        .brand-mark i:nth-child(2) { height: 90%; animation-delay: .18s; }
        .brand-mark i:nth-child(3) { height: 60%; animation-delay: .36s; }
        .brand-mark i:nth-child(4) { height: 100%; animation-delay: .1s; }
        .brand-mark i:nth-child(5) { height: 50%; animation-delay: .28s; }
        @keyframes eq { 0%, 100% { transform: scaleY(.6); } 50% { transform: scaleY(1); } }

        .nav-links { display: flex; align-items: center; gap: 28px; font-size: .92rem; color: var(--muted); }
        .nav-links a { transition: color .25s; }
        .nav-links a:hover { color: var(--text); }

        .nav-actions { display: flex; align-items: center; gap: 14px; font-size: .92rem; }
        .lang-switch { display: flex; gap: 2px; border: 1px solid var(--line); border-radius: 99px; padding: 3px; }
        .lang-switch a { padding: 3px 10px; border-radius: 99px; color: var(--dim); font-size: .8rem; font-weight: 600; }
        .lang-switch a.active { background: var(--glass-strong); color: var(--text); }

        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 12px 26px; border-radius: 99px; font-weight: 600; font-size: .95rem;
            transition: transform .3s var(--ease), box-shadow .3s var(--ease), background .3s;
            will-change: transform;
        }
        .btn-primary {
            background: linear-gradient(135deg, var(--amber-soft), var(--amber) 60%, #c98e54);
            color: #221306;
            box-shadow: 0 6px 28px rgba(224, 169, 111, 0.28);
        }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 12px 38px rgba(224, 169, 111, 0.42); }
        .btn-ghost { border: 1px solid var(--line-strong); color: var(--text); background: var(--glass); }
        .btn-ghost:hover { background: var(--glass-strong); transform: translateY(-2px); }
        .btn-sm { padding: 9px 20px; font-size: .88rem; }

        .menu-toggle { display: none; width: 42px; height: 42px; align-items: center; justify-content: center; border: 1px solid var(--line); border-radius: 12px; }

        /* ---------- Hero ---------- */
        .hero {
            min-height: 100svh;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            text-align: center; padding: 130px var(--pad) 60px; gap: 30px;
        }
        .eyebrow {
            display: inline-flex; align-items: center; gap: 8px;
            font-size: .78rem; font-weight: 600; letter-spacing: .14em; text-transform: uppercase;
            color: var(--amber-soft);
            border: 1px solid rgba(224, 169, 111, 0.3); border-radius: 99px; padding: 7px 16px;
            background: rgba(224, 169, 111, 0.06);
        }
        .eyebrow::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: var(--amber); animation: twinkle 2.4s infinite; }

        .hero h1 {
            font-size: clamp(2.5rem, 6.4vw, 4.8rem);
            line-height: 1.08; max-width: 16ch; font-weight: 400;
        }
        .hero h1 em {
            font-style: italic;
            background: linear-gradient(95deg, var(--amber-soft), var(--rose));
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .hero-lead { color: var(--muted); font-size: clamp(1rem, 1.6vw, 1.2rem); max-width: 44ch; font-weight: 300; }

        .hero-cta { display: flex; flex-wrap: wrap; gap: 14px; justify-content: center; align-items: center; }
        .btn-hero { padding: 17px 38px; font-size: 1.05rem; }
        .cta-hint { width: 100%; font-size: .8rem; color: var(--dim); }

        /* Voice orb */
        .orb-wrap { position: relative; margin-top: 14px; width: min(330px, 72vw); aspect-ratio: 1; display: grid; place-items: center; }
        .orb-ring {
            position: absolute; inset: 0; border-radius: 50%;
            border: 1px solid rgba(224, 169, 111, 0.22);
            animation: ripple 4.5s var(--ease) infinite;
        }
        .orb-ring:nth-child(2) { animation-delay: 1.5s; }
        .orb-ring:nth-child(3) { animation-delay: 3s; }
        @keyframes ripple {
            0% { transform: scale(.55); opacity: 0; }
            35% { opacity: .9; }
            100% { transform: scale(1.12); opacity: 0; }
        }
        .orb {
            position: relative; width: 58%; aspect-ratio: 1; border-radius: 50%;
            display: grid; place-items: center;
            background:
                radial-gradient(circle at 32% 28%, rgba(240, 200, 150, 0.32), transparent 55%),
                radial-gradient(circle at 70% 75%, rgba(99, 102, 241, 0.28), transparent 60%),
                linear-gradient(160deg, #1d1d3e, #14142b);
            border: 1px solid var(--line-strong);
            box-shadow:
                0 0 70px rgba(224, 169, 111, 0.18),
                inset 0 0 50px rgba(99, 102, 241, 0.12);
            animation: breathe 5.5s ease-in-out infinite;
        }
        @keyframes breathe { 0%, 100% { transform: scale(1); } 50% { transform: scale(1.045); } }
        .orb-bars { display: flex; align-items: center; gap: 5px; height: 46px; }
        .orb-bars i {
            width: 5px; border-radius: 4px;
            background: linear-gradient(180deg, var(--amber-soft), var(--amber));
            animation: eq 1.1s ease-in-out infinite;
        }
        .orb-bars i:nth-child(1) { height: 35%; animation-delay: .05s; }
        .orb-bars i:nth-child(2) { height: 70%; animation-delay: .22s; }
        .orb-bars i:nth-child(3) { height: 100%; animation-delay: .4s; }
        .orb-bars i:nth-child(4) { height: 60%; animation-delay: .12s; }
        .orb-bars i:nth-child(5) { height: 85%; animation-delay: .3s; }
        .orb-bars i:nth-child(6) { height: 45%; animation-delay: .48s; }
        .orb-bars i:nth-child(7) { height: 75%; animation-delay: .18s; }
        .orb-label {
            position: absolute; bottom: 6%; left: 50%; transform: translateX(-50%);
            display: flex; align-items: center; gap: 8px; white-space: nowrap;
            font-size: .82rem; color: var(--muted);
            background: rgba(11, 11, 26, 0.7); border: 1px solid var(--line);
            padding: 7px 16px; border-radius: 99px; backdrop-filter: blur(8px);
        }
        .orb-label b { color: var(--text); font-weight: 600; }
        .live-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--teal); animation: twinkle 1.6s infinite; }

        .hero-meta { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
        .meta-chip {
            display: flex; align-items: baseline; gap: 7px;
            border: 1px solid var(--line); background: var(--glass);
            border-radius: 99px; padding: 9px 18px; font-size: .84rem; color: var(--muted);
            backdrop-filter: blur(8px);
        }
        .meta-chip strong { color: var(--amber-soft); font-size: .95rem; }

        /* ---------- Sections ---------- */
        section { padding: clamp(70px, 10vw, 130px) var(--pad); max-width: 1200px; margin: 0 auto; }
        .sec-head { text-align: center; margin-bottom: clamp(40px, 6vw, 70px); display: grid; gap: 16px; justify-items: center; }
        .sec-head h2 { font-size: clamp(1.9rem, 4vw, 3rem); font-weight: 400; line-height: 1.15; max-width: 22ch; }
        .sec-head p { color: var(--muted); font-weight: 300; max-width: 48ch; }

        /* Reveal animation */
        .reveal { opacity: 0; transform: translateY(28px); transition: opacity .9s var(--ease), transform .9s var(--ease); }
        .reveal.in { opacity: 1; transform: none; }

        /* Trust strip */
        .trust { padding-top: 0; padding-bottom: 0; }
        .trust-inner {
            display: flex; flex-wrap: wrap; justify-content: center; gap: clamp(18px, 4vw, 56px);
            border-top: 1px solid var(--line); border-bottom: 1px solid var(--line);
            padding: 26px 10px; font-size: .9rem; color: var(--muted);
        }
        .trust-inner span { display: flex; align-items: center; gap: 9px; }
        .trust-inner svg { color: var(--amber); flex: none; }

        /* How it works — timeline */
        .steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; position: relative; }
        .steps::before {
            content: ''; position: absolute; top: 33px; left: 6%; right: 6%; height: 1px;
            background: linear-gradient(90deg, transparent, var(--line-strong) 18%, var(--line-strong) 82%, transparent);
        }
        .step {
            display: grid; gap: 14px; justify-items: center; text-align: center; padding: 0 8px;
            position: relative;
        }
        .step-num {
            width: 66px; height: 66px; border-radius: 50%; display: grid; place-items: center;
            font-family: 'Fraunces', serif; font-size: 1.35rem; color: var(--amber-soft);
            background: var(--bg-2); border: 1px solid var(--line-strong);
            box-shadow: 0 0 0 10px var(--bg), 0 0 32px rgba(224, 169, 111, 0.12);
            transition: transform .4s var(--ease), border-color .4s, box-shadow .4s;
        }
        .step:hover .step-num { transform: scale(1.1); border-color: rgba(224, 169, 111, 0.55); box-shadow: 0 0 0 10px var(--bg), 0 0 44px rgba(224, 169, 111, 0.3); }
        .step h3 { font-size: 1.05rem; font-weight: 600; }
        .step p { font-size: .88rem; color: var(--muted); font-weight: 300; max-width: 26ch; }
        .step-meta { font-size: .74rem; font-weight: 600; letter-spacing: .06em; text-transform: uppercase; color: var(--teal); }

        /* Features — bento */
        .bento { display: grid; grid-template-columns: repeat(6, 1fr); gap: 16px; }
        .card {
            grid-column: span 2;
            background: var(--glass); border: 1px solid var(--line); border-radius: var(--radius);
            padding: 30px 28px; display: grid; gap: 12px; align-content: start;
            backdrop-filter: blur(10px);
            transition: transform .45s var(--ease), border-color .45s, background .45s;
            position: relative; overflow: hidden;
        }
        .card::after {
            content: ''; position: absolute; inset: 0; pointer-events: none; opacity: 0;
            background: radial-gradient(420px circle at var(--mx, 50%) var(--my, 0%), rgba(224, 169, 111, 0.09), transparent 65%);
            transition: opacity .45s;
        }
        .card:hover { transform: translateY(-5px); border-color: rgba(224, 169, 111, 0.35); }
        .card:hover::after { opacity: 1; }
        .card.wide { grid-column: span 3; }
        .card-icon {
            width: 46px; height: 46px; border-radius: 14px; display: grid; place-items: center;
            background: rgba(224, 169, 111, 0.1); border: 1px solid rgba(224, 169, 111, 0.25); color: var(--amber-soft);
        }
        .card h3 { font-size: 1.05rem; font-weight: 600; line-height: 1.35; }
        .card p { font-size: .9rem; color: var(--muted); font-weight: 300; }
        .card-tag { font-size: .72rem; font-weight: 600; letter-spacing: .08em; text-transform: uppercase; color: var(--dim); }

        /* Ethics band */
        .ethics-band {
            border-radius: calc(var(--radius) + 8px);
            border: 1px solid var(--line);
            background:
                radial-gradient(60% 120% at 50% 0%, rgba(99, 102, 241, 0.14), transparent 70%),
                linear-gradient(180deg, var(--bg-2), #101024);
            padding: clamp(40px, 6vw, 70px);
            text-align: center; display: grid; gap: 24px; justify-items: center;
        }
        .ethics-band h2 { font-size: clamp(1.7rem, 3.4vw, 2.5rem); font-weight: 400; }
        .ethics-band > p { color: var(--muted); max-width: 52ch; font-weight: 300; }
        .pill-row { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
        .pill {
            display: flex; align-items: center; gap: 8px;
            font-size: .82rem; color: var(--muted);
            border: 1px solid var(--line); border-radius: 99px; padding: 8px 16px; background: var(--glass);
        }
        .pill svg { color: var(--teal); flex: none; }

        /* Pricing teaser */
        .plans { display: grid; grid-template-columns: repeat(3, 1fr); gap: 18px; align-items: stretch; }
        .plan {
            border: 1px solid var(--line); border-radius: var(--radius); background: var(--glass);
            padding: 34px 30px; display: grid; gap: 14px; align-content: start; text-align: left;
            transition: transform .45s var(--ease), border-color .45s;
            position: relative;
        }
        .plan:hover { transform: translateY(-5px); }
        .plan.hot {
            border-color: rgba(224, 169, 111, 0.5);
            background: linear-gradient(180deg, rgba(224, 169, 111, 0.07), var(--glass));
            box-shadow: 0 18px 60px rgba(224, 169, 111, 0.1);
        }
        .plan-tag {
            position: absolute; top: -13px; left: 50%; transform: translateX(-50%);
            background: linear-gradient(135deg, var(--amber-soft), var(--amber)); color: #221306;
            font-size: .68rem; font-weight: 700; letter-spacing: .1em; padding: 5px 14px; border-radius: 99px;
        }
        .plan h3 { font-size: 1.1rem; font-weight: 600; }
        .plan-price { font-family: 'Fraunces', serif; font-size: 2.6rem; line-height: 1; }
        .plan-price small { font-family: 'Inter', sans-serif; font-size: .82rem; color: var(--dim); }
        .plan p { font-size: .9rem; color: var(--muted); font-weight: 300; }

        /* Final CTA */
        .final { text-align: center; display: grid; gap: 26px; justify-items: center; }
        .final h2 { font-size: clamp(2.1rem, 5vw, 3.6rem); font-weight: 400; line-height: 1.12; max-width: 18ch; }
        .final h2 em {
            font-style: italic;
            background: linear-gradient(95deg, var(--amber-soft), var(--rose));
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .final p { color: var(--muted); font-weight: 300; }

        /* Footer */
        footer {
            border-top: 1px solid var(--line);
            padding: 40px var(--pad);
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 18px;
            font-size: .85rem; color: var(--dim);
        }
        .foot-links { display: flex; flex-wrap: wrap; gap: 22px; }
        .foot-links a:hover { color: var(--text); }

        /* ---------- Responsive ---------- */
        @media (max-width: 960px) {
            .nav-links { display: none; }
            .steps { grid-template-columns: repeat(2, 1fr); gap: 36px 14px; }
            .steps::before { display: none; }
            .step-num { box-shadow: none; }
            .bento { grid-template-columns: repeat(2, 1fr); }
            .card, .card.wide { grid-column: span 1; }
            .plans { grid-template-columns: 1fr; max-width: 440px; margin: 0 auto; }
        }
        @media (max-width: 620px) {
            .steps { grid-template-columns: 1fr; }
            .bento { grid-template-columns: 1fr; }
            .nav-actions .btn { display: none; }
            footer { justify-content: center; text-align: center; }
        }

        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            *, *::before, *::after {
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
            }
            .reveal { opacity: 1; transform: none; }
        }
    </style>
</head>
<body>
    <a href="#main" class="skip-link">{{ __('landing.nav_skip') }}</a>

    <div class="ambient" aria-hidden="true">
        <div class="stars" id="stars"></div>
    </div>

    <header class="nav" id="nav">
        <a href="{{ route('home') }}" class="brand" aria-label="Voicra">
            <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
            Voicra
        </a>

        <nav class="nav-links" aria-label="Primary">
            <a href="#features">{{ __('landing.nav_features') }}</a>
            <a href="#how">{{ __('landing.nav_how') }}</a>
            <a href="{{ route('pricing') }}">{{ __('landing.nav_pricing') }}</a>
            <a href="{{ route('ethics') }}">{{ __('landing.nav_ethics') }}</a>
        </nav>

        <div class="nav-actions">
            <div class="lang-switch" aria-label="{{ __('landing.lang_label') }}">
                <a href="{{ route('locale.switch', 'en') }}" class="{{ app()->getLocale() === 'en' ? 'active' : '' }}">EN</a>
                <a href="{{ route('locale.switch', 'uz') }}" class="{{ app()->getLocale() === 'uz' ? 'active' : '' }}">UZ</a>
            </div>
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">{{ __('landing.nav_dashboard') }}</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">{{ __('landing.nav_login') }}</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm">{{ __('landing.nav_get_started') }}</a>
            @endauth
        </div>
    </header>

    <main id="main">
        {{-- HERO --}}
        <section class="hero" style="max-width:none;">
            <span class="eyebrow">{{ __('landing.hero_eyebrow') }}</span>

            <h1 class="serif">
                {{ __('landing.hero_title_1') }}
                <em>{{ __('landing.hero_title_em') }}</em>
                {{ __('landing.hero_title_2') }}
            </h1>

            <p class="hero-lead">{{ __('landing.hero_lead') }}</p>

            <div class="hero-cta">
                <a href="{{ route('register') }}" class="btn btn-primary btn-hero">{{ __('landing.hero_cta_primary') }}</a>
                <span class="cta-hint">{{ __('landing.hero_cta_hint') }}</span>
            </div>

            <div class="orb-wrap" id="orb" aria-hidden="true">
                <span class="orb-ring"></span>
                <span class="orb-ring"></span>
                <span class="orb-ring"></span>
                <div class="orb">
                    <div class="orb-bars"><i></i><i></i><i></i><i></i><i></i><i></i><i></i></div>
                </div>
                <span class="orb-label">
                    <span class="live-dot"></span>
                    <b>{{ __('landing.hero_chat_name') }}</b> · {{ __('landing.hero_chat_listening') }}
                </span>
            </div>

            <div class="hero-meta">
                <span class="meta-chip"><strong>{{ __('landing.hero_meta_1_strong') }}</strong> {{ __('landing.hero_meta_1') }}</span>
                <span class="meta-chip"><strong>{{ __('landing.hero_meta_2_strong') }}</strong> {{ __('landing.hero_meta_2') }}</span>
                <span class="meta-chip"><strong>{{ __('landing.hero_meta_3_strong') }}</strong> {{ __('landing.hero_meta_3') }}</span>
            </div>
        </section>

        {{-- TRUST --}}
        <section class="trust reveal">
            <div class="trust-inner">
                <span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    {{ __('landing.trust_item_1') }}
                </span>
                <span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    {{ __('landing.trust_item_2') }}
                </span>
                <span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    {{ __('landing.trust_item_3') }}
                </span>
            </div>
        </section>

        {{-- HOW IT WORKS --}}
        <section id="how">
            <div class="sec-head reveal">
                <span class="eyebrow">{{ __('landing.how_eyebrow') }}</span>
                <h2 class="serif">{{ __('landing.how_title') }}</h2>
                <p>{{ __('landing.how_sub') }}</p>
            </div>

            <div class="steps">
                <div class="step reveal">
                    <span class="step-num">1</span>
                    <h3>{{ __('landing.step_1_title') }}</h3>
                    <p>{{ __('landing.step_1_desc') }}</p>
                    <span class="step-meta">{{ __('landing.step_1_meta') }}</span>
                </div>
                <div class="step reveal" style="transition-delay:.1s">
                    <span class="step-num">2</span>
                    <h3>{{ __('landing.step_2_title') }}</h3>
                    <p>{{ __('landing.step_2_desc') }}</p>
                    <span class="step-meta">{{ __('landing.step_2_meta') }}</span>
                </div>
                <div class="step reveal" style="transition-delay:.2s">
                    <span class="step-num">3</span>
                    <h3>{{ __('landing.step_3_title') }}</h3>
                    <p>{{ __('landing.step_3_desc') }}</p>
                    <span class="step-meta">{{ __('landing.step_3_meta') }}</span>
                </div>
                <div class="step reveal" style="transition-delay:.3s">
                    <span class="step-num">4</span>
                    <h3>{{ __('landing.step_4_title') }}</h3>
                    <p>{{ __('landing.step_4_desc') }}</p>
                    <span class="step-meta">{{ __('landing.step_4_meta') }}</span>
                </div>
            </div>
        </section>

        {{-- FEATURES --}}
        <section id="features">
            <div class="sec-head reveal">
                <span class="eyebrow">{{ __('landing.features_eyebrow') }}</span>
                <h2 class="serif">{{ __('landing.features_title') }}</h2>
                <p>{{ __('landing.features_sub') }}</p>
            </div>

            <div class="bento">
                <div class="card wide reveal">
                    <span class="card-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/></svg>
                    </span>
                    <h3>{{ __('landing.feature_2_title') }}</h3>
                    <p>{{ __('landing.feature_2_desc') }}</p>
                    <span class="card-tag">{{ __('landing.feature_2_tag') }}</span>
                </div>
                <div class="card wide reveal" style="transition-delay:.08s">
                    <span class="card-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    </span>
                    <h3>{{ __('landing.feature_1_title') }}</h3>
                    <p>{{ __('landing.feature_1_desc') }}</p>
                    <span class="card-tag">{{ __('landing.feature_1_tag') }}</span>
                </div>
                <div class="card reveal">
                    <span class="card-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                    </span>
                    <h3>{{ __('landing.feature_3_title') }}</h3>
                    <p>{{ __('landing.feature_3_desc') }}</p>
                    <span class="card-tag">{{ __('landing.feature_3_tag') }}</span>
                </div>
                <div class="card reveal" style="transition-delay:.08s">
                    <span class="card-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    </span>
                    <h3>{{ __('landing.feature_4_title') }}</h3>
                    <p>{{ __('landing.feature_4_desc') }}</p>
                    <span class="card-tag">{{ __('landing.feature_4_tag') }}</span>
                </div>
                <div class="card reveal" style="transition-delay:.16s">
                    <span class="card-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
                    </span>
                    <h3>{{ __('landing.feature_6_title') }}</h3>
                    <p>{{ __('landing.feature_6_desc') }}</p>
                    <span class="card-tag">{{ __('landing.feature_6_tag') }}</span>
                </div>
            </div>
        </section>

        {{-- ETHICS --}}
        <section>
            <div class="ethics-band reveal">
                <h2 class="serif">{{ __('landing.ethics_title') }}</h2>
                <p>{{ __('landing.ethics_desc') }}</p>
                <div class="pill-row">
                    @foreach ([1, 2, 4, 5] as $i)
                        <span class="pill">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            {{ __('landing.ethics_p_' . $i) }}
                        </span>
                    @endforeach
                </div>
                <a href="{{ route('ethics') }}" class="btn btn-ghost">{{ __('landing.cta_secondary') }}</a>
            </div>
        </section>

        {{-- PRICING TEASER --}}
        <section id="pricing">
            <div class="sec-head reveal">
                <span class="eyebrow">{{ __('landing.pricing_eyebrow') }}</span>
                <h2 class="serif">{{ __('landing.pricing_title') }}</h2>
                <p>{{ __('landing.pricing_sub') }}</p>
            </div>

            <div class="plans">
                <div class="plan reveal">
                    <h3>{{ __('landing.plan_memory_name') }}</h3>
                    <span class="plan-price">{{ __('landing.plan_memory_price') }}</span>
                    <p>{{ __('landing.plan_memory_desc') }}</p>
                    <a href="{{ route('register') }}" class="btn btn-ghost">{{ __('landing.plan_memory_cta') }}</a>
                </div>
                <div class="plan hot reveal" style="transition-delay:.1s">
                    <span class="plan-tag">{{ __('landing.plan_voice_tag') }}</span>
                    <h3>{{ __('landing.plan_voice_name') }}</h3>
                    <span class="plan-price">{{ __('landing.plan_voice_price_annual') }}<small>{{ __('landing.per_month') }}</small></span>
                    <p>{{ __('landing.plan_voice_desc') }}</p>
                    <a href="{{ route('pricing') }}" class="btn btn-primary">{{ __('landing.plan_voice_cta') }}</a>
                </div>
                <div class="plan reveal" style="transition-delay:.2s">
                    <h3>{{ __('landing.plan_legacy_name') }}</h3>
                    <span class="plan-price">{{ __('landing.plan_legacy_price_annual') }}<small>{{ __('landing.per_month') }}</small></span>
                    <p>{{ __('landing.plan_legacy_desc') }}</p>
                    <a href="{{ route('pricing') }}" class="btn btn-ghost">{{ __('landing.plan_legacy_cta') }}</a>
                </div>
            </div>
        </section>

        {{-- FINAL CTA --}}
        <section class="final reveal">
            <h2 class="serif">
                {{ __('landing.cta_title_1') }} <em>{{ __('landing.cta_title_em') }}</em><br>
                {{ __('landing.cta_title_2') }}
            </h2>
            <p>{{ __('landing.cta_desc') }}</p>
            <a href="{{ route('register') }}" class="btn btn-primary btn-hero">{{ __('landing.cta_primary') }}</a>
        </section>
    </main>

    <footer>
        <a href="{{ route('home') }}" class="brand">
            <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
            Voicra
        </a>
        <nav class="foot-links" aria-label="Footer">
            <a href="#features">{{ __('landing.foot_features') }}</a>
            <a href="#how">{{ __('landing.foot_how') }}</a>
            <a href="{{ route('pricing') }}">{{ __('landing.foot_pricing') }}</a>
            <a href="{{ route('ethics') }}">{{ __('landing.foot_ethics') }}</a>
        </nav>
        <span>{{ __('landing.foot_copyright', ['year' => date('Y')]) }}</span>
    </footer>

    <script>
        (function () {
            var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // Starfield
            var stars = document.getElementById('stars');
            if (stars && !reduced) {
                for (var i = 0; i < 70; i++) {
                    var s = document.createElement('span');
                    s.style.left = Math.random() * 100 + '%';
                    s.style.top = Math.random() * 100 + '%';
                    s.style.animationDelay = (Math.random() * 5) + 's';
                    s.style.animationDuration = (3 + Math.random() * 5) + 's';
                    stars.appendChild(s);
                }
            }

            // Nav scroll state
            var nav = document.getElementById('nav');
            var onScroll = function () {
                nav.classList.toggle('scrolled', window.scrollY > 24);
            };
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();

            // Scroll reveals
            if ('IntersectionObserver' in window && !reduced) {
                var io = new IntersectionObserver(function (entries) {
                    entries.forEach(function (e) {
                        if (e.isIntersecting) {
                            e.target.classList.add('in');
                            io.unobserve(e.target);
                        }
                    });
                }, { threshold: 0.12 });
                document.querySelectorAll('.reveal').forEach(function (el) { io.observe(el); });
            } else {
                document.querySelectorAll('.reveal').forEach(function (el) { el.classList.add('in'); });
            }

            // Card glow follows cursor
            if (!reduced) {
                document.querySelectorAll('.card').forEach(function (card) {
                    card.addEventListener('pointermove', function (e) {
                        var r = card.getBoundingClientRect();
                        card.style.setProperty('--mx', (e.clientX - r.left) + 'px');
                        card.style.setProperty('--my', (e.clientY - r.top) + 'px');
                    });
                });

                // Gentle orb parallax
                var orb = document.getElementById('orb');
                if (orb && matchMedia('(pointer:fine)').matches) {
                    window.addEventListener('pointermove', function (e) {
                        var x = (e.clientX / window.innerWidth - 0.5) * 14;
                        var y = (e.clientY / window.innerHeight - 0.5) * 14;
                        orb.style.transform = 'translate(' + x + 'px,' + y + 'px)';
                    }, { passive: true });
                }
            }
        })();
    </script>
</body>
</html>
