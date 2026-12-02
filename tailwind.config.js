import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/**
 * Government-inspired design tokens for the DA Carmen, Bohol Rice Program MIS.
 * Purely presentational: no behaviour, no build logic.
 *
 * @type {import('tailwindcss').Config}
 */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Poppins', 'Figtree', ...defaultTheme.fontFamily.sans],
                mono: ['ui-monospace', 'SFMono-Regular', 'Menlo', 'Consolas', 'monospace'],
            },

            colors: {
                /* Primary — DA / national agriculture green */
                da: {
                    50: '#F2F8F2',
                    100: '#E1EFE1',
                    200: '#C4DFC4',
                    300: '#9AC79A',
                    400: '#67A867',
                    500: '#3F8A45',
                    600: '#166534',
                    700: '#14532D',
                    800: '#103D24',
                    900: '#0B2A19',
                },

                /* Secondary — teal accent for data / system states */
                teal: {
                    50: '#F0FBFA',
                    100: '#D7F3F0',
                    200: '#B0E5E1',
                    300: '#7DD0CB',
                    400: '#4AB3AE',
                    500: '#2C9792',
                    600: '#0F766E',
                    700: '#0E5F59',
                    800: '#104B47',
                    900: '#0F3D3A',
                },

                /* Warning — amber */
                amber: {
                    50: '#FFFBEB',
                    100: '#FEF3C7',
                    200: '#FDE68A',
                    300: '#FCD34D',
                    400: '#FBBF24',
                    500: '#F59E0B',
                    600: '#D97706',
                    700: '#B45309',
                    800: '#92400E',
                    900: '#78350F',
                },

                /* Danger — red */
                red: {
                    50: '#FEF2F2',
                    100: '#FEE2E2',
                    200: '#FECACA',
                    300: '#FCA5A5',
                    400: '#F87171',
                    500: '#EF4444',
                    600: '#DC2626',
                    700: '#B91C1C',
                    800: '#991B1B',
                    900: '#7F1D1D',
                },
            },

            boxShadow: {
                panel: '0 1px 2px 0 rgb(15 23 42 / 0.04), 0 1px 3px 0 rgb(15 23 42 / 0.06)',
                card: '0 1px 2px 0 rgb(15 23 42 / 0.05), 0 2px 8px -2px rgb(15 23 42 / 0.07)',
                'card-hover': '0 2px 4px 0 rgb(15 23 42 / 0.05), 0 12px 24px -8px rgb(22 101 52 / 0.18)',
                header: '0 1px 2px 0 rgb(15 23 42 / 0.04), 0 4px 12px -6px rgb(15 23 42 / 0.10)',
            },

            borderRadius: {
                panel: '0.875rem',
            },

            fontSize: {
                '2xs': ['0.6875rem', { lineHeight: '1rem' }],
            },

            keyframes: {
                'status-pulse': {
                    '0%, 100%': { opacity: '1', transform: 'scale(1)' },
                    '50%': { opacity: '0.45', transform: 'scale(0.82)' },
                },
            },

            animation: {
                'status-pulse': 'status-pulse 2.4s cubic-bezier(0.4, 0, 0.6, 1) infinite',
            },
        },
    },

    plugins: [forms],
};
