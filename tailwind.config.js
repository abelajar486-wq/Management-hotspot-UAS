import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',

    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Livewire/**/*.php',
        './app/View/**/*.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Space Grotesk', ...defaultTheme.fontFamily.sans],
                display: ['Bebas Neue', 'Impact', ...defaultTheme.fontFamily.sans],
                mono: ['JetBrains Mono', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                nadi: {
                    ink: '#05060a',
                    coal: '#0a0c12',
                    panel: '#10131c',
                    line: '#222836',
                    fog: '#8b93a7',
                    bone: '#f4f0e6',
                    sand: '#e6dcc8',
                    acid: '#b8ff3c',
                    spark: '#ff3d81',
                    sky: '#38e8ff',
                    ember: '#ff7a3c',
                    amber: '#f4b53f',
                    moss: '#6fae3a',
                },
            },
            boxShadow: {
                'glow-acid': '0 0 0 1px rgba(184,255,60,.22), 0 18px 60px -24px rgba(184,255,60,.45)',
                'glow-spark': '0 0 0 1px rgba(255,61,129,.25), 0 18px 60px -24px rgba(255,61,129,.4)',
                panel: '0 24px 70px -36px rgba(3, 6, 12, .85)',
            },
            backgroundImage: {
                'nadi-grid':
                    'linear-gradient(to right, rgba(148,163,184,.14) 1px, transparent 1px), linear-gradient(to bottom, rgba(148,163,184,.14) 1px, transparent 1px)',
                'nadi-spray':
                    'radial-gradient(60% 80% at 10% 10%, rgba(184,255,60,.16) 0%, transparent 60%), radial-gradient(50% 70% at 90% 0%, rgba(255,61,129,.16) 0%, transparent 55%), radial-gradient(60% 80% at 50% 100%, rgba(56,232,255,.12) 0%, transparent 60%)',
            },
            backgroundSize: {
                grid: '44px 44px',
            },
        },
    },

    plugins: [forms],
};
