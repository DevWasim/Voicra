import preset from './vendor/filament/support/tailwind.config.preset'

export default {
    presets: [preset],
    content: [
        './app/Filament/**/*.php',
        './resources/views/filament/**/*.blade.php',
        './vendor/filament/**/*.blade.php',
        './resources/views/livewire/**/*.blade.php',
        './resources/views/layouts/**/*.blade.php',
        './resources/views/components/**/*.blade.php',
        './app/Livewire/**/*.php',
    ],
    theme: {
        extend: {
            colors: {
                base: '#0d0d0d',
                card: '#141414',
                surface: '#1a1a1a',
                'v-border': '#2a2a2a',
                'v-hover': '#202020',
                accent: {
                    DEFAULT: '#f97316',
                    hover: '#ea6c0a',
                    muted: 'rgba(249,115,22,0.12)',
                },
                'v-green': '#22c55e',
                'v-red': '#ef4444',
                'text-primary': '#f5f5f5',
                'text-secondary': '#a3a3a3',
                'text-muted': '#6b7280',
            },
            fontFamily: {
                sans: ['"DM Sans"', 'ui-sans-serif', 'system-ui'],
            },
        },
    },
}
