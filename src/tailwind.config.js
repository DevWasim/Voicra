import preset from './vendor/filament/support/tailwind.config.preset'

export default {
    presets: [preset],
    content: [
        './app/Filament/**/*.php',
        './resources/views/filament/**/*.blade.php',
        './vendor/filament/**/*.blade.php',
    ],
    theme: {
        extend: {
            colors: {
                voicra: {
                    'bg-deep': '#080B18',
                    'bg-panel': '#0D1021',
                    'bg-card': '#131729',
                    'bg-card-hover': '#181E35',
                    'bg-card-border': 'rgba(255,255,255,0.06)',
                    'sidebar': '#090C1B',
                    'sidebar-active': '#2D2A6E',
                    'sidebar-active-border': '#6C63FF',
                    'primary': '#6C63FF',
                    'primary-light': '#8B7FFF',
                    'primary-dark': '#4E43E0',
                    'accent-purple': '#8B5CF6',
                    'accent-blue': '#3B82F6',
                    'accent-green': '#22C55E',
                    'accent-orange': '#F97316',
                    'accent-cyan': '#38BDF8',
                    'accent-teal': '#14B8A6',
                    'text-primary': '#FFFFFF',
                    'text-secondary': '#94A3B8',
                    'text-muted': '#4B5563',
                    'badge-plan': '#3D2BA8',
                    'badge-active': '#14532D',
                    'badge-active-text': '#4ADE80',
                    'surface-1': 'rgba(255,255,255,0.04)',
                    'surface-2': 'rgba(255,255,255,0.08)',
                },
            },
            fontFamily: {
                sans: ['"Plus Jakarta Sans"', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
        },
    },
}
