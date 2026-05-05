<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ __('landing.meta_description') }}">
    <meta name="theme-color" content="#0b0b1a">
    <title>{{ __('landing.meta_title') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300;9..144,400;9..144,500;9..144,600;9..144,700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <style>
        :root {
            --bg-deep: #0b0b1a;
            --bg-night: #14142b;
            --bg-panel: #1c1c3a;
            --bg-soft: #24243e;
            --line: rgba(245, 240, 232, 0.08);
            --line-strong: rgba(245, 240, 232, 0.18);
            --text: #f5f0e8;
            --text-muted: #a8b0c0;
            --text-dim: #6b7280;
            --amber: #d6a472;
            --amber-bright: #e8b886;
            --amber-deep: #b07e59;
            --rose: #e9aab1;
            --indigo: #4b4f8c;
            --teal: #7fc7c0;
            --danger: #e94560;
        }

        * { box-sizing: border-box; }

        html { scroll-behavior: smooth; }

        body.lp {
            margin: 0;
            background: var(--bg-deep);
            color: var(--text);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        .serif { font-family: 'Fraunces', Georgia, serif; font-weight: 400; letter-spacing: -0.02em; }

        a { color: inherit; text-decoration: none; }
        button { font-family: inherit; cursor: pointer; }

        .lp-wrap { max-width: 1200px; margin: 0 auto; padding: 0 24px; }

        /* ========= NAV ========= */
        .nav {
            position: sticky; top: 0; z-index: 50;
            backdrop-filter: blur(16px);
            -webkit-backdrop-filter: blur(16px);
            background: rgba(11, 11, 26, 0.72);
            border-bottom: 1px solid var(--line);
        }
        .nav-inner { display: flex; align-items: center; justify-content: space-between; padding: 16px 0; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 700; letter-spacing: 0.5px; }
        .brand-mark {
            width: 32px; height: 32px; border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, var(--amber-bright), var(--amber-deep));
            box-shadow: 0 0 24px rgba(214, 164, 114, 0.4);
            position: relative;
        }
        .brand-mark::after {
            content: ""; position: absolute; inset: 6px; border-radius: 50%;
            background: var(--bg-deep); border: 1px solid var(--amber);
        }
        .brand-name { font-size: 1.1rem; font-family: 'Fraunces', serif; font-weight: 600; }
        .nav-links { display: none; gap: 32px; font-size: 0.92rem; color: var(--text-muted); }
        .nav-links a:hover { color: var(--text); }
        .nav-cta { display: flex; gap: 10px; align-items: center; flex-wrap: nowrap; }
        .lang-switch { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px;
            border: 1px solid var(--line-strong); border-radius: 999px;
            font-size: 0.8rem; font-weight: 600; letter-spacing: 0.06em;
            color: var(--text-muted); background: rgba(255,255,255,0.02);
            transition: all .25s; }
        .lang-switch:hover { border-color: var(--amber); color: var(--text); }
        .lang-globe { color: var(--amber-bright); flex-shrink: 0; }
        .lang-opt { transition: color .2s; padding: 2px 2px; }
        .lang-opt:hover { color: var(--amber-bright); }
        .lang-opt.active { color: var(--amber-bright); }
        .lang-sep { color: var(--text-dim); }
        @media (max-width: 520px) {
            .hide-xs { display: none; }
            .lang-switch { padding: 5px 10px; font-size: 0.74rem; }
        }
        @media (min-width: 860px) { .nav-links { display: flex; } }

        /* ========= BUTTONS ========= */
        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 12px 22px; border-radius: 999px; font-weight: 600; font-size: 0.95rem;
            border: 1px solid transparent; transition: all 0.25s cubic-bezier(.4,0,.2,1);
            white-space: nowrap;
        }
        .btn-primary { background: var(--amber); color: #1a1a2e;
            box-shadow: 0 8px 24px rgba(214, 164, 114, 0.28), inset 0 1px 0 rgba(255,255,255,.25); }
        .btn-primary:hover { background: var(--amber-bright); transform: translateY(-2px);
            box-shadow: 0 12px 32px rgba(214, 164, 114, 0.42); }
        .btn-ghost { background: transparent; color: var(--text); border-color: var(--line-strong); }
        .btn-ghost:hover { border-color: var(--amber); color: var(--amber-bright); }
        .btn-sm { padding: 8px 16px; font-size: 0.85rem; }

        /* ========= HERO ========= */
        .hero { position: relative; padding: 96px 0 80px; overflow: hidden; }
        .hero::before {
            content: ""; position: absolute; inset: 0; pointer-events: none;
            background:
                radial-gradient(ellipse 80% 60% at 50% 0%, rgba(214, 164, 114, 0.18), transparent 60%),
                radial-gradient(ellipse 60% 80% at 100% 100%, rgba(75, 79, 140, 0.22), transparent 50%),
                radial-gradient(ellipse 40% 60% at 0% 80%, rgba(127, 199, 192, 0.10), transparent 60%);
        }
        .stars { position: absolute; inset: 0; pointer-events: none; opacity: 0.6; }
        .stars span { position: absolute; width: 2px; height: 2px; background: var(--text); border-radius: 50%;
            animation: twinkle 4s ease-in-out infinite; }
        @keyframes twinkle { 0%,100%{opacity:.2;transform:scale(1)} 50%{opacity:1;transform:scale(1.4)} }

        .hero-grid { display: grid; gap: 56px; align-items: center; position: relative; z-index: 1; }
        @media (min-width: 960px) { .hero-grid { grid-template-columns: 1.05fr 0.95fr; gap: 64px; } }

        .eyebrow { display: inline-flex; align-items: center; gap: 8px;
            padding: 6px 14px; border-radius: 999px; font-size: 0.78rem; letter-spacing: 0.08em;
            text-transform: uppercase; color: var(--amber-bright);
            background: rgba(214, 164, 114, 0.08); border: 1px solid rgba(214, 164, 114, 0.25);
        }
        .eyebrow .dot { width: 6px; height: 6px; border-radius: 50%; background: var(--amber);
            box-shadow: 0 0 8px var(--amber); animation: pulse 2.4s infinite; }
        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.45} }

        h1.hero-title { font-family: 'Fraunces', serif; font-weight: 400;
            font-size: clamp(2.4rem, 5.2vw, 4.4rem); line-height: 1.05; letter-spacing: -0.025em;
            margin: 22px 0 20px; }
        .hero-title em { font-style: italic; color: var(--amber-bright); font-weight: 500;
            background: linear-gradient(120deg, var(--amber-bright), var(--rose));
            -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }

        .hero-lead { color: var(--text-muted); font-size: 1.12rem; max-width: 540px; margin: 0 0 32px; }

        .hero-actions { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 36px; }

        .hero-meta { display: flex; gap: 28px; flex-wrap: wrap; padding-top: 28px;
            border-top: 1px solid var(--line); color: var(--text-muted); font-size: 0.88rem; }
        .hero-meta strong { display: block; font-family: 'Fraunces', serif;
            font-size: 1.6rem; color: var(--text); margin-bottom: 4px; font-weight: 600; }

        /* Hero visual — chat preview */
        .hero-visual { position: relative; min-height: 480px; }
        .orb { position: absolute; top: -40px; right: -40px; width: 320px; height: 320px;
            background: radial-gradient(circle, rgba(214, 164, 114, 0.35), transparent 65%);
            filter: blur(40px); pointer-events: none; }

        .chat-card {
            position: relative;
            background: linear-gradient(180deg, rgba(28, 28, 58, 0.85), rgba(20, 20, 43, 0.95));
            border: 1px solid var(--line-strong);
            border-radius: 20px; padding: 22px;
            backdrop-filter: blur(20px);
            box-shadow: 0 30px 80px rgba(0,0,0,0.45), 0 0 0 1px rgba(214, 164, 114, 0.08);
        }
        .chat-head { display: flex; align-items: center; gap: 12px; padding-bottom: 16px;
            border-bottom: 1px solid var(--line); margin-bottom: 18px; }
        .chat-avatar { width: 44px; height: 44px; border-radius: 50%;
            background: linear-gradient(135deg, #c9956c, #6b5d8c);
            display: flex; align-items: center; justify-content: center;
            font-family: 'Fraunces', serif; font-weight: 600; color: #fff; font-size: 1.1rem;
            border: 2px solid rgba(214, 164, 114, 0.4); }
        .chat-head h4 { margin: 0; font-size: 1rem; font-family: 'Fraunces', serif; font-weight: 500; }
        .chat-head p { margin: 2px 0 0; font-size: 0.78rem; color: var(--text-muted); }
        .live { margin-left: auto; display: flex; align-items: center; gap: 6px;
            font-size: 0.72rem; color: var(--teal); }
        .live::before { content: ""; width: 7px; height: 7px; border-radius: 50%;
            background: var(--teal); box-shadow: 0 0 10px var(--teal); animation: pulse 2s infinite; }

        .bubble { max-width: 85%; padding: 12px 16px; border-radius: 18px;
            font-size: 0.94rem; line-height: 1.5; margin-bottom: 12px;
            opacity: 0; transform: translateY(8px); animation: rise .6s forwards; }
        @keyframes rise { to { opacity: 1; transform: none; } }
        .bubble.them { background: rgba(255,255,255,0.04); border: 1px solid var(--line);
            border-bottom-left-radius: 6px; }
        .bubble.me { background: var(--amber); color: #1a1a2e; margin-left: auto;
            border-bottom-right-radius: 6px; }
        .b1 { animation-delay: .2s; }
        .b2 { animation-delay: .9s; }
        .b3 { animation-delay: 1.6s; }

        .voice-wave { display: flex; align-items: center; gap: 10px;
            padding: 10px 14px; background: rgba(255,255,255,0.03);
            border: 1px solid var(--line); border-radius: 14px; margin-top: 6px; }
        .voice-wave .icon { color: var(--amber-bright); }
        .voice-wave .bars { display: flex; align-items: center; gap: 3px; flex: 1; height: 28px; }
        .voice-wave .bars span {
            width: 3px; background: var(--amber); border-radius: 2px;
            animation: wave 1.2s ease-in-out infinite;
        }
        .voice-wave .bars span:nth-child(1){ height: 30%; animation-delay: 0s; }
        .voice-wave .bars span:nth-child(2){ height: 60%; animation-delay: .1s; }
        .voice-wave .bars span:nth-child(3){ height: 90%; animation-delay: .2s; }
        .voice-wave .bars span:nth-child(4){ height: 70%; animation-delay: .3s; }
        .voice-wave .bars span:nth-child(5){ height: 40%; animation-delay: .4s; }
        .voice-wave .bars span:nth-child(6){ height: 80%; animation-delay: .5s; }
        .voice-wave .bars span:nth-child(7){ height: 50%; animation-delay: .6s; }
        .voice-wave .bars span:nth-child(8){ height: 65%; animation-delay: .7s; }
        @keyframes wave { 0%,100%{transform:scaleY(.4)} 50%{transform:scaleY(1)} }
        .voice-wave .time { font-size: 0.78rem; color: var(--text-muted); font-variant-numeric: tabular-nums; }

        .floating-tag { position: absolute; padding: 8px 14px; border-radius: 999px;
            font-size: 0.78rem; backdrop-filter: blur(12px);
            background: rgba(28, 28, 58, 0.8); border: 1px solid var(--line-strong);
            display: flex; align-items: center; gap: 8px; }
        .floating-tag.t1 { top: 30px; left: -20px; color: var(--rose); animation: float 6s ease-in-out infinite; }
        .floating-tag.t2 { bottom: 60px; right: -10px; color: var(--teal); animation: float 7s ease-in-out infinite reverse; }
        @keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-12px)} }

        /* ========= TRUST (emotional micro-strip) ========= */
        .trust { padding: 48px 0 36px; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); }
        .trust-label { text-align: center; color: var(--text-dim); font-size: 0.78rem;
            letter-spacing: 0.18em; text-transform: uppercase; margin-bottom: 28px; font-family: 'Fraunces', serif; }
        .trust-row { display: flex; flex-wrap: wrap; gap: 14px 36px; justify-content: center; align-items: center;
            color: var(--text-muted); font-size: 0.95rem; }
        .trust-item { display: inline-flex; align-items: center; gap: 10px; }
        .trust-item svg { color: var(--amber-bright); flex-shrink: 0; }
        .trust-sep { color: var(--text-dim); opacity: 0.5; }
        @media (max-width: 720px) { .trust-sep { display: none; } }
        .trust-row span { display: inline-flex; align-items: center; gap: 8px; }

        /* ========= SECTION ========= */
        section.s { padding: 100px 0; position: relative; }
        .section-head { text-align: center; max-width: 720px; margin: 0 auto 64px; }
        .section-eyebrow { display: inline-block; padding: 6px 14px; border-radius: 999px;
            font-size: 0.74rem; letter-spacing: 0.12em; text-transform: uppercase;
            color: var(--amber-bright); border: 1px solid rgba(214, 164, 114, 0.3);
            background: rgba(214, 164, 114, 0.06); margin-bottom: 18px; }
        h2.section-title { font-family: 'Fraunces', serif; font-weight: 400;
            font-size: clamp(2rem, 4vw, 3rem); line-height: 1.1; letter-spacing: -0.02em; margin: 0 0 16px; }
        .section-sub { color: var(--text-muted); font-size: 1.08rem; }

        /* ========= FEATURES ========= */
        .features { display: grid; gap: 20px;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); }
        .feature {
            position: relative; padding: 32px 28px; border-radius: 20px;
            background: linear-gradient(180deg, rgba(28, 28, 58, 0.6), rgba(20, 20, 43, 0.4));
            border: 1px solid var(--line); transition: all .35s cubic-bezier(.4,0,.2,1);
            overflow: hidden;
        }
        .feature::before { content: ""; position: absolute; inset: 0;
            background: radial-gradient(circle at 0% 0%, rgba(214,164,114,0.12), transparent 50%);
            opacity: 0; transition: opacity .35s; }
        .feature:hover { transform: translateY(-6px); border-color: rgba(214, 164, 114, 0.35); }
        .feature:hover::before { opacity: 1; }
        .feature .ico { width: 48px; height: 48px; border-radius: 12px;
            background: linear-gradient(135deg, rgba(214,164,114,0.2), rgba(214,164,114,0.05));
            border: 1px solid rgba(214, 164, 114, 0.3); display: flex; align-items: center; justify-content: center;
            color: var(--amber-bright); margin-bottom: 20px; position: relative; z-index: 1; }
        .feature h3 { margin: 0 0 10px; font-family: 'Fraunces', serif; font-size: 1.3rem;
            font-weight: 500; position: relative; z-index: 1; }
        .feature p { margin: 0; color: var(--text-muted); font-size: 0.95rem; position: relative; z-index: 1; }
        .feature .tag { display: inline-block; margin-top: 16px; font-size: 0.74rem;
            color: var(--amber-bright); letter-spacing: 0.08em; text-transform: uppercase;
            position: relative; z-index: 1; }

        /* ========= STEPS ========= */
        .steps-section { background: linear-gradient(180deg, transparent, rgba(28, 28, 58, 0.4), transparent); }
        .steps { display: grid; gap: 24px; counter-reset: step;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); }
        .step { position: relative; padding: 32px 24px; border-radius: 18px;
            background: rgba(20, 20, 43, 0.6); border: 1px solid var(--line); }
        .step::before { counter-increment: step; content: counter(step, decimal-leading-zero);
            font-family: 'Fraunces', serif; font-size: 3rem; font-weight: 300;
            background: linear-gradient(180deg, var(--amber-bright), transparent);
            -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;
            line-height: 1; display: block; margin-bottom: 14px; }
        .step h3 { margin: 0 0 8px; font-family: 'Fraunces', serif; font-size: 1.2rem; font-weight: 500; }
        .step p { margin: 0; color: var(--text-muted); font-size: 0.92rem; }

        /* ========= USE CASES ========= */
        .cases { display: grid; gap: 24px;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
        .case { position: relative; padding: 36px 28px; border-radius: 20px;
            background: linear-gradient(160deg, rgba(28, 28, 58, 0.85), rgba(20, 20, 43, 0.6));
            border: 1px solid var(--line); overflow: hidden; }
        .case-glow { position: absolute; top: -60px; right: -60px; width: 180px; height: 180px;
            border-radius: 50%; filter: blur(50px); opacity: 0.45; }
        .case h3 { font-family: 'Fraunces', serif; font-weight: 500; font-size: 1.35rem;
            margin: 0 0 12px; position: relative; }
        .case .quote { font-style: italic; color: var(--text-muted); margin: 0 0 20px;
            line-height: 1.65; position: relative; }
        .case .who { display: flex; align-items: center; gap: 12px; padding-top: 18px;
            border-top: 1px solid var(--line); position: relative; }
        .case .who .av { width: 40px; height: 40px; border-radius: 50%;
            background: linear-gradient(135deg, var(--amber), var(--indigo));
            display: flex; align-items: center; justify-content: center;
            font-family: 'Fraunces', serif; font-weight: 600; color: #fff; }
        .case .who span { display: block; }
        .case .who .name { font-weight: 600; font-size: 0.92rem; }
        .case .who .rel { font-size: 0.8rem; color: var(--text-dim); }

        /* ========= PROMISE (replaces tech stack) ========= */
        .promise-grid { display: grid; gap: 20px; align-items: stretch;
            grid-template-columns: 1fr; }
        @media (min-width: 800px) { .promise-grid { grid-template-columns: repeat(3, 1fr); } }
        .promise-card { padding: 36px 32px; border-radius: 22px; position: relative;
            background: linear-gradient(180deg, rgba(28, 28, 58, 0.7), rgba(20, 20, 43, 0.5));
            border: 1px solid var(--line); transition: all .35s cubic-bezier(.4,0,.2,1); }
        .promise-card:hover { transform: translateY(-4px); border-color: rgba(214, 164, 114, 0.35); }
        .promise-ico { width: 52px; height: 52px; border-radius: 14px;
            background: linear-gradient(135deg, rgba(214,164,114,0.18), rgba(214,164,114,0.04));
            border: 1px solid rgba(214, 164, 114, 0.28);
            display: flex; align-items: center; justify-content: center;
            color: var(--amber-bright); margin-bottom: 22px; }
        .promise-card h3 { font-family: 'Fraunces', serif; font-weight: 500;
            font-size: 1.35rem; margin: 0 0 12px; letter-spacing: -0.01em; }
        .promise-card p { color: var(--text-muted); font-size: 0.97rem;
            line-height: 1.7; margin: 0; }

        .promise-stats { display: grid; gap: 14px; margin-top: 28px;
            grid-template-columns: 1fr; }
        @media (min-width: 720px) { .promise-stats { grid-template-columns: repeat(3, 1fr); } }
        .stat-tile { padding: 24px 26px; border-radius: 16px;
            background: linear-gradient(135deg, rgba(214, 164, 114, 0.08), rgba(75, 79, 140, 0.06));
            border: 1px solid var(--line); text-align: center; }
        .stat-tile .num { font-family: 'Fraunces', serif; font-size: 1.7rem; font-weight: 500;
            color: var(--amber-bright); line-height: 1.1; margin-bottom: 6px; letter-spacing: -0.01em; }
        .stat-tile .lab { color: var(--text-muted); font-size: 0.88rem; line-height: 1.5; }

        /* ========= ETHICS ========= */
        .ethics-section { padding: 80px 0; }
        .ethics-card { padding: 48px; border-radius: 24px;
            background: linear-gradient(135deg, rgba(214, 164, 114, 0.06), rgba(75, 79, 140, 0.10));
            border: 1px solid rgba(214, 164, 114, 0.2);
            display: grid; gap: 32px; align-items: center; }
        @media (min-width: 800px) { .ethics-card { grid-template-columns: auto 1fr; } }
        .ethics-icon { width: 96px; height: 96px; border-radius: 24px;
            background: linear-gradient(135deg, var(--amber), var(--amber-deep));
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 12px 40px rgba(214, 164, 114, 0.35); flex-shrink: 0; }
        .ethics-card h3 { font-family: 'Fraunces', serif; font-weight: 500;
            font-size: 1.8rem; margin: 0 0 10px; line-height: 1.2; }
        .ethics-card p { color: var(--text-muted); margin: 0 0 18px; font-size: 1rem; }
        .ethics-points { display: grid; gap: 8px; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            margin: 0; padding: 0; list-style: none; }
        .ethics-points li { display: flex; align-items: center; gap: 8px; font-size: 0.9rem; color: var(--text); }
        .ethics-points li::before { content: "✓"; color: var(--amber-bright); font-weight: 700; }

        /* ========= PRICING ========= */
        .price-grid { display: grid; gap: 22px;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); margin-top: 12px; }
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
        .price-card h3 { font-family: 'Fraunces', serif; font-weight: 500; font-size: 1.4rem; margin: 0 0 8px; }
        .price-card .desc { color: var(--text-dim); font-size: 0.88rem; min-height: 40px; margin-bottom: 18px; }
        .price-card .amt { font-family: 'Fraunces', serif; font-size: 2.6rem; font-weight: 500;
            color: var(--text); line-height: 1; }
        .price-card .amt small { font-size: 0.9rem; color: var(--text-muted); font-weight: 400;
            font-family: 'Inter', sans-serif; margin-left: 4px; }
        .price-card ul { list-style: none; padding: 0; margin: 24px 0; }
        .price-card li { padding: 8px 0; font-size: 0.92rem; color: var(--text-muted);
            border-bottom: 1px dashed var(--line); display: flex; align-items: center; gap: 10px; }
        .price-card li:last-child { border-bottom: none; }
        .price-card li::before { content: "✓"; color: var(--amber-bright); font-weight: 700; }

        /* ========= FAQ ========= */
        .faq-list { max-width: 760px; margin: 0 auto; }
        .faq-item { border-bottom: 1px solid var(--line); padding: 22px 0; }
        .faq-q { display: flex; justify-content: space-between; align-items: center;
            cursor: pointer; font-family: 'Fraunces', serif; font-size: 1.15rem; font-weight: 500;
            list-style: none; gap: 16px; }
        .faq-q::-webkit-details-marker { display: none; }
        .faq-q .plus { color: var(--amber-bright); transition: transform .25s; flex-shrink: 0; font-size: 1.4rem; }
        details[open] .plus { transform: rotate(45deg); }
        .faq-a { padding-top: 14px; color: var(--text-muted); font-size: 0.98rem; line-height: 1.7; }

        /* ========= CTA ========= */
        .cta-final { padding: 100px 0; text-align: center; }
        .cta-card { position: relative; padding: 80px 32px; border-radius: 28px;
            background: linear-gradient(135deg, #1c1c3a 0%, #2a1d3d 50%, #1a2540 100%);
            border: 1px solid rgba(214, 164, 114, 0.25);
            overflow: hidden;
            box-shadow: 0 40px 100px rgba(0,0,0,0.5); }
        .cta-card::before { content: ""; position: absolute; inset: 0;
            background: radial-gradient(ellipse 50% 80% at 50% 0%, rgba(214, 164, 114, 0.25), transparent 70%); }
        .cta-card h2 { font-family: 'Fraunces', serif; font-weight: 400;
            font-size: clamp(2rem, 4.5vw, 3.4rem); line-height: 1.05; margin: 0 0 16px;
            position: relative; }
        .cta-card h2 em { font-style: italic; color: var(--amber-bright); }
        .cta-card p { color: var(--text-muted); font-size: 1.1rem; max-width: 540px; margin: 0 auto 32px;
            position: relative; }
        .cta-card .btns { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;
            position: relative; }

        /* ========= FOOTER ========= */
        footer.lp-footer { border-top: 1px solid var(--line); padding: 60px 0 32px; color: var(--text-muted); }
        .foot-grid { display: grid; gap: 36px; margin-bottom: 40px;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); }
        .foot-brand p { margin: 14px 0 0; font-size: 0.9rem; max-width: 280px; }
        .foot-col h5 { font-family: 'Fraunces', serif; font-weight: 500; color: var(--text);
            font-size: 1rem; margin: 0 0 14px; }
        .foot-col a { display: block; padding: 5px 0; font-size: 0.9rem; transition: color .2s; }
        .foot-col a:hover { color: var(--amber-bright); }
        .foot-bottom { padding-top: 28px; border-top: 1px solid var(--line);
            display: flex; justify-content: space-between; flex-wrap: wrap; gap: 16px;
            font-size: 0.85rem; color: var(--text-dim); }

        /* fade-in on scroll (CSS only, optional) */
        @media (prefers-reduced-motion: no-preference) {
            .fade-up { opacity: 0; transform: translateY(20px); transition: all .8s cubic-bezier(.4,0,.2,1); }
            .fade-up.in { opacity: 1; transform: none; }
        }
    </style>
</head>
<body class="lp">

    {{-- ============ NAV ============ --}}
    <header class="nav">
        <div class="lp-wrap nav-inner">
            <a href="#" class="brand">
                <span class="brand-mark"></span>
                <span class="brand-name">Voicra</span>
            </a>
            <nav class="nav-links">
                <a href="#features">{{ __('landing.nav_features') }}</a>
                <a href="#how">{{ __('landing.nav_how') }}</a>
                <a href="#stories">{{ __('landing.nav_stories') }}</a>
                <a href="#pricing">{{ __('landing.nav_pricing') }}</a>
                <a href="#ethics">{{ __('landing.nav_ethics') }}</a>
            </nav>
            <div class="nav-cta">
                <div class="lang-switch" role="group" aria-label="{{ __('landing.lang_label') }}">
                    <svg class="lang-globe" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                    <a href="{{ route('locale.switch', 'en') }}" class="lang-opt {{ app()->getLocale() === 'en' ? 'active' : '' }}" aria-label="English">EN</a>
                    <span class="lang-sep" aria-hidden="true">·</span>
                    <a href="{{ route('locale.switch', 'uz') }}" class="lang-opt {{ app()->getLocale() === 'uz' ? 'active' : '' }}" aria-label="O'zbekcha">UZ</a>
                </div>
                @auth
                    <a href="{{ url('/dashboard') }}" class="btn btn-primary btn-sm hide-xs">{{ __('landing.nav_dashboard') }}</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm hide-xs">{{ __('landing.nav_login') }}</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm">{{ __('landing.nav_get_started') }}</a>
                @endauth
            </div>
        </div>
    </header>

    {{-- ============ HERO ============ --}}
    <section class="hero">
        <div class="stars">
            <span style="top:12%; left:8%"></span>
            <span style="top:24%; left:88%; animation-delay:.6s"></span>
            <span style="top:60%; left:18%; animation-delay:1.2s"></span>
            <span style="top:78%; left:72%; animation-delay:1.8s"></span>
            <span style="top:42%; left:48%; animation-delay:2.4s"></span>
            <span style="top:8%; left:60%; animation-delay:3s"></span>
        </div>
        <div class="lp-wrap hero-grid">
            <div>
                <span class="eyebrow"><span class="dot"></span> {{ __('landing.hero_eyebrow') }}</span>
                <h1 class="hero-title serif">
                    {{ __('landing.hero_title_1') }} <em>{{ __('landing.hero_title_em') }}</em> {{ __('landing.hero_title_2') }}
                </h1>
                <p class="hero-lead">{{ __('landing.hero_lead') }}</p>
                <div class="hero-actions">
                    <a href="{{ route('register') }}" class="btn btn-primary">
                        {{ __('landing.hero_cta_primary') }}
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                    </a>
                    <a href="#how" class="btn btn-ghost">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="5 3 19 12 5 21 5 3" fill="currentColor"/></svg>
                        {{ __('landing.hero_cta_secondary') }}
                    </a>
                </div>
                <div class="hero-meta">
                    <div><strong>{{ __('landing.hero_meta_1_strong') }}</strong> {{ __('landing.hero_meta_1') }}</div>
                    <div><strong>{{ __('landing.hero_meta_2_strong') }}</strong> {{ __('landing.hero_meta_2') }}</div>
                    <div><strong>{{ __('landing.hero_meta_3_strong') }}</strong> {{ __('landing.hero_meta_3') }}</div>
                </div>
            </div>

            <div class="hero-visual">
                <div class="orb"></div>
                <span class="floating-tag t1">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C8 2 5 5 5 9c0 4 3 7 7 11 4-4 7-7 7-11 0-4-3-7-7-7z"/></svg>
                    {{ __('landing.hero_tag_family') }}
                </span>
                <span class="floating-tag t2">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/></svg>
                    {{ __('landing.hero_tag_voice') }}
                </span>

                <div class="chat-card">
                    <div class="chat-head">
                        <div class="chat-avatar">{{ \Illuminate\Support\Str::substr(__('landing.hero_chat_name'), 0, 1) }}</div>
                        <div>
                            <h4>{{ __('landing.hero_chat_name') }}</h4>
                            <p>{{ __('landing.hero_chat_relation') }}</p>
                        </div>
                        <span class="live">{{ __('landing.hero_chat_listening') }}</span>
                    </div>

                    <div class="bubble them b1">{{ __('landing.hero_chat_msg_1') }}</div>
                    <div class="bubble me b2">{{ __('landing.hero_chat_msg_2') }}</div>
                    <div class="bubble them b3">{{ __('landing.hero_chat_msg_3') }}</div>

                    <div class="voice-wave">
                        <span class="icon">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/></svg>
                        </span>
                        <div class="bars">
                            <span></span><span></span><span></span><span></span>
                            <span></span><span></span><span></span><span></span>
                        </div>
                        <span class="time">0:14</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ TRUST (emotional, not technical) ============ --}}
    <section class="trust">
        <div class="lp-wrap">
            <p class="trust-label">{{ __('landing.trust_label') }}</p>
            <div class="trust-row">
                <span class="trust-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    {{ __('landing.trust_item_1') }}
                </span>
                <span class="trust-sep" aria-hidden="true">·</span>
                <span class="trust-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                    {{ __('landing.trust_item_2') }}
                </span>
                <span class="trust-sep" aria-hidden="true">·</span>
                <span class="trust-item">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 21s-7-4.35-7-10a5 5 0 0 1 9-3 5 5 0 0 1 9 3c0 5.65-7 10-7 10z" fill="currentColor" fill-opacity="0.15"/><path d="M12 21s-7-4.35-7-10a5 5 0 0 1 9-3 5 5 0 0 1 9 3c0 5.65-7 10-7 10z"/></svg>
                    {{ __('landing.trust_item_3') }}
                </span>
            </div>
        </div>
    </section>

    {{-- ============ FEATURES ============ --}}
    <section class="s" id="features">
        <div class="lp-wrap">
            <div class="section-head">
                <span class="section-eyebrow">{{ __('landing.features_eyebrow') }}</span>
                <h2 class="section-title">{{ __('landing.features_title') }}</h2>
                <p class="section-sub">{{ __('landing.features_sub') }}</p>
            </div>

            <div class="features">
                <article class="feature">
                    <div class="ico">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9.5 2A2.5 2.5 0 0 1 12 4.5v15a2.5 2.5 0 0 1-4.96.44 2.5 2.5 0 0 1-2.96-3.08 3 3 0 0 1-.34-5.58 2.5 2.5 0 0 1 1.32-4.24 2.5 2.5 0 0 1 1.98-3A2.5 2.5 0 0 1 9.5 2z"/><path d="M14.5 2A2.5 2.5 0 0 0 12 4.5v15a2.5 2.5 0 0 0 4.96.44 2.5 2.5 0 0 0 2.96-3.08 3 3 0 0 0 .34-5.58 2.5 2.5 0 0 0-1.32-4.24 2.5 2.5 0 0 0-1.98-3A2.5 2.5 0 0 0 14.5 2z"/></svg>
                    </div>
                    <h3>{{ __('landing.feature_1_title') }}</h3>
                    <p>{{ __('landing.feature_1_desc') }}</p>
                    <span class="tag">{{ __('landing.feature_1_tag') }}</span>
                </article>

                <article class="feature">
                    <div class="ico">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/><line x1="8" y1="23" x2="16" y2="23"/></svg>
                    </div>
                    <h3>{{ __('landing.feature_2_title') }}</h3>
                    <p>{{ __('landing.feature_2_desc') }}</p>
                    <span class="tag">{{ __('landing.feature_2_tag') }}</span>
                </article>

                <article class="feature">
                    <div class="ico">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    </div>
                    <h3>{{ __('landing.feature_3_title') }}</h3>
                    <p>{{ __('landing.feature_3_desc') }}</p>
                    <span class="tag">{{ __('landing.feature_3_tag') }}</span>
                </article>

                <article class="feature">
                    <div class="ico">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </div>
                    <h3>{{ __('landing.feature_4_title') }}</h3>
                    <p>{{ __('landing.feature_4_desc') }}</p>
                    <span class="tag">{{ __('landing.feature_4_tag') }}</span>
                </article>

                <article class="feature">
                    <div class="ico">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                    </div>
                    <h3>{{ __('landing.feature_5_title') }}</h3>
                    <p>{{ __('landing.feature_5_desc') }}</p>
                    <span class="tag">{{ __('landing.feature_5_tag') }}</span>
                </article>

                <article class="feature">
                    <div class="ico">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"/></svg>
                    </div>
                    <h3>{{ __('landing.feature_6_title') }}</h3>
                    <p>{{ __('landing.feature_6_desc') }}</p>
                    <span class="tag">{{ __('landing.feature_6_tag') }}</span>
                </article>
            </div>
        </div>
    </section>

    {{-- ============ HOW IT WORKS ============ --}}
    <section class="s steps-section" id="how">
        <div class="lp-wrap">
            <div class="section-head">
                <span class="section-eyebrow">{{ __('landing.how_eyebrow') }}</span>
                <h2 class="section-title">{{ __('landing.how_title') }}</h2>
                <p class="section-sub">{{ __('landing.how_sub') }}</p>
            </div>

            <div class="steps">
                <div class="step">
                    <h3>{{ __('landing.step_1_title') }}</h3>
                    <p>{{ __('landing.step_1_desc') }}</p>
                </div>
                <div class="step">
                    <h3>{{ __('landing.step_2_title') }}</h3>
                    <p>{{ __('landing.step_2_desc') }}</p>
                </div>
                <div class="step">
                    <h3>{{ __('landing.step_3_title') }}</h3>
                    <p>{{ __('landing.step_3_desc') }}</p>
                </div>
                <div class="step">
                    <h3>{{ __('landing.step_4_title') }}</h3>
                    <p>{{ __('landing.step_4_desc') }}</p>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ USE CASES / STORIES ============ --}}
    <section class="s" id="stories">
        <div class="lp-wrap">
            <div class="section-head">
                <span class="section-eyebrow">{{ __('landing.stories_eyebrow') }}</span>
                <h2 class="section-title">{{ __('landing.stories_title') }}</h2>
                <p class="section-sub">{{ __('landing.stories_sub') }}</p>
            </div>

            <div class="cases">
                <article class="case">
                    <span class="case-glow" style="background: var(--amber);"></span>
                    <h3>{{ __('landing.story_1_title') }}</h3>
                    <p class="quote">{{ __('landing.story_1_quote') }}</p>
                    <div class="who">
                        <div class="av">{{ \Illuminate\Support\Str::substr(__('landing.story_1_name'), 0, 1) }}</div>
                        <span>
                            <span class="name">{{ __('landing.story_1_name') }}</span>
                            <span class="rel">{{ __('landing.story_1_rel') }}</span>
                        </span>
                    </div>
                </article>

                <article class="case">
                    <span class="case-glow" style="background: var(--rose);"></span>
                    <h3>{{ __('landing.story_2_title') }}</h3>
                    <p class="quote">{{ __('landing.story_2_quote') }}</p>
                    <div class="who">
                        <div class="av">{{ \Illuminate\Support\Str::substr(__('landing.story_2_name'), 0, 1) }}</div>
                        <span>
                            <span class="name">{{ __('landing.story_2_name') }}</span>
                            <span class="rel">{{ __('landing.story_2_rel') }}</span>
                        </span>
                    </div>
                </article>

                <article class="case">
                    <span class="case-glow" style="background: var(--teal);"></span>
                    <h3>{{ __('landing.story_3_title') }}</h3>
                    <p class="quote">{{ __('landing.story_3_quote') }}</p>
                    <div class="who">
                        <div class="av">{{ \Illuminate\Support\Str::substr(__('landing.story_3_name'), 0, 1) }}</div>
                        <span>
                            <span class="name">{{ __('landing.story_3_name') }}</span>
                            <span class="rel">{{ __('landing.story_3_rel') }}</span>
                        </span>
                    </div>
                </article>
            </div>
        </div>
    </section>

    {{-- ============ PROMISE (emotional, replaces tech) ============ --}}
    <section class="s steps-section">
        <div class="lp-wrap">
            <div class="section-head">
                <span class="section-eyebrow">{{ __('landing.tech_eyebrow') }}</span>
                <h2 class="section-title">{{ __('landing.tech_title') }}</h2>
                <p class="section-sub">{{ __('landing.tech_sub') }}</p>
            </div>

            <div class="promise-grid">
                <article class="promise-card">
                    <div class="promise-ico">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/>
                            <path d="M19 10v2a7 7 0 0 1-14 0v-2"/>
                            <line x1="12" y1="19" x2="12" y2="23"/>
                            <line x1="8" y1="23" x2="16" y2="23"/>
                        </svg>
                    </div>
                    <h3>{{ __('landing.tech_promise_1_title') }}</h3>
                    <p>{{ __('landing.tech_promise_1_body') }}</p>
                </article>

                <article class="promise-card">
                    <div class="promise-ico">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                            <polyline points="14 2 14 8 20 8"/>
                            <line x1="9" y1="13" x2="15" y2="13"/>
                            <line x1="9" y1="17" x2="13" y2="17"/>
                        </svg>
                    </div>
                    <h3>{{ __('landing.tech_promise_2_title') }}</h3>
                    <p>{{ __('landing.tech_promise_2_body') }}</p>
                </article>

                <article class="promise-card">
                    <div class="promise-ico">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 21s-7-4.35-7-10a5 5 0 0 1 9-3 5 5 0 0 1 9 3c0 5.65-7 10-7 10z" fill="currentColor" fill-opacity="0.12"/>
                            <path d="M12 21s-7-4.35-7-10a5 5 0 0 1 9-3 5 5 0 0 1 9 3c0 5.65-7 10-7 10z"/>
                        </svg>
                    </div>
                    <h3>{{ __('landing.tech_promise_3_title') }}</h3>
                    <p>{{ __('landing.tech_promise_3_body') }}</p>
                </article>
            </div>

            <div class="promise-stats">
                <div class="stat-tile">
                    <div class="num">{{ __('landing.stat_1_value') }}</div>
                    <div class="lab">{{ __('landing.stat_1_label') }}</div>
                </div>
                <div class="stat-tile">
                    <div class="num">{{ __('landing.stat_2_value') }}</div>
                    <div class="lab">{{ __('landing.stat_2_label') }}</div>
                </div>
                <div class="stat-tile">
                    <div class="num">{{ __('landing.stat_3_value') }}</div>
                    <div class="lab">{{ __('landing.stat_3_label') }}</div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ ETHICS ============ --}}
    <section class="ethics-section" id="ethics">
        <div class="lp-wrap">
            <div class="ethics-card">
                <div class="ethics-icon">
                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.6"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
                </div>
                <div>
                    <h3>{{ __('landing.ethics_title') }}</h3>
                    <p>{{ __('landing.ethics_desc') }}</p>
                    <ul class="ethics-points">
                        <li>{{ __('landing.ethics_p_1') }}</li>
                        <li>{{ __('landing.ethics_p_2') }}</li>
                        <li>{{ __('landing.ethics_p_3') }}</li>
                        <li>{{ __('landing.ethics_p_4') }}</li>
                        <li>{{ __('landing.ethics_p_5') }}</li>
                        <li>{{ __('landing.ethics_p_6') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ PRICING ============ --}}
    <section class="s" id="pricing">
        <div class="lp-wrap">
            <div class="section-head">
                <span class="section-eyebrow">{{ __('landing.pricing_eyebrow') }}</span>
                <h2 class="section-title">{{ __('landing.pricing_title') }}</h2>
                <p class="section-sub">{{ __('landing.pricing_sub') }}</p>
            </div>

            <div class="price-grid">
                <article class="price-card">
                    <h3>{{ __('landing.plan_free_name') }}</h3>
                    <p class="desc">{{ __('landing.plan_free_desc') }}</p>
                    <div class="amt">$0<small>{{ __('landing.per_month') }}</small></div>
                    <ul>
                        <li>{{ __('landing.plan_free_li_1') }}</li>
                        <li>{{ __('landing.plan_free_li_2') }}</li>
                        <li>{{ __('landing.plan_free_li_3') }}</li>
                        <li>{{ __('landing.plan_free_li_4') }}</li>
                    </ul>
                    <a href="{{ route('register') }}" class="btn btn-ghost" style="width:100%;">{{ __('landing.plan_free_cta') }}</a>
                </article>

                <article class="price-card featured">
                    <span class="price-tag">{{ __('landing.plan_premium_tag') }}</span>
                    <h3>{{ __('landing.plan_premium_name') }}</h3>
                    <p class="desc">{{ __('landing.plan_premium_desc') }}</p>
                    <div class="amt">$19<small>{{ __('landing.per_month') }}</small></div>
                    <ul>
                        <li>{{ __('landing.plan_premium_li_1') }}</li>
                        <li>{{ __('landing.plan_premium_li_2') }}</li>
                        <li>{{ __('landing.plan_premium_li_3') }}</li>
                        <li>{{ __('landing.plan_premium_li_4') }}</li>
                        <li>{{ __('landing.plan_premium_li_5') }}</li>
                    </ul>
                    <a href="{{ route('register') }}" class="btn btn-primary" style="width:100%;">{{ __('landing.plan_premium_cta') }}</a>
                </article>

                <article class="price-card">
                    <h3>{{ __('landing.plan_legacy_name') }}</h3>
                    <p class="desc">{{ __('landing.plan_legacy_desc') }}</p>
                    <div class="amt">$49<small>{{ __('landing.per_month') }}</small></div>
                    <ul>
                        <li>{{ __('landing.plan_legacy_li_1') }}</li>
                        <li>{{ __('landing.plan_legacy_li_2') }}</li>
                        <li>{{ __('landing.plan_legacy_li_3') }}</li>
                        <li>{{ __('landing.plan_legacy_li_4') }}</li>
                        <li>{{ __('landing.plan_legacy_li_5') }}</li>
                        <li>{{ __('landing.plan_legacy_li_6') }}</li>
                    </ul>
                    <a href="{{ route('register') }}" class="btn btn-ghost" style="width:100%;">{{ __('landing.plan_legacy_cta') }}</a>
                </article>
            </div>
        </div>
    </section>

    {{-- ============ FAQ ============ --}}
    <section class="s" style="padding-top: 40px;">
        <div class="lp-wrap">
            <div class="section-head">
                <span class="section-eyebrow">{{ __('landing.faq_eyebrow') }}</span>
                <h2 class="section-title">{{ __('landing.faq_title') }}</h2>
            </div>
            <div class="faq-list">
                @foreach (range(1, 6) as $i)
                    <details class="faq-item">
                        <summary class="faq-q">{{ __('landing.faq_'.$i.'_q') }}<span class="plus">+</span></summary>
                        <div class="faq-a">{{ __('landing.faq_'.$i.'_a') }}</div>
                    </details>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ FINAL CTA ============ --}}
    <section class="cta-final">
        <div class="lp-wrap">
            <div class="cta-card">
                <h2 class="serif">{{ __('landing.cta_title_1') }} <em>{{ __('landing.cta_title_em') }}</em>{{ __('landing.cta_title_2') }}</h2>
                <p>{{ __('landing.cta_desc') }}</p>
                <div class="btns">
                    <a href="{{ route('register') }}" class="btn btn-primary">
                        {{ __('landing.cta_primary') }}
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                    </a>
                    <a href="{{ route('ethics') }}" class="btn btn-ghost">{{ __('landing.cta_secondary') }}</a>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ FOOTER ============ --}}
    <footer class="lp-footer">
        <div class="lp-wrap">
            <div class="foot-grid">
                <div class="foot-brand">
                    <a href="#" class="brand">
                        <span class="brand-mark"></span>
                        <span class="brand-name">Voicra</span>
                    </a>
                    <p>{{ __('landing.footer_brand_desc') }}</p>
                </div>
                <div class="foot-col">
                    <h5>{{ __('landing.foot_product') }}</h5>
                    <a href="#features">{{ __('landing.foot_features') }}</a>
                    <a href="#how">{{ __('landing.foot_how') }}</a>
                    <a href="{{ route('pricing') }}">{{ __('landing.foot_pricing') }}</a>
                    <a href="#stories">{{ __('landing.foot_stories') }}</a>
                </div>
                <div class="foot-col">
                    <h5>{{ __('landing.foot_company') }}</h5>
                    <a href="{{ route('ethics') }}">{{ __('landing.foot_ethics') }}</a>
                    <a href="#">{{ __('landing.foot_privacy') }}</a>
                    <a href="#">{{ __('landing.foot_terms') }}</a>
                    <a href="#">{{ __('landing.foot_contact') }}</a>
                </div>
                <div class="foot-col">
                    <h5>{{ __('landing.foot_resources') }}</h5>
                    <a href="#">{{ __('landing.foot_docs') }}</a>
                    <a href="#">{{ __('landing.foot_blog') }}</a>
                    <a href="#">{{ __('landing.foot_github') }}</a>
                    <a href="#">{{ __('landing.foot_help') }}</a>
                </div>
            </div>
            <div class="foot-bottom">
                <span>{{ __('landing.foot_copyright', ['year' => date('Y')]) }}</span>
                <span>{{ __('landing.foot_made') }}</span>
            </div>
        </div>
    </footer>

    <script>
        // Lightweight reveal-on-scroll
        if ('IntersectionObserver' in window) {
            const io = new IntersectionObserver((entries) => {
                entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
            }, { threshold: 0.12 });
            document.querySelectorAll('.feature, .step, .case, .price-card, .stat-tile, .tech-card, .ethics-card, .cta-card, .faq-item').forEach(el => {
                el.classList.add('fade-up'); io.observe(el);
            });
        }
    </script>
</body>
</html>
