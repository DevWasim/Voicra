@props(['title' => 'Voicra', 'description' => null])

<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="{{ $description ?? __('landing.meta_description') }}">
    <meta name="theme-color" content="#0b0b1a">
    <title>{{ $title }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,300;9..144,400;9..144,500;9..144,600;9..144,700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @endif
    <style>
        :root {
            --bg-deep: #0b0b1a; --bg-night: #14142b; --bg-panel: #1c1c3a;
            --line: rgba(245, 240, 232, 0.08); --line-strong: rgba(245, 240, 232, 0.18);
            --text: #f5f0e8; --text-muted: #a8b0c0; --text-dim: #6b7280;
            --amber: #d6a472; --amber-bright: #e8b886; --amber-deep: #b07e59;
            --rose: #e9aab1; --indigo: #4b4f8c; --teal: #7fc7c0;
        }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; }
        body.shell {
            margin: 0; background: var(--bg-deep); color: var(--text);
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            line-height: 1.6; -webkit-font-smoothing: antialiased;
        }
        a { color: inherit; text-decoration: none; }
        .serif { font-family: 'Fraunces', Georgia, serif; letter-spacing: -0.02em; }
        .lp-wrap { max-width: 1200px; margin: 0 auto; padding: 0 24px; }

        .nav { position: sticky; top: 0; z-index: 50;
            backdrop-filter: blur(16px); -webkit-backdrop-filter: blur(16px);
            background: rgba(11, 11, 26, 0.72); border-bottom: 1px solid var(--line); }
        .nav-inner { display: flex; align-items: center; justify-content: space-between; padding: 16px 0; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 700; }
        .brand-mark { width: 32px; height: 32px; border-radius: 50%;
            background: radial-gradient(circle at 30% 30%, var(--amber-bright), var(--amber-deep));
            box-shadow: 0 0 24px rgba(214, 164, 114, 0.4); position: relative; }
        .brand-mark::after { content: ""; position: absolute; inset: 6px; border-radius: 50%;
            background: var(--bg-deep); border: 1px solid var(--amber); }
        .brand-name { font-size: 1.1rem; font-family: 'Fraunces', serif; font-weight: 600; }
        .nav-links { display: none; gap: 32px; font-size: 0.92rem; color: var(--text-muted); }
        .nav-links a:hover { color: var(--text); }
        .nav-cta { display: flex; gap: 10px; align-items: center; }
        @media (min-width: 860px) { .nav-links { display: flex; } }

        .lang-switch { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px;
            border: 1px solid var(--line-strong); border-radius: 999px;
            font-size: 0.8rem; font-weight: 600; letter-spacing: 0.06em;
            color: var(--text-muted); background: rgba(255,255,255,0.02); transition: all .25s; }
        .lang-switch:hover { border-color: var(--amber); color: var(--text); }
        .lang-globe { color: var(--amber-bright); flex-shrink: 0; }
        .lang-opt { padding: 2px; transition: color .2s; }
        .lang-opt:hover, .lang-opt.active { color: var(--amber-bright); }
        .lang-sep { color: var(--text-dim); }

        .btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px;
            padding: 12px 22px; border-radius: 999px; font-weight: 600; font-size: 0.95rem;
            border: 1px solid transparent; transition: all 0.25s cubic-bezier(.4,0,.2,1);
            white-space: nowrap; font-family: inherit; cursor: pointer; }
        .btn-primary { background: var(--amber); color: #1a1a2e;
            box-shadow: 0 8px 24px rgba(214, 164, 114, 0.28); }
        .btn-primary:hover { background: var(--amber-bright); transform: translateY(-2px); }
        .btn-ghost { background: transparent; color: var(--text); border-color: var(--line-strong); }
        .btn-ghost:hover { border-color: var(--amber); color: var(--amber-bright); }
        .btn-sm { padding: 8px 16px; font-size: 0.85rem; }
        @media (max-width: 520px) { .hide-xs { display: none; } }

        footer.lp-footer { border-top: 1px solid var(--line); padding: 60px 0 32px;
            color: var(--text-muted); margin-top: 80px; }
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

        {{ $extraStyles ?? '' }}
    </style>
</head>
<body class="shell">
    <header class="nav">
        <div class="lp-wrap nav-inner">
            <a href="{{ route('home') }}" class="brand">
                <span class="brand-mark"></span>
                <span class="brand-name">Voicra</span>
            </a>
            <nav class="nav-links">
                <a href="{{ route('home') }}#features">{{ __('landing.nav_features') }}</a>
                <a href="{{ route('home') }}#how">{{ __('landing.nav_how') }}</a>
                <a href="{{ route('pricing') }}">{{ __('landing.nav_pricing') }}</a>
                <a href="{{ route('ethics') }}">{{ __('landing.nav_ethics') }}</a>
            </nav>
            <div class="nav-cta">
                <div class="lang-switch" role="group" aria-label="{{ __('landing.lang_label') }}">
                    <svg class="lang-globe" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                    <a href="{{ route('locale.switch', 'en') }}" class="lang-opt {{ app()->getLocale() === 'en' ? 'active' : '' }}">EN</a>
                    <span class="lang-sep">·</span>
                    <a href="{{ route('locale.switch', 'uz') }}" class="lang-opt {{ app()->getLocale() === 'uz' ? 'active' : '' }}">UZ</a>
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

    {{ $slot }}

    <footer class="lp-footer">
        <div class="lp-wrap">
            <div class="foot-grid">
                <div class="foot-brand">
                    <a href="{{ route('home') }}" class="brand">
                        <span class="brand-mark"></span>
                        <span class="brand-name">Voicra</span>
                    </a>
                    <p>{{ __('landing.footer_brand_desc') }}</p>
                </div>
                <div class="foot-col">
                    <h5>{{ __('landing.foot_product') }}</h5>
                    <a href="{{ route('home') }}#features">{{ __('landing.foot_features') }}</a>
                    <a href="{{ route('home') }}#how">{{ __('landing.foot_how') }}</a>
                    <a href="{{ route('pricing') }}">{{ __('landing.foot_pricing') }}</a>
                    <a href="{{ route('home') }}#stories">{{ __('landing.foot_stories') }}</a>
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
</body>
</html>
