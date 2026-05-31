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
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300;9..144,400;9..144,500;9..144,600;9..144,700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif

    <style>
        :root {
            --site-max: 1280px;
            --site-pad: clamp(24px, 5.5vw, 96px);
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
            --focus: #f0c896;

            --ease: cubic-bezier(.4, 0, .2, 1);
            --ease-out: cubic-bezier(.16, 1, .3, 1);

            --tap: 44px; /* min touch target */
        }

        * { box-sizing: border-box; }
        *:focus { outline: none; }
        *:focus-visible {
            outline: 2px solid var(--focus);
            outline-offset: 3px;
            border-radius: 6px;
        }

        html { scroll-behavior: smooth; }
        @media (prefers-reduced-motion: reduce) {
            html { scroll-behavior: auto; }
            *, *::before, *::after {
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
            }
        }

        body.lp {
            margin: 0;
            background: var(--bg-deep);
            color: var(--text);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
            text-rendering: optimizeLegibility;
        }

        .serif { font-family: 'Fraunces', Georgia, serif; font-weight: 400; letter-spacing: -0.02em; }

        a { color: inherit; text-decoration: none; }
        button { font-family: inherit; cursor: pointer; background: none; border: none; color: inherit; }

        /* Skip link — keyboard a11y */
        .skip-link {
            position: absolute; top: -100px; left: 16px; z-index: 200;
            padding: 12px 20px; border-radius: 12px;
            background: var(--amber); color: #1a1a2e; font-weight: 600;
            transition: top .25s var(--ease-out);
        }
        .skip-link:focus { top: 12px; }

        /* Scroll progress */
        .scroll-progress {
            position: fixed; top: 0; left: 0; height: 2px; width: 0;
            background: linear-gradient(90deg, var(--amber), var(--rose));
            z-index: 100; transition: width .1s linear;
            pointer-events: none;
        }

        .site-container { max-width: var(--site-max); margin: 0 auto; padding-inline: var(--site-pad); width: 100%; box-sizing: border-box; }

        .nav {
            position: sticky; top: 0; z-index: 50; width: 100%;
            backdrop-filter: blur(16px) saturate(140%);
            -webkit-backdrop-filter: blur(16px) saturate(140%);
            background: rgba(11, 11, 26, 0.72);
            border-bottom: 1px solid var(--line);
        }
        .nav-inner { display: flex; align-items: center; justify-content: space-between; padding: 14px 0; gap: 12px; }
        .brand { display: inline-flex; align-items: center; gap: 10px; font-weight: 700; letter-spacing: 0.5px; min-height: var(--tap); }
        .brand-mark {
            width: 32px; height: 32px; border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, var(--amber-bright), var(--amber-deep));
            box-shadow: 0 0 24px rgba(214, 164, 114, 0.4);
            position: relative; flex-shrink: 0;
        }
        .brand-mark::after {
            content: ""; position: absolute; inset: 6px; border-radius: 50%;
            background: var(--bg-deep); border: 1px solid var(--amber);
        }
        .brand-name { font-size: 1.1rem; font-family: 'Fraunces', serif; font-weight: 600; }
        .nav-links { display: none; gap: 32px; font-size: 0.92rem; color: var(--text-muted); }
        .nav-links a { padding: 8px 0; position: relative; }
        .nav-links a::after {
            content: ""; position: absolute; left: 0; right: 0; bottom: 2px; height: 1px;
            background: var(--amber-bright); transform: scaleX(0); transform-origin: left;
            transition: transform .35s var(--ease-out);
        }
        .nav-links a:hover { color: var(--text); }
        .nav-links a:hover::after { transform: scaleX(1); }
        .nav-cta { display: flex; gap: 10px; align-items: center; flex-wrap: nowrap; }

        .lang-switch { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px;
            border: 1px solid var(--line-strong); border-radius: 999px;
            font-size: 0.8rem; font-weight: 600; letter-spacing: 0.06em;
            color: var(--text-muted); background: rgba(255,255,255,0.02);
            transition: all .25s; min-height: 32px; }
        .lang-switch:hover { border-color: var(--amber); color: var(--text); }
        .lang-globe { color: var(--amber-bright); flex-shrink: 0; }
        .lang-opt { transition: color .2s; padding: 4px 2px; }
        .lang-opt:hover { color: var(--amber-bright); }
        .lang-opt.active { color: var(--amber-bright); }
        .lang-sep { color: var(--text-dim); }

        /* Hamburger button — only mobile */
        .nav-burger {
            display: inline-flex; align-items: center; justify-content: center;
            width: var(--tap); height: var(--tap); border-radius: 12px;
            border: 1px solid var(--line-strong); color: var(--text);
            transition: border-color .2s, background .2s;
        }
        .nav-burger:hover, .nav-burger[aria-expanded="true"] { border-color: var(--amber); background: rgba(214,164,114,.06); }
        .nav-burger svg { transition: transform .35s var(--ease-out); }
        .nav-burger[aria-expanded="true"] svg { transform: rotate(90deg); }

        /* Mobile drawer */
        .mobile-drawer {
            position: fixed; top: 0; right: 0; bottom: 0;
            width: min(360px, 88vw);
            background: linear-gradient(180deg, #14142b, #0b0b1a);
            border-left: 1px solid var(--line-strong);
            transform: translateX(100%);
            transition: transform .42s var(--ease-out);
            z-index: 70; padding: 28px 24px 32px;
            display: flex; flex-direction: column; gap: 6px;
            box-shadow: -30px 0 80px rgba(0,0,0,.4);
            overflow-y: auto;
        }
        .mobile-drawer[data-open="true"] { transform: translateX(0); }
        .mobile-drawer-overlay {
            position: fixed; inset: 0; background: rgba(0,0,0,.5);
            backdrop-filter: blur(4px);
            opacity: 0; pointer-events: none; transition: opacity .35s var(--ease);
            z-index: 60;
        }
        .mobile-drawer-overlay[data-open="true"] { opacity: 1; pointer-events: auto; }
        .drawer-head { display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px; }
        .drawer-close {
            width: var(--tap); height: var(--tap); border-radius: 12px;
            border: 1px solid var(--line-strong); display: inline-flex; align-items: center; justify-content: center;
        }
        .drawer-close:hover { border-color: var(--amber); }
        .drawer-link {
            display: flex; align-items: center; justify-content: space-between;
            padding: 16px 4px; font-family: 'Fraunces', serif; font-size: 1.25rem; font-weight: 500;
            border-bottom: 1px solid var(--line); color: var(--text);
            transition: color .2s, padding-left .25s var(--ease-out);
        }
        .drawer-link:hover { color: var(--amber-bright); padding-left: 8px; }
        .drawer-link .arr { color: var(--text-dim); transition: transform .25s var(--ease-out), color .2s; }
        .drawer-link:hover .arr { transform: translateX(4px); color: var(--amber-bright); }
        .drawer-foot { margin-top: auto; padding-top: 24px; display: flex; flex-direction: column; gap: 10px; }
        .drawer-foot .btn { width: 100%; padding: 14px 22px; }

        @media (min-width: 860px) {
            .nav-links { display: flex; }
            .nav-burger, .mobile-drawer, .mobile-drawer-overlay { display: none !important; }
        }
        @media (max-width: 520px) {
            .hide-xs { display: none; }
            .lang-switch { padding: 5px 10px; font-size: 0.74rem; }
            .brand-name { font-size: 1rem; }
        }

        /* ========= BUTTONS ========= */
        .btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 13px 22px; border-radius: 999px; font-weight: 600; font-size: 0.95rem;
            border: 1px solid transparent; transition: transform .25s var(--ease), background .25s, box-shadow .35s, border-color .25s, color .25s;
            white-space: nowrap; min-height: var(--tap);
            position: relative; overflow: hidden;
        }
        .btn-primary {
            background: var(--amber); color: #1a1a2e;
            box-shadow: 0 8px 24px rgba(214, 164, 114, 0.28), inset 0 1px 0 rgba(255,255,255,.25);
        }
        .btn-primary::before {
            content: ""; position: absolute; inset: 0;
            background: linear-gradient(120deg, transparent 30%, rgba(255,255,255,.4) 50%, transparent 70%);
            transform: translateX(-100%); transition: transform .9s var(--ease-out);
        }
        .btn-primary:hover { background: var(--amber-bright); transform: translateY(-2px);
            box-shadow: 0 12px 32px rgba(214, 164, 114, 0.42); }
        .btn-primary:hover::before { transform: translateX(100%); }
        .btn-primary:active { transform: translateY(0); }
        .btn-ghost { background: transparent; color: var(--text); border-color: var(--line-strong); }
        .btn-ghost:hover { border-color: var(--amber); color: var(--amber-bright); }
        .btn-sm { padding: 10px 16px; font-size: 0.85rem; min-height: 38px; }
        .btn .arrow { transition: transform .25s var(--ease-out); }
        .btn:hover .arrow { transform: translateX(3px); }

        /* ========= HERO ========= */
        .hero { position: relative; padding: 88px 0 80px; overflow: hidden; width: 100%; }
        @media (max-width: 720px) { .hero { padding-top: 56px; padding-bottom: 64px; } }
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

        .hero-grid { display: grid; gap: 48px; align-items: center; position: relative; z-index: 1; }
        @media (min-width: 960px) { .hero-grid { grid-template-columns: 1fr 1fr; gap: clamp(40px, 5vw, 80px); } }

        .eyebrow { display: inline-flex; align-items: center; gap: 8px;
            padding: 7px 14px; border-radius: 999px; font-size: 0.78rem; letter-spacing: 0.08em;
            text-transform: uppercase; color: var(--amber-bright);
            background: rgba(214, 164, 114, 0.08); border: 1px solid rgba(214, 164, 114, 0.25);
        }
        .eyebrow .dot { width: 6px; height: 6px; border-radius: 50%; background: var(--amber);
            box-shadow: 0 0 8px var(--amber); animation: pulse 2.4s infinite; }
        @keyframes pulse { 0%,100%{opacity:1} 50%{opacity:.45} }

        /* Hero title with staggered word reveal */
        h1.hero-title { font-family: 'Fraunces', serif; font-weight: 400;
            font-size: clamp(2.2rem, 5.4vw, 4.4rem); line-height: 1.05; letter-spacing: -0.025em;
            margin: 22px 0 20px; }
        .hero-title .word {
            display: inline-block;
            opacity: 0; transform: translateY(20px);
            animation: rise-word .9s var(--ease-out) forwards;
        }
        @keyframes rise-word { to { opacity: 1; transform: none; } }
        .hero-title em { font-style: italic; font-weight: 500;
            background: linear-gradient(120deg, var(--amber-bright), var(--rose));
            -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent; }

        .hero-lead { color: var(--text-muted); font-size: clamp(1rem, 1.5vw, 1.12rem); max-width: 540px; margin: 0 0 28px;
            opacity: 0; animation: rise-word .9s var(--ease-out) .55s forwards; }

        .hero-actions { display: flex; gap: 12px; flex-wrap: wrap; margin-bottom: 14px;
            opacity: 0; animation: rise-word .9s var(--ease-out) .7s forwards; }
        @media (max-width: 480px) { .hero-actions .btn { width: 100%; } }

        .hero-hint { font-size: 0.85rem; color: var(--text-dim); margin-bottom: 32px; max-width: 520px;
            opacity: 0; animation: rise-word .9s var(--ease-out) .85s forwards; }

        .hero-meta { display: grid; gap: 20px; padding-top: 28px;
            grid-template-columns: repeat(3, 1fr);
            border-top: 1px solid var(--line); color: var(--text-muted); font-size: 0.85rem;
            opacity: 0; animation: rise-word .9s var(--ease-out) 1s forwards; }
        @media (max-width: 480px) { .hero-meta { grid-template-columns: 1fr; gap: 14px; } }
        .hero-meta strong { display: block; font-family: 'Fraunces', serif;
            font-size: 1.5rem; color: var(--text); margin-bottom: 4px; font-weight: 600; line-height: 1; }

        /* Hero visual — chat preview */
        .hero-visual { position: relative; min-height: 460px;
            opacity: 0; animation: rise-word 1.1s var(--ease-out) .4s forwards; }
        @media (max-width: 720px) { .hero-visual { min-height: 0; margin-top: 8px; } }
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
            width: 100%; max-width: 580px; margin-left: auto;
        }
        .chat-head { display: flex; align-items: center; gap: 12px; padding-bottom: 16px;
            border-bottom: 1px solid var(--line); margin-bottom: 18px; }
        .chat-avatar { width: 44px; height: 44px; border-radius: 50%;
            background: linear-gradient(135deg, #c9956c, #6b5d8c);
            display: flex; align-items: center; justify-content: center;
            font-family: 'Fraunces', serif; font-weight: 600; color: #fff; font-size: 1.1rem;
            border: 2px solid rgba(214, 164, 114, 0.4); flex-shrink: 0; }
        .chat-head h4 { margin: 0; font-size: 1rem; font-family: 'Fraunces', serif; font-weight: 500; }
        .chat-head p { margin: 2px 0 0; font-size: 0.78rem; color: var(--text-muted); }
        .live { margin-left: auto; display: flex; align-items: center; gap: 6px;
            font-size: 0.72rem; color: var(--teal); white-space: nowrap; }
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
        .b1 { animation-delay: 1.2s; }
        .b2 { animation-delay: 1.9s; }
        .b3 { animation-delay: 2.6s; }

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
            display: flex; align-items: center; gap: 8px; z-index: 2; }
        .floating-tag.t1 { top: 30px; left: -20px; color: var(--rose); animation: float 6s ease-in-out infinite; }
        .floating-tag.t2 { bottom: 60px; right: -10px; color: var(--teal); animation: float 7s ease-in-out infinite reverse; }
        @keyframes float { 0%,100%{transform:translateY(0)} 50%{transform:translateY(-12px)} }
        @media (max-width: 480px) {
            .floating-tag.t1 { left: 0; top: 12px; }
            .floating-tag.t2 { right: 0; bottom: 24px; }
        }

        /* ========= TRUST ========= */
        .trust { padding: 48px 0 36px; border-top: 1px solid var(--line); border-bottom: 1px solid var(--line); width: 100%; }
        .trust-label { text-align: center; color: var(--text-dim); font-size: 0.78rem;
            letter-spacing: 0.18em; text-transform: uppercase; margin-bottom: 28px; font-family: 'Fraunces', serif; }
        .trust-row { display: flex; flex-wrap: wrap; gap: 14px 36px; justify-content: center; align-items: center;
            color: var(--text-muted); font-size: 0.95rem; }
        .trust-item { display: inline-flex; align-items: center; gap: 10px; }
        .trust-item svg { color: var(--amber-bright); flex-shrink: 0; }
        .trust-sep { color: var(--text-dim); opacity: 0.5; }
        @media (max-width: 720px) { .trust-sep { display: none; } }

        /* ========= SECTION ========= */
        section.s { padding: 100px 0; position: relative; width: 100%; }
        @media (max-width: 720px) { section.s { padding: 72px 0; } }
        .section-head { text-align: center; max-width: 720px; margin: 0 auto 56px; }
        .section-eyebrow { display: inline-block; padding: 6px 14px; border-radius: 999px;
            font-size: 0.74rem; letter-spacing: 0.12em; text-transform: uppercase;
            color: var(--amber-bright); border: 1px solid rgba(214, 164, 114, 0.3);
            background: rgba(214, 164, 114, 0.06); margin-bottom: 18px; }
        h2.section-title { font-family: 'Fraunces', serif; font-weight: 400;
            font-size: clamp(1.85rem, 4vw, 3rem); line-height: 1.1; letter-spacing: -0.02em; margin: 0 0 16px; }
        .section-sub { color: var(--text-muted); font-size: clamp(0.98rem, 1.3vw, 1.08rem); }

        /* ========= FEATURES ========= */
        .features { display: grid; gap: 18px;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); }
        .feature {
            position: relative; padding: 30px 26px; border-radius: 20px;
            background: linear-gradient(180deg, rgba(28, 28, 58, 0.6), rgba(20, 20, 43, 0.4));
            border: 1px solid var(--line); transition: transform .35s var(--ease-out), border-color .35s, box-shadow .35s;
            overflow: hidden;
        }
        .feature::before { content: ""; position: absolute; inset: 0;
            background: radial-gradient(circle at 0% 0%, rgba(214,164,114,0.12), transparent 50%);
            opacity: 0; transition: opacity .35s; pointer-events: none; }
        .feature:hover { transform: translateY(-6px); border-color: rgba(214, 164, 114, 0.35);
            box-shadow: 0 20px 50px rgba(0,0,0,.3); }
        .feature:hover::before { opacity: 1; }
        .feature .ico { width: 48px; height: 48px; border-radius: 12px;
            background: linear-gradient(135deg, rgba(214,164,114,0.2), rgba(214,164,114,0.05));
            border: 1px solid rgba(214, 164, 114, 0.3); display: flex; align-items: center; justify-content: center;
            color: var(--amber-bright); margin-bottom: 20px; position: relative; z-index: 1;
            transition: transform .4s var(--ease-out); }
        .feature:hover .ico { transform: rotate(-4deg) scale(1.06); }
        .feature h3 { margin: 0 0 10px; font-family: 'Fraunces', serif; font-size: 1.3rem;
            font-weight: 500; position: relative; z-index: 1; }
        .feature p { margin: 0; color: var(--text-muted); font-size: 0.95rem; position: relative; z-index: 1; }
        .feature .tag { display: inline-block; margin-top: 16px; font-size: 0.74rem;
            color: var(--amber-bright); letter-spacing: 0.08em; text-transform: uppercase;
            position: relative; z-index: 1; }

        /* ========= STEPS ========= */
        .steps-section { background: linear-gradient(180deg, transparent, rgba(28, 28, 58, 0.4), transparent); }
        .steps { display: grid; gap: 22px; counter-reset: step;
            grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); }
        .step { position: relative; padding: 30px 24px 26px; border-radius: 18px;
            background: rgba(20, 20, 43, 0.6); border: 1px solid var(--line);
            transition: border-color .3s, transform .35s var(--ease-out); }
        .step:hover { border-color: rgba(214, 164, 114, 0.3); transform: translateY(-3px); }
        .step::before { counter-increment: step; content: counter(step, decimal-leading-zero);
            font-family: 'Fraunces', serif; font-size: 3rem; font-weight: 300;
            background: linear-gradient(180deg, var(--amber-bright), transparent);
            -webkit-background-clip: text; background-clip: text; -webkit-text-fill-color: transparent;
            line-height: 1; display: block; margin-bottom: 14px; }
        .step h3 { margin: 0 0 8px; font-family: 'Fraunces', serif; font-size: 1.2rem; font-weight: 500; }
        .step p { margin: 0 0 14px; color: var(--text-muted); font-size: 0.92rem; }
        .step-meta { display: inline-flex; align-items: center; gap: 6px;
            font-size: 0.72rem; letter-spacing: 0.06em; text-transform: uppercase;
            color: var(--amber-bright); padding: 4px 10px; border-radius: 999px;
            background: rgba(214, 164, 114, 0.08); border: 1px solid rgba(214, 164, 114, 0.2); }

        /* ========= USE CASES ========= */
        .cases { display: grid; gap: 22px;
            grid-template-columns: repeat(auto-fit, minmax(290px, 1fr)); }
        .case { position: relative; padding: 32px 28px; border-radius: 20px;
            background: linear-gradient(160deg, rgba(28, 28, 58, 0.85), rgba(20, 20, 43, 0.6));
            border: 1px solid var(--line); overflow: hidden;
            transition: transform .35s var(--ease-out), border-color .3s; }
        .case:hover { transform: translateY(-4px); border-color: rgba(214, 164, 114, 0.3); }
        .case-glow { position: absolute; top: -60px; right: -60px; width: 180px; height: 180px;
            border-radius: 50%; filter: blur(50px); opacity: 0.45; pointer-events: none; }
        .case h3 { font-family: 'Fraunces', serif; font-weight: 500; font-size: 1.3rem;
            margin: 0 0 12px; position: relative; }
        .case .quote { font-style: italic; color: var(--text-muted); margin: 0 0 20px;
            line-height: 1.65; position: relative; }
        .case .who { display: flex; align-items: center; gap: 12px; padding-top: 18px;
            border-top: 1px solid var(--line); position: relative; }
        .case .who .av { width: 40px; height: 40px; border-radius: 50%;
            background: linear-gradient(135deg, var(--amber), var(--indigo));
            display: flex; align-items: center; justify-content: center;
            font-family: 'Fraunces', serif; font-weight: 600; color: #fff; flex-shrink: 0; }
        .case .who span { display: block; }
        .case .who .name { font-weight: 600; font-size: 0.92rem; }
        .case .who .rel { font-size: 0.8rem; color: var(--text-dim); }

        /* ========= PROMISE ========= */
        .promise-grid { display: grid; gap: 20px; align-items: stretch;
            grid-template-columns: 1fr; }
        @media (min-width: 800px) { .promise-grid { grid-template-columns: repeat(3, 1fr); } }
        .promise-card { padding: 34px 30px; border-radius: 22px; position: relative;
            background: linear-gradient(180deg, rgba(28, 28, 58, 0.7), rgba(20, 20, 43, 0.5));
            border: 1px solid var(--line); transition: all .35s var(--ease-out); }
        .promise-card:hover { transform: translateY(-4px); border-color: rgba(214, 164, 114, 0.35); }
        .promise-ico { width: 52px; height: 52px; border-radius: 14px;
            background: linear-gradient(135deg, rgba(214,164,114,0.18), rgba(214,164,114,0.04));
            border: 1px solid rgba(214, 164, 114, 0.28);
            display: flex; align-items: center; justify-content: center;
            color: var(--amber-bright); margin-bottom: 22px; }
        .promise-card h3 { font-family: 'Fraunces', serif; font-weight: 500;
            font-size: 1.3rem; margin: 0 0 12px; letter-spacing: -0.01em; }
        .promise-card p { color: var(--text-muted); font-size: 0.97rem;
            line-height: 1.7; margin: 0; }

        .promise-stats { display: grid; gap: 14px; margin-top: 28px;
            grid-template-columns: 1fr; }
        @media (min-width: 720px) { .promise-stats { grid-template-columns: repeat(3, 1fr); } }
        .stat-tile { padding: 24px 26px; border-radius: 16px;
            background: linear-gradient(135deg, rgba(214, 164, 114, 0.08), rgba(75, 79, 140, 0.06));
            border: 1px solid var(--line); text-align: center; }
        .stat-tile .num { font-family: 'Fraunces', serif; font-size: 1.6rem; font-weight: 500;
            color: var(--amber-bright); line-height: 1.1; margin-bottom: 6px; letter-spacing: -0.01em; }
        .stat-tile .lab { color: var(--text-muted); font-size: 0.88rem; line-height: 1.5; }

        /* ========= ETHICS ========= */
        .ethics-section { padding: 80px 0; }
        @media (max-width: 720px) { .ethics-section { padding: 56px 0; } }
        .ethics-card { padding: 40px; border-radius: 24px;
            background: linear-gradient(135deg, rgba(214, 164, 114, 0.06), rgba(75, 79, 140, 0.10));
            border: 1px solid rgba(214, 164, 114, 0.2);
            display: grid; gap: 28px; align-items: center; }
        @media (min-width: 800px) { .ethics-card { grid-template-columns: auto 1fr; padding: 48px; gap: 36px; } }
        @media (max-width: 480px) { .ethics-card { padding: 28px 22px; } }
        .ethics-icon { width: 88px; height: 88px; border-radius: 24px;
            background: linear-gradient(135deg, var(--amber), var(--amber-deep));
            display: flex; align-items: center; justify-content: center;
            box-shadow: 0 12px 40px rgba(214, 164, 114, 0.35); flex-shrink: 0; }
        .ethics-card h3 { font-family: 'Fraunces', serif; font-weight: 500;
            font-size: clamp(1.5rem, 3vw, 1.8rem); margin: 0 0 10px; line-height: 1.2; }
        .ethics-card p { color: var(--text-muted); margin: 0 0 18px; font-size: 1rem; }
        .ethics-points { display: grid; gap: 8px; grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            margin: 0; padding: 0; list-style: none; }
        .ethics-points li { display: flex; align-items: center; gap: 8px; font-size: 0.9rem; color: var(--text); }
        .ethics-points li::before { content: "✓"; color: var(--amber-bright); font-weight: 700; }

        /* ========= PRICING ========= */
        .pricing-meta { text-align: center; color: var(--text-dim); font-size: 0.85rem;
            letter-spacing: 0.06em; margin-top: -32px; margin-bottom: 36px; }
        .price-grid { display: grid; gap: 22px;
            grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); margin-top: 12px; }
        .price-card { position: relative; padding: 36px 28px; border-radius: 22px;
            background: linear-gradient(180deg, rgba(28, 28, 58, 0.7), rgba(20, 20, 43, 0.4));
            border: 1px solid var(--line); transition: transform .3s var(--ease-out), border-color .3s, box-shadow .35s;
            display: flex; flex-direction: column; }
        .price-card.featured { border-color: rgba(214, 164, 114, 0.5);
            background: linear-gradient(180deg, rgba(214, 164, 114, 0.08), rgba(20, 20, 43, 0.6));
            box-shadow: 0 24px 60px rgba(0,0,0,0.4), 0 0 0 1px rgba(214, 164, 114, 0.15);
            transform: translateY(-4px); }
        .price-card:hover { transform: translateY(-6px); border-color: var(--amber); }
        .price-card.featured:hover { transform: translateY(-10px); }
        .price-tag { position: absolute; top: -12px; right: 24px; padding: 4px 12px;
            background: var(--amber); color: #1a1a2e; font-size: 0.74rem; font-weight: 700;
            letter-spacing: 0.08em; text-transform: uppercase; border-radius: 999px;
            box-shadow: 0 4px 12px rgba(214,164,114,.4); }
        .price-card h3 { font-family: 'Fraunces', serif; font-weight: 500; font-size: 1.4rem; margin: 0 0 8px; }
        .price-card .desc { color: var(--text-dim); font-size: 0.88rem; min-height: 40px; margin-bottom: 18px; }
        .price-card .amt { font-family: 'Fraunces', serif; font-size: 2.4rem; font-weight: 500;
            color: var(--text); line-height: 1; }
        .price-card .amt small { font-size: 0.9rem; color: var(--text-muted); font-weight: 400;
            font-family: 'Inter', sans-serif; margin-left: 4px; }
        .price-card ul { list-style: none; padding: 0; margin: 22px 0; flex: 1; }
        .price-card li { padding: 9px 0; font-size: 0.92rem; color: var(--text-muted);
            border-bottom: 1px dashed var(--line); display: flex; align-items: flex-start; gap: 10px; }
        .price-card li:last-child { border-bottom: none; }
        .price-card li::before { content: "✓"; color: var(--amber-bright); font-weight: 700; flex-shrink: 0; line-height: 1.5; }
        .price-cta-hint { text-align: center; margin-top: 12px; font-size: 0.78rem; color: var(--text-dim); }

        /* ========= FAQ ========= */
        .faq-list { max-width: 760px; margin: 0 auto; }
        .faq-item { border-bottom: 1px solid var(--line); padding: 4px 0; }
        .faq-q { display: flex; justify-content: space-between; align-items: center;
            cursor: pointer; font-family: 'Fraunces', serif; font-size: clamp(1.02rem, 2vw, 1.15rem); font-weight: 500;
            list-style: none; gap: 16px; padding: 22px 0; min-height: var(--tap);
            transition: color .25s; }
        .faq-q:hover { color: var(--amber-bright); }
        .faq-q::-webkit-details-marker { display: none; }
        .faq-q .plus { color: var(--amber-bright); transition: transform .35s var(--ease-out); flex-shrink: 0; font-size: 1.4rem; line-height: 1; }
        details[open] .plus { transform: rotate(45deg); }
        .faq-a { padding: 0 0 22px; color: var(--text-muted); font-size: 0.98rem; line-height: 1.7;
            max-width: 90%; }
        details[open] .faq-a {
            animation: faq-in .4s var(--ease-out);
        }
        @keyframes faq-in {
            from { opacity: 0; transform: translateY(-6px); }
            to { opacity: 1; transform: none; }
        }
        .faq-more { text-align: center; margin-top: 36px; color: var(--text-muted); font-size: 0.95rem; }
        .faq-more a { color: var(--amber-bright); border-bottom: 1px solid rgba(232, 184, 134, 0.4);
            padding-bottom: 1px; transition: border-color .2s; }
        .faq-more a:hover { border-color: var(--amber-bright); }

        /* ========= CTA ========= */
        .cta-final { padding: 100px 0; text-align: center; }
        @media (max-width: 720px) { .cta-final { padding: 72px 0; } }
        .cta-card { position: relative; padding: 72px 0; border-radius: 28px; width: 100%;
            background: linear-gradient(135deg, #1c1c3a 0%, #2a1d3d 50%, #1a2540 100%);
            border: 1px solid rgba(214, 164, 114, 0.25);
            overflow: hidden;
            box-shadow: 0 40px 100px rgba(0,0,0,0.5); }
        @media (max-width: 520px) { .cta-card { padding: 56px 0; } }
        .cta-card::before { content: ""; position: absolute; inset: 0;
            background: radial-gradient(ellipse 50% 80% at 50% 0%, rgba(214, 164, 114, 0.25), transparent 70%);
            pointer-events: none; }
        .cta-card h2 { font-family: 'Fraunces', serif; font-weight: 400;
            font-size: clamp(1.9rem, 4.5vw, 3.4rem); line-height: 1.1; margin: 0 0 16px;
            position: relative; }
        .cta-card h2 em { font-style: italic; color: var(--amber-bright); }
        .cta-card p { color: var(--text-muted); font-size: 1.05rem; max-width: 540px; margin: 0 auto 32px;
            position: relative; }
        .cta-card .btns { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;
            position: relative; }
        @media (max-width: 480px) { .cta-card .btns .btn { width: 100%; } }

        /* ========= FOOTER ========= */
        footer.lp-footer { border-top: 1px solid var(--line); padding: 56px 0 28px; color: var(--text-muted); width: 100%; }
        .foot-grid { display: grid; gap: 32px; margin-bottom: 36px;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); }
        .foot-brand p { margin: 14px 0 0; font-size: 0.9rem; max-width: 280px; }
        .foot-col h5 { font-family: 'Fraunces', serif; font-weight: 500; color: var(--text);
            font-size: 1rem; margin: 0 0 14px; }
        .foot-col a { display: block; padding: 6px 0; font-size: 0.9rem; transition: color .2s, padding-left .25s var(--ease-out); }
        .foot-col a:hover { color: var(--amber-bright); padding-left: 4px; }
        .foot-bottom { padding-top: 26px; border-top: 1px solid var(--line);
            display: flex; justify-content: space-between; flex-wrap: wrap; gap: 14px;
            font-size: 0.85rem; color: var(--text-dim); }

        /* fade-in on scroll */
        @media (prefers-reduced-motion: no-preference) {
            .fade-up { opacity: 0; transform: translateY(20px); transition: opacity .8s var(--ease-out), transform .8s var(--ease-out); }
            .fade-up.in { opacity: 1; transform: none; }
        }

        /* Lock body when drawer is open */
        body.drawer-open { overflow: hidden; }

        /* sr-only */
        .sr-only {
            position: absolute; width: 1px; height: 1px; padding: 0;
            margin: -1px; overflow: hidden; clip: rect(0,0,0,0);
            white-space: nowrap; border: 0;
        }
    </style>
</head>
<body class="lp">

    {{-- ========== SKIP LINK ========== --}}
    <a href="#main" class="skip-link">{{ __('landing.nav_skip') }}</a>

    {{-- ========== SCROLL PROGRESS ========== --}}
    <div class="scroll-progress" id="scrollProgress" aria-hidden="true"></div>

    {{-- ============ NAV ============ --}}
    <header class="nav">
        <div class="site-container nav-inner">
            <a href="#" class="brand" aria-label="Voicra — home">
                <span class="brand-mark" aria-hidden="true"></span>
                <span class="brand-name">Voicra</span>
            </a>
            <nav class="nav-links" aria-label="Primary">
                <a href="#features">{{ __('landing.nav_features') }}</a>
                <a href="#how">{{ __('landing.nav_how') }}</a>
                <a href="#stories">{{ __('landing.nav_stories') }}</a>
                <a href="#pricing">{{ __('landing.nav_pricing') }}</a>
                <a href="#ethics">{{ __('landing.nav_ethics') }}</a>
            </nav>
            <div class="nav-cta">
                <div class="lang-switch" role="group" aria-label="{{ __('landing.lang_label') }}">
                    <svg class="lang-globe" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                    <a href="{{ route('locale.switch', 'en') }}" class="lang-opt {{ app()->getLocale() === 'en' ? 'active' : '' }}" aria-label="{{ __('landing.lang_english') }}" {{ app()->getLocale() === 'en' ? 'aria-current=true' : '' }}>EN</a>
                    <span class="lang-sep" aria-hidden="true">·</span>
                    <a href="{{ route('locale.switch', 'uz') }}" class="lang-opt {{ app()->getLocale() === 'uz' ? 'active' : '' }}" aria-label="{{ __('landing.lang_uzbek') }}" {{ app()->getLocale() === 'uz' ? 'aria-current=true' : '' }}>UZ</a>
                </div>
                @auth
                    <a href="{{ url('/dashboard') }}" class="btn btn-primary btn-sm hide-xs">{{ __('landing.nav_dashboard') }}</a>
                @else
                    <a href="{{ route('login') }}" class="btn btn-ghost btn-sm hide-xs">{{ __('landing.nav_login') }}</a>
                    <a href="{{ route('register') }}" class="btn btn-primary btn-sm hide-xs">{{ __('landing.nav_get_started') }}</a>
                @endauth

                {{-- Hamburger (mobile only) --}}
                <button class="nav-burger" id="burger" aria-label="{{ __('landing.nav_menu_open') }}" aria-expanded="false" aria-controls="mobileDrawer">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <line x1="4" y1="7" x2="20" y2="7"/>
                        <line x1="4" y1="12" x2="20" y2="12"/>
                        <line x1="4" y1="17" x2="14" y2="17"/>
                    </svg>
                </button>
            </div>
        </div>
    </header>

    {{-- ============ MOBILE DRAWER ============ --}}
    <div class="mobile-drawer-overlay" id="drawerOverlay" data-open="false" aria-hidden="true"></div>
    <aside class="mobile-drawer" id="mobileDrawer" data-open="false" aria-label="Mobile navigation" aria-hidden="true">
        <div class="drawer-head">
            <span class="brand">
                <span class="brand-mark" aria-hidden="true"></span>
                <span class="brand-name">Voicra</span>
            </span>
            <button class="drawer-close" id="drawerClose" aria-label="{{ __('landing.nav_menu_close') }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <line x1="6" y1="6" x2="18" y2="18"/><line x1="18" y1="6" x2="6" y2="18"/>
                </svg>
            </button>
        </div>

        @php
            $drawerLinks = [
                ['#features', __('landing.nav_features')],
                ['#how', __('landing.nav_how')],
                ['#stories', __('landing.nav_stories')],
                ['#pricing', __('landing.nav_pricing')],
                ['#ethics', __('landing.nav_ethics')],
            ];
        @endphp
        @foreach ($drawerLinks as [$href, $label])
            <a href="{{ $href }}" class="drawer-link" data-drawer-link>
                <span>{{ $label }}</span>
                <svg class="arr" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
            </a>
        @endforeach

        <div class="drawer-foot">
            @auth
                <a href="{{ url('/dashboard') }}" class="btn btn-primary">{{ __('landing.nav_dashboard') }}</a>
            @else
                <a href="{{ route('register') }}" class="btn btn-primary">{{ __('landing.nav_get_started') }}</a>
                <a href="{{ route('login') }}" class="btn btn-ghost">{{ __('landing.nav_login') }}</a>
            @endauth
        </div>
    </aside>

    <main id="main">

    {{-- ============ HERO ============ --}}
    <section class="hero">
        <div class="stars" aria-hidden="true">
            <span style="top:12%; left:8%"></span>
            <span style="top:24%; left:88%; animation-delay:.6s"></span>
            <span style="top:60%; left:18%; animation-delay:1.2s"></span>
            <span style="top:78%; left:72%; animation-delay:1.8s"></span>
            <span style="top:42%; left:48%; animation-delay:2.4s"></span>
            <span style="top:8%; left:60%; animation-delay:3s"></span>
        </div>
        <div class="site-container hero-grid">
            <div>
                <span class="eyebrow"><span class="dot" aria-hidden="true"></span> {{ __('landing.hero_eyebrow') }}</span>
                @php
                    $titleParts = [
                        ['text' => __('landing.hero_title_1'), 'em' => false],
                        ['text' => __('landing.hero_title_em'), 'em' => true],
                        ['text' => __('landing.hero_title_2'), 'em' => false],
                    ];
                    $delay = 0;
                @endphp
                <h1 class="hero-title serif">
                    @foreach ($titleParts as $p)
                        @foreach (explode(' ', trim($p['text'])) as $w)
                            @php $delay += 70; @endphp
                            <span class="word" style="animation-delay: {{ $delay }}ms">@if ($p['em'])<em>{{ $w }}</em>@else{{ $w }}@endif</span>{{ ' ' }}
                        @endforeach
                    @endforeach
                </h1>
                <p class="hero-lead">{{ __('landing.hero_lead') }}</p>
                <div class="hero-actions">
                    <a href="{{ route('register') }}" class="btn btn-primary">
                        {{ __('landing.hero_cta_primary') }}
                        <svg class="arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                    </a>
                    <a href="#how" class="btn btn-ghost">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><polygon points="5 3 19 12 5 21 5 3"/></svg>
                        {{ __('landing.hero_cta_secondary') }}
                    </a>
                </div>
                <p class="hero-hint">{{ __('landing.hero_cta_hint') }}</p>
                <div class="hero-meta">
                    <div><strong>{{ __('landing.hero_meta_1_strong') }}</strong> {{ __('landing.hero_meta_1') }}</div>
                    <div><strong>{{ __('landing.hero_meta_2_strong') }}</strong> {{ __('landing.hero_meta_2') }}</div>
                    <div><strong>{{ __('landing.hero_meta_3_strong') }}</strong> {{ __('landing.hero_meta_3') }}</div>
                </div>
            </div>

            <div class="hero-visual">
                <div class="orb" aria-hidden="true"></div>
                <span class="floating-tag t1" aria-hidden="true">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C8 2 5 5 5 9c0 4 3 7 7 11 4-4 7-7 7-11 0-4-3-7-7-7z"/></svg>
                    {{ __('landing.hero_tag_family') }}
                </span>
                <span class="floating-tag t2" aria-hidden="true">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/></svg>
                    {{ __('landing.hero_tag_voice') }}
                </span>

                <div class="chat-card" role="img" aria-label="Example conversation with a remembered father persona">
                    <div class="chat-head">
                        <div class="chat-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::substr(__('landing.hero_chat_name'), 0, 1) }}</div>
                        <div>
                            <h4>{{ __('landing.hero_chat_name') }}</h4>
                            <p>{{ __('landing.hero_chat_relation') }}</p>
                        </div>
                        <span class="live"><span class="sr-only">Status: </span>{{ __('landing.hero_chat_listening') }}</span>
                    </div>

                    <div class="bubble them b1">{{ __('landing.hero_chat_msg_1') }}</div>
                    <div class="bubble me b2">{{ __('landing.hero_chat_msg_2') }}</div>
                    <div class="bubble them b3">{{ __('landing.hero_chat_msg_3') }}</div>

                    <div class="voice-wave" aria-label="{{ __('landing.hero_chat_voice_label') }}">
                        <span class="icon" aria-hidden="true">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/></svg>
                        </span>
                        <div class="bars" aria-hidden="true">
                            <span></span><span></span><span></span><span></span>
                            <span></span><span></span><span></span><span></span>
                        </div>
                        <span class="time">0:14</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ TRUST ============ --}}
    <section class="trust" aria-label="Voicra principles">
        <div class="site-container">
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
        <div class="site-container">
            <div class="section-head">
                <span class="section-eyebrow">{{ __('landing.features_eyebrow') }}</span>
                <h2 class="section-title">{{ __('landing.features_title') }}</h2>
                <p class="section-sub">{{ __('landing.features_sub') }}</p>
            </div>

            <div class="features">
                <article class="feature">
                    <div class="ico" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M9.5 2A2.5 2.5 0 0 1 12 4.5v15a2.5 2.5 0 0 1-4.96.44 2.5 2.5 0 0 1-2.96-3.08 3 3 0 0 1-.34-5.58 2.5 2.5 0 0 1 1.32-4.24 2.5 2.5 0 0 1 1.98-3A2.5 2.5 0 0 1 9.5 2z"/><path d="M14.5 2A2.5 2.5 0 0 0 12 4.5v15a2.5 2.5 0 0 0 4.96.44 2.5 2.5 0 0 0 2.96-3.08 3 3 0 0 0 .34-5.58 2.5 2.5 0 0 0-1.32-4.24 2.5 2.5 0 0 0-1.98-3A2.5 2.5 0 0 0 14.5 2z"/></svg>
                    </div>
                    <h3>{{ __('landing.feature_1_title') }}</h3>
                    <p>{{ __('landing.feature_1_desc') }}</p>
                    <span class="tag">{{ __('landing.feature_1_tag') }}</span>
                </article>

                <article class="feature">
                    <div class="ico" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/><line x1="8" y1="23" x2="16" y2="23"/></svg>
                    </div>
                    <h3>{{ __('landing.feature_2_title') }}</h3>
                    <p>{{ __('landing.feature_2_desc') }}</p>
                    <span class="tag">{{ __('landing.feature_2_tag') }}</span>
                </article>

                <article class="feature">
                    <div class="ico" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                    </div>
                    <h3>{{ __('landing.feature_3_title') }}</h3>
                    <p>{{ __('landing.feature_3_desc') }}</p>
                    <span class="tag">{{ __('landing.feature_3_tag') }}</span>
                </article>

                <article class="feature">
                    <div class="ico" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                    </div>
                    <h3>{{ __('landing.feature_4_title') }}</h3>
                    <p>{{ __('landing.feature_4_desc') }}</p>
                    <span class="tag">{{ __('landing.feature_4_tag') }}</span>
                </article>

                <article class="feature">
                    <div class="ico" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
                    </div>
                    <h3>{{ __('landing.feature_5_title') }}</h3>
                    <p>{{ __('landing.feature_5_desc') }}</p>
                    <span class="tag">{{ __('landing.feature_5_tag') }}</span>
                </article>

                <article class="feature">
                    <div class="ico" aria-hidden="true">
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
        <div class="site-container">
            <div class="section-head">
                <span class="section-eyebrow">{{ __('landing.how_eyebrow') }}</span>
                <h2 class="section-title">{{ __('landing.how_title') }}</h2>
                <p class="section-sub">{{ __('landing.how_sub') }}</p>
            </div>

            <div class="steps">
                @foreach ([1,2,3,4] as $n)
                    <div class="step">
                        <h3>{{ __('landing.step_'.$n.'_title') }}</h3>
                        <p>{{ __('landing.step_'.$n.'_desc') }}</p>
                        <span class="step-meta">{{ __('landing.step_'.$n.'_meta') }}</span>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ USE CASES / STORIES ============ --}}
    <section class="s" id="stories">
        <div class="site-container">
            <div class="section-head">
                <span class="section-eyebrow">{{ __('landing.stories_eyebrow') }}</span>
                <h2 class="section-title">{{ __('landing.stories_title') }}</h2>
                <p class="section-sub">{{ __('landing.stories_sub') }}</p>
            </div>

            <div class="cases">
                @php
                    $glows = ['var(--amber)', 'var(--rose)', 'var(--teal)'];
                @endphp
                @foreach ([1,2,3] as $i)
                    <article class="case">
                        <span class="case-glow" style="background: {{ $glows[$i-1] }};" aria-hidden="true"></span>
                        <h3>{{ __('landing.story_'.$i.'_title') }}</h3>
                        <p class="quote">{{ __('landing.story_'.$i.'_quote') }}</p>
                        <div class="who">
                            <div class="av" aria-hidden="true">{{ \Illuminate\Support\Str::substr(__('landing.story_'.$i.'_name'), 0, 1) }}</div>
                            <span>
                                <span class="name">{{ __('landing.story_'.$i.'_name') }}</span>
                                <span class="rel">{{ __('landing.story_'.$i.'_rel') }}</span>
                            </span>
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ PROMISE ============ --}}
    <section class="s steps-section">
        <div class="site-container">
            <div class="section-head">
                <span class="section-eyebrow">{{ __('landing.tech_eyebrow') }}</span>
                <h2 class="section-title">{{ __('landing.tech_title') }}</h2>
                <p class="section-sub">{{ __('landing.tech_sub') }}</p>
            </div>

            <div class="promise-grid">
                <article class="promise-card">
                    <div class="promise-ico" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"/><path d="M19 10v2a7 7 0 0 1-14 0v-2"/><line x1="12" y1="19" x2="12" y2="23"/><line x1="8" y1="23" x2="16" y2="23"/></svg>
                    </div>
                    <h3>{{ __('landing.tech_promise_1_title') }}</h3>
                    <p>{{ __('landing.tech_promise_1_body') }}</p>
                </article>

                <article class="promise-card">
                    <div class="promise-ico" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="9" y1="13" x2="15" y2="13"/><line x1="9" y1="17" x2="13" y2="17"/></svg>
                    </div>
                    <h3>{{ __('landing.tech_promise_2_title') }}</h3>
                    <p>{{ __('landing.tech_promise_2_body') }}</p>
                </article>

                <article class="promise-card">
                    <div class="promise-ico" aria-hidden="true">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 21s-7-4.35-7-10a5 5 0 0 1 9-3 5 5 0 0 1 9 3c0 5.65-7 10-7 10z" fill="currentColor" fill-opacity="0.12"/><path d="M12 21s-7-4.35-7-10a5 5 0 0 1 9-3 5 5 0 0 1 9 3c0 5.65-7 10-7 10z"/></svg>
                    </div>
                    <h3>{{ __('landing.tech_promise_3_title') }}</h3>
                    <p>{{ __('landing.tech_promise_3_body') }}</p>
                </article>
            </div>

            <div class="promise-stats">
                @foreach ([1,2,3] as $i)
                    <div class="stat-tile">
                        <div class="num">{{ __('landing.stat_'.$i.'_value') }}</div>
                        <div class="lab">{{ __('landing.stat_'.$i.'_label') }}</div>
                    </div>
                @endforeach
            </div>
        </div>
    </section>

    {{-- ============ ETHICS ============ --}}
    <section class="ethics-section" id="ethics">
        <div class="site-container">
            <div class="ethics-card">
                <div class="ethics-icon" aria-hidden="true">
                    <svg width="44" height="44" viewBox="0 0 24 24" fill="none" stroke="white" stroke-width="1.6"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>
                </div>
                <div>
                    <h3>{{ __('landing.ethics_title') }}</h3>
                    <p>{{ __('landing.ethics_desc') }}</p>
                    <ul class="ethics-points">
                        @foreach ([1,2,3,4,5,6] as $i)
                            <li>{{ __('landing.ethics_p_'.$i) }}</li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </section>

    {{-- ============ PRICING ============ --}}
    <section class="s" id="pricing">
        <div class="site-container">
            <div class="section-head">
                <span class="section-eyebrow">{{ __('landing.pricing_eyebrow') }}</span>
                <h2 class="section-title">{{ __('landing.pricing_title') }}</h2>
                <p class="section-sub">{{ __('landing.pricing_sub') }}</p>
            </div>
            <p class="pricing-meta">{{ __('landing.pricing_billed') }}</p>

            <div class="price-grid">
                <article class="price-card">
                    <h3>{{ __('landing.plan_free_name') }}</h3>
                    <p class="desc">{{ __('landing.plan_free_desc') }}</p>
                    <div class="amt">$0<small>{{ __('landing.per_month') }}</small></div>
                    <ul>
                        @foreach ([1,2,3,4] as $i)<li>{{ __('landing.plan_free_li_'.$i) }}</li>@endforeach
                    </ul>
                    <a href="{{ route('register') }}" class="btn btn-ghost" style="width:100%;">{{ __('landing.plan_free_cta') }}</a>
                    <p class="price-cta-hint">{{ __('landing.plan_free_cta_hint') }}</p>
                </article>

                <article class="price-card featured">
                    <span class="price-tag">{{ __('landing.plan_premium_tag') }}</span>
                    <h3>{{ __('landing.plan_premium_name') }}</h3>
                    <p class="desc">{{ __('landing.plan_premium_desc') }}</p>
                    <div class="amt">$19<small>{{ __('landing.per_month') }}</small></div>
                    <ul>
                        @foreach ([1,2,3,4,5] as $i)<li>{{ __('landing.plan_premium_li_'.$i) }}</li>@endforeach
                    </ul>
                    <a href="{{ route('register') }}" class="btn btn-primary" style="width:100%;">{{ __('landing.plan_premium_cta') }}</a>
                    <p class="price-cta-hint">{{ __('landing.plan_premium_cta_hint') }}</p>
                </article>

                <article class="price-card">
                    <h3>{{ __('landing.plan_legacy_name') }}</h3>
                    <p class="desc">{{ __('landing.plan_legacy_desc') }}</p>
                    <div class="amt">$49<small>{{ __('landing.per_month') }}</small></div>
                    <ul>
                        @foreach ([1,2,3,4,5,6] as $i)<li>{{ __('landing.plan_legacy_li_'.$i) }}</li>@endforeach
                    </ul>
                    <a href="{{ route('register') }}" class="btn btn-ghost" style="width:100%;">{{ __('landing.plan_legacy_cta') }}</a>
                    <p class="price-cta-hint">{{ __('landing.plan_legacy_cta_hint') }}</p>
                </article>
            </div>
        </div>
    </section>

    {{-- ============ FAQ ============ --}}
    <section class="s" style="padding-top: 40px;">
        <div class="site-container">
            <div class="section-head">
                <span class="section-eyebrow">{{ __('landing.faq_eyebrow') }}</span>
                <h2 class="section-title">{{ __('landing.faq_title') }}</h2>
            </div>
            <div class="faq-list">
                @foreach (range(1, 6) as $i)
                    <details class="faq-item">
                        <summary class="faq-q">{{ __('landing.faq_'.$i.'_q') }}<span class="plus" aria-hidden="true">+</span></summary>
                        <div class="faq-a">{{ __('landing.faq_'.$i.'_a') }}</div>
                    </details>
                @endforeach
            </div>
            <p class="faq-more">{{ __('landing.faq_more_label') }} <a href="mailto:hello@voicra.com">{{ __('landing.faq_more_cta') }}</a></p>
        </div>
    </section>

    {{-- ============ FINAL CTA ============ --}}
    <section class="cta-final">
        <div class="site-container">
            <div class="cta-card">
                <h2 class="serif">{{ __('landing.cta_title_1') }} <em>{{ __('landing.cta_title_em') }}</em> {{ __('landing.cta_title_2') }}</h2>
                <p>{{ __('landing.cta_desc') }}</p>
                <div class="btns">
                    <a href="{{ route('register') }}" class="btn btn-primary">
                        {{ __('landing.cta_primary') }}
                        <svg class="arrow" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" aria-hidden="true"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                    </a>
                    <a href="{{ route('ethics') }}" class="btn btn-ghost">{{ __('landing.cta_secondary') }}</a>
                </div>
            </div>
        </div>
    </section>

    </main>

    {{-- ============ FOOTER ============ --}}
    <footer class="lp-footer">
        <div class="site-container">
            <div class="foot-grid">
                <div class="foot-brand">
                    <a href="#" class="brand">
                        <span class="brand-mark" aria-hidden="true"></span>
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
        (function () {
            'use strict';

            // ---------- Reveal-on-scroll ----------
            if ('IntersectionObserver' in window) {
                const io = new IntersectionObserver((entries) => {
                    entries.forEach(e => { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
                }, { threshold: 0.12 });
                document.querySelectorAll('.feature, .step, .case, .price-card, .stat-tile, .promise-card, .ethics-card, .cta-card, .faq-item').forEach(el => {
                    el.classList.add('fade-up'); io.observe(el);
                });
            }

            // ---------- Scroll progress bar ----------
            const progress = document.getElementById('scrollProgress');
            if (progress) {
                let ticking = false;
                window.addEventListener('scroll', () => {
                    if (!ticking) {
                        requestAnimationFrame(() => {
                            const h = document.documentElement;
                            const pct = (h.scrollTop / (h.scrollHeight - h.clientHeight)) * 100;
                            progress.style.width = pct + '%';
                            ticking = false;
                        });
                        ticking = true;
                    }
                }, { passive: true });
            }

            // ---------- Mobile drawer ----------
            const burger = document.getElementById('burger');
            const drawer = document.getElementById('mobileDrawer');
            const overlay = document.getElementById('drawerOverlay');
            const closeBtn = document.getElementById('drawerClose');
            const drawerLinks = document.querySelectorAll('[data-drawer-link]');
            let lastFocus = null;

            function openDrawer() {
                lastFocus = document.activeElement;
                drawer.dataset.open = 'true';
                overlay.dataset.open = 'true';
                drawer.setAttribute('aria-hidden', 'false');
                burger.setAttribute('aria-expanded', 'true');
                burger.setAttribute('aria-label', @json(__('landing.nav_menu_close')));
                document.body.classList.add('drawer-open');
                // focus first link for keyboard users
                setTimeout(() => { closeBtn && closeBtn.focus(); }, 200);
            }
            function closeDrawer() {
                drawer.dataset.open = 'false';
                overlay.dataset.open = 'false';
                drawer.setAttribute('aria-hidden', 'true');
                burger.setAttribute('aria-expanded', 'false');
                burger.setAttribute('aria-label', @json(__('landing.nav_menu_open')));
                document.body.classList.remove('drawer-open');
                if (lastFocus) lastFocus.focus();
            }
            if (burger && drawer) {
                burger.addEventListener('click', () => {
                    drawer.dataset.open === 'true' ? closeDrawer() : openDrawer();
                });
                closeBtn && closeBtn.addEventListener('click', closeDrawer);
                overlay && overlay.addEventListener('click', closeDrawer);
                drawerLinks.forEach(a => a.addEventListener('click', closeDrawer));
                document.addEventListener('keydown', (e) => {
                    if (e.key === 'Escape' && drawer.dataset.open === 'true') closeDrawer();
                });
            }
        })();
    </script>
</body>
</html>
