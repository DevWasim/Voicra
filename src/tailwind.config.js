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
                    charcoal: '#1a1a2e',
                    ivory: '#f5f0e8',
                    rose: '#c9956c',
                    sage: '#8fada8',
                },
            },
        },
    },
}
