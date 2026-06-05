{{-- Voicra Sidebar Navigation — Dark Luxury Editorial --}}
<aside class="voicra-sidebar" x-show="sidebarOpen" x-transition:enter="transition ease-out duration-300" x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0" x-transition:leave="transition ease-in duration-200" x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full" :class="{ 'open': sidebarOpen }" @click.outside.window="if(window.innerWidth < 768) sidebarOpen = false">

    {{-- Logo Area with Flame-Gold Heart --}}
    <a href="{{ route('dashboard') }}" class="voicra-sidebar-logo">
        <svg class="voicra-sidebar-logo-icon" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
            <path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09" fill="url(#logo-gold-left)"/>
            <path d="M12 21.35l1.45-1.32C18.6 15.36 22 12.28 22 8.5 22 5.42 19.58 3 16.5 3c-1.74 0-3.41.81-4.5 2.09" fill="url(#logo-gold-right)"/>
            <defs>
                <linearGradient id="logo-gold-left" x1="2" y1="3" x2="12" y2="21" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#F59E0B"/>
                    <stop offset="1" stop-color="#FBBF24"/>
                </linearGradient>
                <linearGradient id="logo-gold-right" x1="12" y1="3" x2="22" y2="21" gradientUnits="userSpaceOnUse">
                    <stop stop-color="#FBBF24"/>
                    <stop offset="1" stop-color="#F59E0B"/>
                </linearGradient>
            </defs>
        </svg>
        <span class="voicra-sidebar-logo-text">Voicra</span>
    </a>

    {{-- Navigation --}}
    <nav class="voicra-sidebar-nav">
        <a href="{{ route('dashboard') }}" class="voicra-sidebar-nav-item {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25"/>
            </svg>
            Dashboard
        </a>

        <a href="{{ route('dashboard') }}" class="voicra-sidebar-nav-item {{ request()->routeIs('onboarding.*') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z"/>
            </svg>
            Memorials
        </a>

        <a href="#" class="voicra-sidebar-nav-item {{ request()->routeIs('chat') ? 'active' : '' }}">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 01-.825-.242m9.345-8.334a2.126 2.126 0 00-.476-.095 48.64 48.64 0 00-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0011.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155"/>
            </svg>
            Conversations
        </a>

        <a href="#" class="voicra-sidebar-nav-item">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="1.5">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9.594 3.94c.09-.542.56-.94 1.11-.94h2.593c.55 0 1.02.398 1.11.94l.213 1.281c.063.374.313.686.645.87.074.04.147.083.22.127.324.196.72.257 1.075.124l1.217-.456a1.125 1.125 0 011.37.49l1.296 2.247a1.125 1.125 0 01-.26 1.431l-1.003.827c-.293.24-.438.613-.431.992a6.759 6.759 0 010 .255c-.007.378.138.75.43.99l1.005.828c.424.35.534.954.26 1.43l-1.298 2.247a1.125 1.125 0 01-1.369.491l-1.217-.456c-.355-.133-.75-.072-1.076.124a6.57 6.57 0 01-.22.128c-.331.183-.581.495-.644.869l-.213 1.28c-.09.543-.56.941-1.11.941h-2.594c-.55 0-1.02-.398-1.11-.94l-.213-1.281c-.062-.374-.312-.686-.644-.87a6.52 6.52 0 01-.22-.127c-.325-.196-.72-.257-1.076-.124l-1.217.456a1.125 1.125 0 01-1.369-.49l-1.297-2.247a1.125 1.125 0 01.26-1.431l1.004-.827c.292-.24.437-.613.43-.992a6.932 6.932 0 010-.255c.007-.378-.138-.75-.43-.99l-1.004-.828a1.125 1.125 0 01-.26-1.43l1.297-2.247a1.125 1.125 0 011.37-.491l1.216.456c.356.133.751.072 1.076-.124.072-.044.146-.087.22-.128.332-.183.582-.495.644-.869l.214-1.281z"/>
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
            </svg>
            Settings
        </a>
    </nav>

    {{-- Decorative Atmospheric Lantern (subtle SVG overlay) --}}
    <div style="position:absolute;bottom:80px;left:12px;opacity:0.04;pointer-events:none;">
        <svg width="120" height="160" viewBox="0 0 120 160" fill="none" xmlns="http://www.w3.org/2000/svg">
            <ellipse cx="60" cy="60" rx="18" ry="26" fill="#F59E0B"/>
            <rect x="50" y="84" width="20" height="40" rx="4" fill="#F59E0B"/>
            <path d="M42 130 L60 155 L78 130" fill="#F59E0B" opacity="0.5"/>
            <circle cx="60" cy="50" r="8" fill="#FBBF24" opacity="0.6"/>
            <line x1="60" y1="10" x2="60" y2="34" stroke="#F59E0B" stroke-width="2" opacity="0.3"/>
        </svg>
    </div>

    {{-- User Card --}}
    <div class="voicra-sidebar-user">
        <div class="voicra-sidebar-user-card" x-data="{ dropOpen: false }" @click="dropOpen = !dropOpen">
            <div class="voicra-sidebar-user-avatar">
                {{ substr(auth()->user()->name ?? 'U', 0, 1) }}
            </div>
            <div class="voicra-sidebar-user-info">
                <p class="voicra-sidebar-user-name">{{ auth()->user()->name ?? 'User' }}</p>
                <p class="voicra-sidebar-user-plan">Premium Plan</p>
            </div>
            <div class="voicra-sidebar-user-chevron">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5"/>
                </svg>
            </div>
        </div>
    </div>
</aside>
