<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Voicra — AI Memorial platform. Manage your digital sanctuaries.">
    <title>{{ $title ?? 'Voicra — Dashboard' }}</title>

    <!-- Fonts: Plus Jakarta Sans + Inter + Cormorant Garamond -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/css/dashboard.css', 'resources/css/voicra-animations.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body x-data="{ sidebarOpen: window.innerWidth >= 768 }" style="margin:0;padding:0;">

    <div style="display:flex;height:100vh;overflow:hidden;background:#0D0D1A;">

        {{-- Sidebar --}}
        @include('layouts.sidebar')

        {{-- Mobile Sidebar Overlay --}}
        <div class="voicra-sidebar-overlay" :class="{ 'open': sidebarOpen && window.innerWidth < 768 }" @click="sidebarOpen = false"></div>

        {{-- Mobile Toggle Button --}}
        <button class="voicra-mobile-toggle" @click="sidebarOpen = !sidebarOpen" aria-label="Toggle sidebar">
            <svg x-show="!sidebarOpen" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
            <svg x-show="sidebarOpen" fill="none" stroke="currentColor" viewBox="0 0 24 24" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/>
            </svg>
        </button>

        {{-- Main Content Area --}}
        <main class="voicra-main">
            {{ $slot }}
        </main>

    </div>

    <livewire:billing-modal />
    @livewireScripts
</body>
</html>
