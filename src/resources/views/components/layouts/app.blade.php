<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Voicra — AI Memorial platform. Manage your digital sanctuaries.">
    <title>{{ $title ?? 'Voicra — Dashboard' }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&family=Inter:wght@100..900&family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet">

    @vite(['resources/css/dashboard.css', 'resources/js/app.js'])
    @livewireStyles

    <style>
        /* Ensure SVGs inside nav never blow up */
        .user-navbar svg { width: 18px; height: 18px; flex-shrink: 0; }
        .user-navbar-hamburger svg { width: 20px; height: 20px; }
        .user-navbar-dropdown-item svg { width: 18px; height: 18px; }
        .user-navbar-mobile-link svg { width: 20px; height: 20px; }
    </style>
</head>
<body x-data="{ mobileMenuOpen: false }">

    <!-- Top Navigation Bar -->
    <nav class="user-navbar">
        <div class="user-navbar-inner">
            <!-- Left: Logo -->
            <a href="{{ route('dashboard') }}" class="user-navbar-brand">
                <div class="user-navbar-logo">V</div>
                <span class="user-navbar-logo-text">Voicra</span>
            </a>

            <!-- Center: Desktop Nav Links -->
            <div class="user-navbar-links">
                <a href="{{ route('dashboard') }}" class="user-navbar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
                    Dashboard
                </a>
                <a href="{{ route('onboarding.create') }}" class="user-navbar-link {{ request()->routeIs('onboarding.*') ? 'active' : '' }}">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                    New Memorial
                </a>
            </div>

            <!-- Right: User Menu -->
            <div class="user-navbar-right">
                <div class="user-navbar-user" x-data="{ open: false }">
                    <button @click="open = !open" class="user-navbar-avatar" type="button">
                        {{ substr(auth()->user()->name ?? 'U', 0, 1) }}
                    </button>
                    <div class="user-navbar-dropdown" x-show="open" @click.outside="open = false" x-transition x-cloak>
                        <div class="user-navbar-dropdown-header">
                            <p class="user-navbar-dropdown-name">{{ auth()->user()->name ?? 'User' }}</p>
                            <p class="user-navbar-dropdown-email">{{ auth()->user()->email ?? '' }}</p>
                        </div>
                        <div class="user-navbar-dropdown-sep"></div>
                        <a href="{{ route('dashboard') }}" class="user-navbar-dropdown-item">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
                            My Memorials
                        </a>
                        <div class="user-navbar-dropdown-sep"></div>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="user-navbar-dropdown-item user-navbar-dropdown-logout">
                                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75"/></svg>
                                Sign Out
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Mobile Hamburger -->
                <button class="user-navbar-hamburger" @click="mobileMenuOpen = !mobileMenuOpen" aria-label="Menu">
                    <svg x-show="!mobileMenuOpen" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
                    <svg x-show="mobileMenuOpen" fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
        </div>

        <!-- Mobile Menu -->
        <div class="user-navbar-mobile" x-show="mobileMenuOpen" x-transition @click.outside="mobileMenuOpen = false" x-cloak>
            <a href="{{ route('dashboard') }}" class="user-navbar-mobile-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/></svg>
                Dashboard
            </a>
            <a href="{{ route('onboarding.create') }}" class="user-navbar-mobile-link {{ request()->routeIs('onboarding.*') ? 'active' : '' }}">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                New Memorial
            </a>
            <div class="user-navbar-dropdown-sep" style="margin: 4px 0;"></div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="user-navbar-mobile-link user-navbar-dropdown-logout">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" width="20" height="20"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6a2.25 2.25 0 00-2.25 2.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l-3 3m0 0l3 3m-3-3h12.75"/></svg>
                    Sign Out
                </button>
            </form>
        </div>
    </nav>

    <!-- Main Content -->
    <main class="user-main">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
