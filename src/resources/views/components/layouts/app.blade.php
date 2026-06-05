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

    @vite(['resources/css/dashboard.css', 'resources/css/voicra-animations.css', 'resources/js/app.js'])
    @livewireStyles
<style>
.vb-bubble{display:flex;align-items:center;gap:8px;padding:6px 10px 6px 6px;border-radius:18px;min-height:52px;max-height:64px;max-width:65%;width:fit-content;position:relative;box-sizing:border-box}
@media(max-width:768px){.vb-bubble{max-width:80%}}
.vb-sent{background:rgba(0,212,255,.12);border:1px solid rgba(0,212,255,.28)}
.vb-received{background:rgba(24,20,50,.95)}
.vb-btn{width:40px;height:40px;min-width:44px;min-height:44px;border-radius:50%;display:flex;align-items:center;justify-content:center;flex-shrink:0;border:none;cursor:pointer;transition:transform 150ms ease}
.vb-btn:hover{transform:scale(1.05)}.vb-btn:active{transform:scale(.95)}
.vb-btn-received{background:#00D4FF;color:#0A0A0F}
.vb-btn-sent{background:#fff;color:#0A0A0F}
.vb-btn svg:first-of-type{margin-left:2px}
.vb-wave{flex:1;display:flex;align-items:center;gap:3px;height:32px;position:relative;cursor:pointer;min-width:80px;min-height:44px;padding:6px 0}
.vb-bar{width:2px;border-radius:1px;flex-shrink:0;background:rgba(0,212,255,.35);transition:background 150ms ease}
.vb-bar-played{background:#00D4FF}
.vb-dot{position:absolute;top:50%;width:8px;height:8px;border-radius:50%;background:#00D4FF;transform:translate(-50%,-50%);pointer-events:none;box-shadow:0 0 5px rgba(0,212,255,.6);transition:left 100ms linear}
.vb-time{font-family:ui-monospace,monospace;font-size:11px;color:rgba(255,255,255,.65);white-space:nowrap;flex-shrink:0;min-width:60px;text-align:right;user-select:none}
.vb-avatar{width:32px;height:32px;border-radius:50%;overflow:hidden;flex-shrink:0;background:rgba(0,212,255,.12);display:flex;align-items:center;justify-content:center}
.vb-meta{display:flex;align-items:center;gap:4px;margin-top:3px;padding:0 4px}
.vb-meta span{font-size:10px;color:rgba(255,255,255,.4)}
.vb-meta-sent{justify-content:flex-end}
.vb-meta-received{justify-content:flex-start}
.vb-meta svg{color:rgba(255,255,255,.4)}
</style>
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

    @livewireScripts
</body>
</html>
