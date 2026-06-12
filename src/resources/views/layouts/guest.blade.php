<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0b0b1a">
    <title>{{ $title ?? 'Voicra' }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300;9..144,400;9..144,500&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    @livewireStyles

    <style>
        :root {
            --bg: #0b0b1a;
            --bg-2: #12122a;
            --glass: rgba(255, 255, 255, 0.04);
            --line: rgba(245, 240, 232, 0.09);
            --line-strong: rgba(245, 240, 232, 0.2);
            --text: #f5f0e8;
            --muted: #a4abc0;
            --dim: #6b7186;
            --amber: #e0a96f;
            --amber-soft: #f0c896;
            --rose: #f0889a;
            --teal: #7fc7c0;
            --ease: cubic-bezier(.16, 1, .3, 1);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        *:focus { outline: none; }
        *:focus-visible { outline: 2px solid var(--amber-soft); outline-offset: 2px; border-radius: 8px; }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: 'Inter', system-ui, sans-serif;
            line-height: 1.6;
            -webkit-font-smoothing: antialiased;
            min-height: 100svh;
        }
        .serif { font-family: 'Fraunces', Georgia, serif; font-weight: 400; letter-spacing: -0.02em; }
        a { color: inherit; text-decoration: none; }
        button { font: inherit; color: inherit; background: none; border: none; cursor: pointer; }

        .auth-shell {
            min-height: 100svh;
            display: grid;
            grid-template-columns: 1.05fr 1fr;
        }

        /* ---------- Left: brand panel ---------- */
        .auth-side {
            position: relative; overflow: hidden;
            display: flex; flex-direction: column; justify-content: space-between;
            padding: clamp(28px, 4vw, 56px);
            background:
                radial-gradient(70% 60% at 20% 15%, rgba(99, 102, 241, 0.18), transparent 70%),
                radial-gradient(60% 60% at 85% 90%, rgba(224, 169, 111, 0.14), transparent 70%),
                linear-gradient(160deg, var(--bg-2), #0d0d20);
            border-right: 1px solid var(--line);
        }
        .auth-side::after {
            content: ''; position: absolute; inset: -30%;
            background: radial-gradient(35% 35% at 60% 45%, rgba(224, 169, 111, 0.08), transparent 70%);
            animation: drift 22s ease-in-out infinite alternate;
            pointer-events: none;
        }
        @keyframes drift {
            from { transform: translate3d(-3%, -2%, 0); }
            to   { transform: translate3d(3%, 3%, 0); }
        }

        .brand { display: flex; align-items: center; gap: 10px; font-weight: 600; font-size: 1.15rem; position: relative; z-index: 1; }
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

        .side-quote { position: relative; z-index: 1; display: grid; gap: 18px; max-width: 40ch; }
        .side-quote h2 { font-size: clamp(1.7rem, 2.6vw, 2.4rem); line-height: 1.2; font-weight: 400; }
        .side-quote h2 em {
            font-style: italic;
            background: linear-gradient(95deg, var(--amber-soft), #e9aab1);
            -webkit-background-clip: text; background-clip: text; color: transparent;
        }
        .side-quote p { color: var(--muted); font-weight: 300; font-size: .95rem; }

        .side-wave { display: flex; align-items: center; gap: 4px; height: 34px; position: relative; z-index: 1; }
        .side-wave i {
            width: 4px; border-radius: 4px;
            background: linear-gradient(180deg, var(--amber-soft), var(--amber));
            opacity: .8; animation: eq 1.2s ease-in-out infinite;
        }
        .side-foot { position: relative; z-index: 1; font-size: .78rem; color: var(--dim); }

        /* ---------- Right: form panel ---------- */
        .auth-main {
            display: flex; flex-direction: column; align-items: center; justify-content: center;
            padding: clamp(24px, 4vw, 56px);
        }
        .auth-card { width: 100%; max-width: 420px; display: grid; gap: 8px; }
        .auth-title { font-size: 2rem; line-height: 1.15; }
        .auth-sub { color: var(--muted); font-weight: 300; font-size: .95rem; margin-bottom: 20px; }

        .auth-form { display: grid; gap: 18px; }
        .field { display: grid; gap: 7px; }
        .field label { font-size: .82rem; font-weight: 600; color: var(--muted); letter-spacing: .02em; }
        .field-row { display: flex; align-items: center; justify-content: space-between; }
        .field-link { font-size: .78rem; color: var(--amber-soft); }
        .field-link:hover { text-decoration: underline; }

        .input-wrap { position: relative; }
        .auth-form input[type="text"],
        .auth-form input[type="email"],
        .auth-form input[type="password"] {
            width: 100%;
            background: var(--glass);
            border: 1px solid var(--line-strong);
            border-radius: 14px;
            padding: 14px 16px;
            color: var(--text);
            font: inherit; font-size: .95rem;
            transition: border-color .3s, box-shadow .3s, background .3s;
        }
        .auth-form input::placeholder { color: var(--dim); }
        .auth-form input:focus {
            border-color: var(--amber);
            box-shadow: 0 0 0 4px rgba(224, 169, 111, 0.14);
            background: rgba(255, 255, 255, 0.06);
            outline: none;
        }
        .eye {
            position: absolute; right: 6px; top: 50%; transform: translateY(-50%);
            width: 38px; height: 38px; display: grid; place-items: center;
            color: var(--dim); border-radius: 10px; transition: color .25s;
        }
        .eye:hover { color: var(--text); }

        .field-error { font-size: .8rem; color: var(--rose); }

        .check { display: flex; align-items: center; gap: 10px; font-size: .86rem; color: var(--muted); cursor: pointer; user-select: none; }
        .check input { width: 16px; height: 16px; accent-color: var(--amber); cursor: pointer; }

        .auth-btn {
            display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            width: 100%; padding: 15px; border-radius: 99px;
            background: linear-gradient(135deg, var(--amber-soft), var(--amber) 60%, #c98e54);
            color: #221306; font-weight: 700; font-size: .98rem;
            box-shadow: 0 8px 30px rgba(224, 169, 111, 0.25);
            transition: transform .3s var(--ease), box-shadow .3s var(--ease), opacity .2s;
            margin-top: 4px;
        }
        .auth-btn:hover { transform: translateY(-2px); box-shadow: 0 14px 40px rgba(224, 169, 111, 0.4); }
        .auth-btn[disabled] { opacity: .6; transform: none; cursor: wait; }

        .auth-alt { text-align: center; font-size: .88rem; color: var(--dim); margin-top: 22px; }
        .auth-alt a { color: var(--amber-soft); font-weight: 600; }
        .auth-alt a:hover { text-decoration: underline; }

        .back-home {
            display: inline-flex; align-items: center; gap: 6px;
            font-size: .82rem; color: var(--dim); margin-top: 30px; transition: color .25s;
        }
        .back-home:hover { color: var(--text); }

        @media (max-width: 860px) {
            .auth-shell { grid-template-columns: 1fr; }
            .auth-side { display: none; }
            .auth-main { min-height: 100svh; }
        }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after {
                animation-duration: .01ms !important;
                animation-iteration-count: 1 !important;
                transition-duration: .01ms !important;
            }
        }
    </style>
</head>
<body>
    <div class="auth-shell">
        <aside class="auth-side" aria-hidden="true">
            <a href="{{ route('home') }}" class="brand">
                <span class="brand-mark"><i></i><i></i><i></i><i></i><i></i></span>
                Voicra
            </a>

            <div class="side-quote">
                <div class="side-wave">
                    @foreach ([40, 75, 55, 100, 65, 85, 45, 90, 60, 70, 50] as $j => $h)
                        <i style="height: {{ $h }}%; animation-delay: {{ $j * 0.09 }}s"></i>
                    @endforeach
                </div>
                <h2 class="serif">Some voices should <em>never fade.</em></h2>
                <p>Thirty seconds of audio. A lifetime of conversations.</p>
            </div>

            <span class="side-foot">Private by design · Encrypted · Yours alone</span>
        </aside>

        <div class="auth-main">
            {{ $slot }}

            <a href="{{ route('home') }}" class="back-home">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
                Back to home
            </a>
        </div>
    </div>

    @livewireScripts
</body>
</html>
