<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Voicra — Sign In' }}</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-cinematic selection:bg-accent-gold/30 flex items-center justify-center min-h-screen">
    <div class="bg-ambient-light"></div>

    <div class="w-full max-w-md px-6 py-12">
        <div class="flex flex-col items-center mb-10">
            <a href="/" class="w-16 h-16 rounded-full bg-gradient-to-br from-[#f5a623] to-[#fbbf24] shadow-[0_0_25px_rgba(245,166,35,0.4)] flex items-center justify-center mb-6">
                <div class="text-3xl text-[#080c18] font-bold">V</div>
            </a>
            <h1 class="text-3xl font-display font-bold text-[#f0f4ff]">Welcome to Sanctuary</h1>
            <p class="text-[#8899bb] mt-2">Sign in to reconnect with your memories.</p>
        </div>

        {{ $slot }}

        <p class="text-center text-[10px] text-white/10 mt-12 uppercase tracking-[0.3em]">Voicra Digital Preservation Platform</p>
    </div>

    @livewireScripts
</body>
</html>
