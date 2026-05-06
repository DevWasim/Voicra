<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $title ?? 'Voicra — Sign In' }}</title>
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,100..1000;1,9..40,100..1000&family=Inter:wght@100..900&family=Cormorant+Garamond:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400;1,500;1,600;1,700&display=swap" rel="stylesheet">
    
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="bg-cinematic selection:bg-accent-gold/30 flex items-center justify-center min-h-screen">
    <div class="bg-ambient-light"></div>

    <div class="w-full max-w-md px-6 py-12">
        <div class="flex flex-col items-center mb-10">
            <a href="/" class="w-16 h-16 rounded-full bg-gradient-to-br from-[#D6B57A] to-[#B08E59] shadow-[0_0_25px_rgba(214,181,122,0.4)] flex items-center justify-center mb-6">
                <div class="text-3xl text-[#0F172A] font-bold">V</div>
            </a>
            <h1 class="text-3xl font-display font-bold text-[#F8F5F2]">Welcome to Sanctuary</h1>
            <p class="text-[#B8C0CC] mt-2">Sign in to reconnect with your memories.</p>
        </div>

        {{ $slot }}

        <p class="text-center text-[10px] text-white/10 mt-12 uppercase tracking-[0.3em]">Voicra Digital Preservation Platform</p>
    </div>

    @livewireScripts
</body>
</html>
