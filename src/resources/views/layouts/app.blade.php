<!DOCTYPE html>
<!-- THIS IS THE ALTERNATIVE LAYOUT -->
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Voicra — AI Memorial platform. Reconnect with loved ones through AI-powered voice conversations.">
    <title>{{ $title ?? 'Voicra — Dashboard' }}</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #F5F6FA;
            color: #1A1D26;
            -webkit-font-smoothing: antialiased;
            line-height: 1.5;
        }
    </style>

    @vite(['resources/css/dashboard.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body>
    <div style="max-width:1200px;margin:0 auto;padding:40px 24px;">
        {{ $slot }}
    </div>
    @livewireScripts
</body>
</html>
