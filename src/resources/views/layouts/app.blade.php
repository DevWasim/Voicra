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
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:ital,wght@0,200..800;1,200..800&display=swap" rel="stylesheet">

    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', ui-sans-serif, system-ui, sans-serif;
            background: #0D0D1A;
            color: #f0f4ff;
            -webkit-font-smoothing: antialiased;
            line-height: 1.6;
            font-size: 14px;
        }
    </style>

    @vite(['resources/css/dashboard.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body>
    <div style="max-width:1200px;margin:0 auto;padding:40px 24px;">
        {{ $slot }}
    </div>
    <livewire:billing-modal />
    @livewireScripts
    <livewire:billing-modal />
</body>
</html>
