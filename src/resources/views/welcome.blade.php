<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="description" content="AI voice preservation. Upload 30 seconds of audio. Keep their voice alive across generations.">
    <meta name="theme-color" content="#0b0b1a">
    <title>Voicra — Their voice lives on. Forever.</title>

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
        svg { display: block; }

        .skip-link {
            position: absolute; left: -9999px; top: 12px; z-index: 200;
            background: var(--amber); color: #1a1206; padding: 10px 18px; border-radius: 10px; font-weight: 600;
        }
        .skip-link:focus { left: 12px; }

        /* ---------- Ambient background ---------- */
        .ambient { position: fixed; inset: 0; z-index: 0; pointer-events: none; overflow: hidden; }
        .ambient::before {
            content: ''; position: absolute; inset: -20%;
            background:
                radial-gradient(38% 45% at 18% 12%, rgba(99, 102, 241, 0.15), transparent 70%),
                radial-gradient(42% 50% at 85% 20%, rgba(224, 169, 111, 0.10), transparent 70%),
                radial-gradient(50% 55% at 50% 105%, rgba(127, 199, 192, 0.07), transparent 70%);
            animation: drift 26s ease-in-out infinite alternate;
        }
        @keyframes drift {
            from { transform: translate3d(-2%, -1%, 0) scale(1); }
            to   { transform: translate3d(2%, 2%, 0) scale(1.06); }
        }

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

        .brand { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 1.12rem; }
        .brand-mark { display: flex; align-items: flex-end; gap: 2.5px; height: 22px; }
        .brand-mark i {
            width: 3.5px; border-radius: 3px;
            background: linear-gradient(180deg, var(--amber-soft), var(--amber));
            animation: eq 1.4s ease-in-out infinite;
        }
        .brand-mark i:nth-child(1) { height: 40%; }
        .brand-mark i:nth-child(2) { height: 90%; animation-delay: .18s; }
        .brand-mark i:nth-child(3) { height: 60%; animation-delay: .36s; }
        .brand-mark i:nth-child(4) { height: 100%; animation-delay: .1s; }
        .brand-mark i:nth-child(5) { height: 50%; animation-delay: .28s; }
        @keyframes eq { 0%, 100% { transform: scaleY(.6); } 50% { transform: scaleY(1); } }

        .nav-links { display: flex; align-items: center; gap: 28px; font-size: .92rem; color: var(--muted); }
        .nav-links a { transition: color .25s; }
        .nav-links a:hover { color: var(--text); }
        .nav-actions { display: flex; align-items: center; gap: 12px; font-size: .92rem; }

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

        /* ---------- Hero ---------- */
        .hero {
            position: relative;
            min-height: 100svh;
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            text-align: center; padding: 140px var(--pad) 90px; gap: 28px;
            overflow: hidden;
        }
        #hero-canvas {
            position: absolute; inset: 0; z-index: 0; pointer-events: none;
            opacity: 0; transition: opacity 1.6s ease;
        }
        #hero-canvas.on { opacity: 1; }
        .hero::after {
            content: ''; position: absolute; left: 0; right: 0; bottom: 0; height: 180px; z-index: 0;
            background: linear-gradient(180deg, transparent, var(--bg));
            pointer-events: none;
        }
        .hero > * { position: relative; z-index: 1; }

        .eyebrow {
            display: inline-flex; align-items: center; gap: 8px;
            font-size: .78rem; font-weight: 600; letter-spacing: .14em; text-transform: uppercase;
            color: var(--amber-soft);
            border: 1px solid rgba(224, 169, 111, 0.3); border-radius: 99px; padding: 7px 16px;
            background: rgba(224, 169, 111, 0.06);
            backdrop-filter: blur(6px);
        }
        .eyebrow::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: var(--amber); animation: pulse 2.4s infinite; }
        @keyframes pulse { 0%, 100% { opacity: .25; } 50% { opacity: 1; } }

        .hero h1 { font-size: clamp(2.5rem, 6.4vw, 4.9rem); line-height: 1.08; max-width: 16ch; font-weight: 400; }
        .hero h1 em {
            font-style: italic;
            background: linear-gradient(95deg, var(--amber-soft), var(--rose));
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .hero-lead { color: var(--muted); font-size: clamp(1rem, 1.6vw, 1.2rem); max-width: 44ch; font-weight: 300; }

        .hero-cta { display: flex; flex-direction: column; gap: 10px; align-items: center; }
        .btn-hero { padding: 17px 40px; font-size: 1.05rem; }
        .cta-hint { font-size: .8rem; color: var(--dim); }

        .listen-chip {
            display: inline-flex; align-items: center; gap: 9px; margin-top: 6px;
            font-size: .84rem; color: var(--muted);
            background: rgba(11, 11, 26, 0.6); border: 1px solid var(--line);
            padding: 9px 18px; border-radius: 99px; backdrop-filter: blur(10px);
        }
        .listen-chip b { color: var(--text); font-weight: 600; }
        .live-dot { width: 7px; height: 7px; border-radius: 50%; background: var(--teal); animation: pulse 1.6s infinite; }
        .chip-bars { display: flex; align-items: center; gap: 2px; height: 14px; }
        .chip-bars i { width: 2.5px; border-radius: 2px; background: var(--amber-soft); animation: eq 1.1s ease-in-out infinite; }
        .chip-bars i:nth-child(1) { height: 45%; }
        .chip-bars i:nth-child(2) { height: 100%; animation-delay: .15s; }
        .chip-bars i:nth-child(3) { height: 65%; animation-delay: .3s; }
        .chip-bars i:nth-child(4) { height: 85%; animation-delay: .08s; }

        .hero-meta { display: flex; flex-wrap: wrap; gap: 10px; justify-content: center; }
        .meta-chip {
            display: flex; align-items: baseline; gap: 7px;
            border: 1px solid var(--line); background: rgba(11, 11, 26, 0.45);
            border-radius: 99px; padding: 9px 18px; font-size: .84rem; color: var(--muted);
            backdrop-filter: blur(8px);
        }
        .meta-chip strong { color: var(--amber-soft); font-size: .95rem; }

        /* ---------- Sections ---------- */
        section { padding: clamp(70px, 10vw, 130px) var(--pad); max-width: 1200px; margin: 0 auto; }
        .sec-head { text-align: center; margin-bottom: clamp(40px, 6vw, 70px); display: grid; gap: 16px; justify-items: center; }
        .sec-head h2 { font-size: clamp(1.9rem, 4vw, 3rem); font-weight: 400; line-height: 1.15; max-width: 22ch; }
        .sec-head p { color: var(--muted); font-weight: 300; max-width: 48ch; }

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

        /* How it works */
        .steps { display: grid; grid-template-columns: repeat(4, 1fr); gap: 18px; position: relative; }
        .steps::before {
            content: ''; position: absolute; top: 33px; left: 6%; right: 6%; height: 1px;
            background: linear-gradient(90deg, transparent, var(--line-strong) 18%, var(--line-strong) 82%, transparent);
        }
        .step { display: grid; gap: 14px; justify-items: center; text-align: center; padding: 0 8px; position: relative; }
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

        /* Features bento */
        .bento { display: grid; grid-template-columns: repeat(6, 1fr); gap: 16px; }
        .card {
            grid-column: span 2;
            background: var(--glass); border: 1px solid var(--line); border-radius: var(--radius);
            padding: 30px 28px; display: grid; gap: 12px; align-content: start;
            backdrop-filter: blur(10px);
            transition: transform .45s var(--ease), border-color .45s;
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
            padding: 34px 30px; display: grid; gap: 14px; align-content: start;
            transition: transform .45s var(--ease), border-color .45s; position: relative;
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
        .plan p.tagline { font-size: .9rem; color: var(--muted); font-weight: 300; min-height: 40px; }
        .plan ul { list-style: none; padding: 0; margin: 18px 0 0 0; display: flex; flex-direction: column; gap: 10px; flex-grow: 1; }
        .plan li { font-size: .86rem; color: var(--muted); display: flex; align-items: start; gap: 8px; }
        .plan li svg { width: 14px; height: 14px; margin-top: 3px; color: var(--teal); flex-shrink: 0; }
        .plan li.highlighted { color: var(--text); }
        .plan li.highlighted svg { color: var(--amber); }

        /* Final CTA */
        .final { text-align: center; display: grid; gap: 26px; justify-items: center; }
        .final h2 { font-size: clamp(2.1rem, 5vw, 3.6rem); font-weight: 400; line-height: 1.12; max-width: 18ch; }
        .final h2 em {
            font-style: italic;
            background: linear-gradient(95deg, var(--amber-soft), var(--rose));
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .final p { color: var(--muted); font-weight: 300; }

        footer {
            border-top: 1px solid var(--line);
            padding: 40px var(--pad);
            display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 18px;
            font-size: .85rem; color: var(--dim);
        }
        .foot-links { display: flex; flex-wrap: wrap; gap: 22px; }
        .foot-links a:hover { color: var(--text); }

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
            #hero-canvas { display: none; }
        }
    </style>
</head>
<body>
    <a href="#main" class="skip-link">Skip to main content</a>

    <div class="ambient" aria-hidden="true"></div>

    <header class="nav" id="nav">
        <a href="{{ route('home') }}" class="brand" aria-label="Voicra">
            <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
            Voicra
        </a>

        <nav class="nav-links" aria-label="Primary">
            <a href="#features">Features</a>
            <a href="#how">How it works</a>
            <a href="{{ route('pricing') }}">Pricing</a>
            <a href="{{ route('ethics') }}">Ethics</a>
        </nav>

        <div class="nav-actions">
            @auth
                <a href="{{ route('dashboard') }}" class="btn btn-primary btn-sm">Open dashboard</a>
            @else
                <a href="{{ route('login') }}" class="btn btn-ghost btn-sm">Sign in</a>
                <a href="{{ route('register') }}" class="btn btn-primary btn-sm">Begin — it's free</a>
            @endauth
        </div>
    </header>

    <main id="main">
        {{-- HERO --}}
        <section class="hero" style="max-width:none;">
            <canvas id="hero-canvas" aria-hidden="true"></canvas>

            <span class="eyebrow">A memorial, not a chatbot</span>

            <h1 class="serif">They are gone — but <em>their voice can still</em> speak to you.</h1>

            <p class="hero-lead">Upload 30 seconds of audio. We rebuild their voice, their words, their warmth.</p>

            <div class="hero-cta">
                <a href="{{ route('register') }}" class="btn btn-primary btn-hero">Create a free memorial</a>
                <span class="cta-hint">No card. No upload needed to explore.</span>
            </div>

            <span class="listen-chip">
                <span class="live-dot" aria-hidden="true"></span>
                <b>Dad</b> · Listening
                <span class="chip-bars" aria-hidden="true"><i></i><i></i><i></i><i></i></span>
            </span>

            <div class="hero-meta">
                <span class="meta-chip"><strong>30 sec</strong> of audio is enough</span>
                <span class="meta-chip"><strong>5 min</strong> to your first conversation</span>
                <span class="meta-chip"><strong>0 ads</strong> ever. No exceptions.</span>
            </div>
        </section>

        {{-- TRUST --}}
        <section class="trust reveal">
            <div class="trust-inner">
                <span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78L12 21.23l8.84-8.84a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    Designed with grief specialists
                </span>
                <span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    Private by design — never sold
                </span>
                <span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    Honors the people you love
                </span>
            </div>
        </section>

        {{-- HOW IT WORKS --}}
        <section id="how">
            <div class="sec-head reveal">
                <span class="eyebrow">How it works</span>
                <h2 class="serif">Four steps. A lifetime of memory.</h2>
                <p>No technical skill needed. Bring a recording.</p>
            </div>

            <div class="steps">
                <div class="step reveal">
                    <span class="step-num">1</span>
                    <h3>Name the persona</h3>
                    <p>Add their name, photo, and your relationship.</p>
                    <span class="step-meta">≈ 2 minutes</span>
                </div>
                <div class="step reveal" style="transition-delay:.1s">
                    <span class="step-num">2</span>
                    <h3>Share their voice</h3>
                    <p>Upload 30 seconds of audio. Voicemail, video, WhatsApp — anything.</p>
                    <span class="step-meta">30 seconds is enough</span>
                </div>
                <div class="step reveal" style="transition-delay:.2s">
                    <span class="step-num">3</span>
                    <h3>Share their words</h3>
                    <p>Letters, chats, stories. Encrypted and woven in.</p>
                    <span class="step-meta">Encrypted on upload</span>
                </div>
                <div class="step reveal" style="transition-delay:.3s">
                    <span class="step-num">4</span>
                    <h3>Begin the conversation</h3>
                    <p>Write or speak. Every reply draws from real moments.</p>
                    <span class="step-meta">Ready in 5 minutes</span>
                </div>
            </div>
        </section>

        {{-- FEATURES --}}
        <section id="features">
            <div class="sec-head reveal">
                <span class="eyebrow">What you get back</span>
                <h2 class="serif">Everything that keeps them close.</h2>
                <p>Not a chatbot. Their voice, their words, their rhythm — preserved.</p>
            </div>

            <div class="bento">
                <div class="card wide reveal">
                    <span class="card-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/></svg>
                    </span>
                    <h3>Their voice, restored</h3>
                    <p>Thirty seconds of audio is enough.</p>
                    <span class="card-tag">From a single recording</span>
                </div>
                <div class="card wide reveal" style="transition-delay:.08s">
                    <span class="card-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    </span>
                    <h3>Their words, alive</h3>
                    <p>Every reply uses their actual words.</p>
                    <span class="card-tag">Grounded in real memories</span>
                </div>
                <div class="card reveal">
                    <span class="card-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                    </span>
                    <h3>Their rhythm, kept</h3>
                    <p>Exact speech patterns, preserved.</p>
                    <span class="card-tag">Their voice, their pace</span>
                </div>
                <div class="card reveal" style="transition-delay:.08s">
                    <span class="card-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    </span>
                    <h3>Encrypted, always</h3>
                    <p>Private, and yours alone.</p>
                    <span class="card-tag">Yours, only yours</span>
                </div>
                <div class="card reveal" style="transition-delay:.16s">
                    <span class="card-icon">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
                    </span>
                    <h3>Consent, required</h3>
                    <p>Built on privacy and respect.</p>
                    <span class="card-tag">Ethics first</span>
                </div>
            </div>
        </section>

        {{-- ETHICS --}}
        <section>
            <div class="ethics-band reveal">
                <h2 class="serif">Consent. Respect. Healing.</h2>
                <p>Voicra is for remembrance, not deception. Every persona requires consent verification and relationship attestation.</p>
                <div class="pill-row">
                    @foreach (['Consent required', 'Clinical guidance welcomed', 'Data encrypted at rest', 'Delete anytime'] as $pill)
                        <span class="pill">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                            {{ $pill }}
                        </span>
                    @endforeach
                </div>
                <a href="{{ route('ethics') }}" class="btn btn-ghost">Read our ethics first</a>
            </div>
        </section>

        {{-- PRICING TEASER --}}
        <section id="pricing">
            <div class="sec-head reveal">
                <span class="eyebrow">Pricing</span>
                <h2 class="serif">Choose what fits your family.</h2>
                <p>Start free. Upgrade when you're ready.</p>
            </div>

            {{-- Monthly/Annual toggle --}}
            <div style="display:flex;justify-content:center;margin-bottom:28px;" id="home-billing-toggle">
                <div style="display:inline-flex;align-items:center;gap:0;background:rgba(255,255,255,0.04);border:1px solid var(--line);border-radius:999px;padding:4px;">
                    <button class="home-billing-btn active" data-period="monthly" onclick="setHomeBillingPeriod('monthly')" style="padding:9px 22px;border-radius:999px;font-size:.86rem;font-weight:600;cursor:pointer;transition:all .3s;color:var(--muted);background:transparent;border:none;font-family:inherit;white-space:nowrap;">Monthly</button>
                    <button class="home-billing-btn" data-period="annual" onclick="setHomeBillingPeriod('annual')" style="padding:9px 22px;border-radius:999px;font-size:.86rem;font-weight:600;cursor:pointer;transition:all .3s;color:var(--muted);background:transparent;border:none;font-family:inherit;white-space:nowrap;">Yearly <span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:.68rem;font-weight:700;background:rgba(127,199,192,0.15);color:var(--teal);border:1px solid rgba(127,199,192,0.25);margin-left:6px;vertical-align:middle;">Save ~20%</span></button>
                </div>
            </div>

            <div class="plans">

                @foreach ($plans as $plan)
                <div class="plan {{ $plan->is_featured ? 'hot' : '' }} reveal" @if(!$loop->first) style="transition-delay:{{ $loop->index * 0.1 }}s" @endif>
                    @if ($plan->badge_text)
                        <span class="plan-tag">{{ strtoupper($plan->badge_text) }}</span>
                    @endif
                    <h3>{{ $plan->name }}</h3>
                    <p class="tagline">{{ $plan->tagline ?? '' }}</p>

                    <div style="min-height: 70px;">
                        {{-- Monthly --}}
                        <div class="home-price-monthly" data-home-monthly>
                            <span class="plan-price">${{ number_format($plan->monthly_price, 0) }}@if($plan->monthly_price > 0)<small>/month</small>@endif</span>
                            <div style="font-size: .75rem; color: transparent;">&nbsp;</div>
                        </div>
                        {{-- Annual --}}
                        <div class="home-price-annual" data-home-annual style="display:none;">
                            <span class="plan-price">${{ $plan->annual_price ? number_format($plan->annual_price / 12, 0) : '0' }}@if($plan->annual_price > 0)<small>/month</small>@endif</span>
                            <div style="font-size: .75rem; color: var(--dim); margin-top: 4px;">
                                @if($plan->annual_price > 0)
                                    Billed ${{ number_format($plan->annual_price, 0) }} per year
                                @else
                                    &nbsp;
                                @endif
                            </div>
                        </div>
                    </div>

                    <ul>
                        @foreach ($plan->activeFeatures as $feature)
                            <li class="{{ $feature->is_highlighted ? 'highlighted' : '' }}">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                                <span>
                                    {{ $feature->label }}
                                    @if($feature->highlight_note)
                                        <span style="font-size: 0.78rem; opacity: 0.7;">({{ $feature->highlight_note }})</span>
                                    @endif
                                </span>
                            </li>
                        @endforeach
                    </ul>

                    <div style="margin-top: auto; padding-top: 24px;">
                        @if($plan->slug === 'free')
                            <a href="{{ route('register') }}" class="btn btn-ghost" style="width: 100%;">{{ $plan->cta_label ?? 'Begin for free' }}</a>
                        @elseif($plan->is_featured)
                            <a href="{{ route('pricing') }}" class="btn btn-primary" style="width: 100%;">{{ $plan->cta_label ?? 'Get started' }} →</a>
                        @else
                            <a href="{{ route('pricing') }}" class="btn btn-ghost" style="width: 100%;">{{ $plan->cta_label ?? 'Get started' }}</a>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </section>

        {{-- FINAL CTA --}}
        <section class="final reveal">
            <h2 class="serif">Their voice lives on in your <em>memory.</em><br>Let it speak again.</h2>
            <p>Free forever. No credit card. First hello in five minutes.</p>
            <a href="{{ route('register') }}" class="btn btn-primary btn-hero">Begin a memorial</a>
        </section>
    </main>

    <footer>
        <a href="{{ route('home') }}" class="brand">
            <span class="brand-mark" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i></span>
            Voicra
        </a>
        <nav class="foot-links" aria-label="Footer">
            <a href="#features">Features</a>
            <a href="#how">How it works</a>
            <a href="{{ route('pricing') }}">Pricing</a>
            <a href="{{ route('ethics') }}">Ethics &amp; safety</a>
        </nav>
        <span>© {{ date('Y') }} Voicra. Made by humans, on Earth.</span>
    </footer>

    <script>
        (function () {
            var reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // Nav scroll state
            var nav = document.getElementById('nav');
            var onScroll = function () { nav.classList.toggle('scrolled', window.scrollY > 24); };
            window.addEventListener('scroll', onScroll, { passive: true });
            onScroll();

            // Scroll reveals
            if ('IntersectionObserver' in window && !reduced) {
                var io = new IntersectionObserver(function (entries) {
                    entries.forEach(function (e) {
                        if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); }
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
            }
        })();

        // Home page billing toggle
        function setHomeBillingPeriod(period) {
            var btns = document.querySelectorAll('.home-billing-btn');
            btns.forEach(function(b) {
                if (b.getAttribute('data-period') === period) {
                    b.classList.add('active');
                    b.style.background = 'linear-gradient(135deg, #e0a96f, #b07e59)';
                    b.style.color = '#1a1a2e';
                    b.style.boxShadow = '0 4px 16px rgba(214,164,114,0.3)';
                } else {
                    b.classList.remove('active');
                    b.style.background = 'transparent';
                    b.style.color = '#a4abc0';
                    b.style.boxShadow = 'none';
                }
            });

            var monthlyEls = document.querySelectorAll('[data-home-monthly]');
            var annualEls = document.querySelectorAll('[data-home-annual]');

            if (period === 'annual') {
                monthlyEls.forEach(function(el) { el.style.display = 'none'; });
                annualEls.forEach(function(el) { el.style.display = ''; });
            } else {
                monthlyEls.forEach(function(el) { el.style.display = ''; });
                annualEls.forEach(function(el) { el.style.display = 'none'; });
            }
        }

        // Initialize active state on the monthly button
        (function() {
            var activeBtn = document.querySelector('.home-billing-btn.active');
            if (activeBtn) {
                activeBtn.style.background = 'linear-gradient(135deg, #e0a96f, #b07e59)';
                activeBtn.style.color = '#1a1a2e';
                activeBtn.style.boxShadow = '0 4px 16px rgba(214,164,114,0.3)';
            }
        })();
    </script>

    {{-- Three.js voice-wave hero: lazy-loaded after idle, never blocks page load --}}
    <script type="module">
        const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
        const canvas = document.getElementById('hero-canvas');
        const saveData = navigator.connection && navigator.connection.saveData;

        if (canvas && !reduced && !saveData) {
            const boot = async () => {
                let THREE;
                try {
                    THREE = await import('https://unpkg.com/three@0.160.0/build/three.module.js');
                } catch (e) { return; } // CDN unavailable: silent fallback to CSS-only hero

                const hero = canvas.parentElement;

                // --- Scene: an undulating particle field, like a voice waveform at rest ---
                const scene = new THREE.Scene();
                const camera = new THREE.PerspectiveCamera(65, 1, 1, 6000);
                camera.position.set(0, 320, 950);
                camera.lookAt(0, 40, 0);

                const isMobile = matchMedia('(max-width: 760px)').matches;
                const AX = isMobile ? 56 : 90;   // fewer particles on small screens
                const AY = isMobile ? 24 : 36;
                const SEP = 110;
                const COUNT = AX * AY;

                const positions = new Float32Array(COUNT * 3);
                const colors = new Float32Array(COUNT * 3);
                const cAmber = new THREE.Color(0xe0a96f);
                const cIndigo = new THREE.Color(0x6366f1);

                let i = 0;
                for (let ix = 0; ix < AX; ix++) {
                    for (let iy = 0; iy < AY; iy++) {
                        positions[i * 3]     = ix * SEP - (AX * SEP) / 2;
                        positions[i * 3 + 1] = 0;
                        positions[i * 3 + 2] = iy * SEP - (AY * SEP) / 2;
                        const c = cAmber.clone().lerp(cIndigo, iy / AY);
                        colors[i * 3] = c.r; colors[i * 3 + 1] = c.g; colors[i * 3 + 2] = c.b;
                        i++;
                    }
                }

                const geo = new THREE.BufferGeometry();
                geo.setAttribute('position', new THREE.BufferAttribute(positions, 3));
                geo.setAttribute('color', new THREE.BufferAttribute(colors, 3));

                const mat = new THREE.PointsMaterial({
                    size: isMobile ? 5 : 4,
                    vertexColors: true,
                    transparent: true,
                    opacity: 0.55,
                    sizeAttenuation: true,
                    depthWrite: false,
                    blending: THREE.AdditiveBlending
                });

                scene.add(new THREE.Points(geo, mat));
                scene.fog = new THREE.Fog(0x0b0b1a, 700, 2600);

                const renderer = new THREE.WebGLRenderer({
                    canvas, alpha: true, antialias: false, powerPreference: 'low-power'
                });
                renderer.setPixelRatio(Math.min(devicePixelRatio || 1, 1.5)); // perf cap

                const size = () => {
                    const w = hero.clientWidth, h = hero.clientHeight;
                    renderer.setSize(w, h, false);
                    camera.aspect = w / h;
                    camera.updateProjectionMatrix();
                };
                size();
                addEventListener('resize', size, { passive: true });

                // Gentle pointer parallax (desktop only)
                let tx = 0;
                if (matchMedia('(pointer:fine)').matches) {
                    addEventListener('pointermove', e => {
                        tx = (e.clientX / innerWidth - 0.5) * 120;
                    }, { passive: true });
                }

                // --- Render only when the hero is visible and the tab is active ---
                let visible = true, raf = 0, t = 0;
                const clock = new THREE.Clock();
                const pos = geo.attributes.position;

                const loop = () => {
                    raf = requestAnimationFrame(loop);
                    t += clock.getDelta() * 1.6;
                    let i = 0;
                    for (let ix = 0; ix < AX; ix++) {
                        for (let iy = 0; iy < AY; iy++) {
                            pos.array[i * 3 + 1] =
                                Math.sin((ix + t) * 0.32) * 42 +
                                Math.sin((iy + t) * 0.48) * 42;
                            i++;
                        }
                    }
                    pos.needsUpdate = true;
                    camera.position.x += (tx - camera.position.x) * 0.03;
                    camera.lookAt(0, 40, 0);
                    renderer.render(scene, camera);
                };

                const play = () => { if (!raf && visible && !document.hidden) { clock.start(); loop(); } };
                const stop = () => { cancelAnimationFrame(raf); raf = 0; clock.stop(); };

                new IntersectionObserver(es => {
                    visible = es[0].isIntersecting;
                    visible ? play() : stop();
                }).observe(hero);

                document.addEventListener('visibilitychange', () => document.hidden ? stop() : play());

                play();
                canvas.classList.add('on'); // fade in
            };

            'requestIdleCallback' in window ? requestIdleCallback(boot, { timeout: 2500 }) : setTimeout(boot, 300);
        }
    </script>
</body>
</html>
