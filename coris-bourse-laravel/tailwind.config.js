import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.jsx',
        './resources/js/**/*.js',
    ],

    theme: {
        extend: {
            colors: {
                coris: {
                    blue: '#1a4f9c',
                    'blue-d': '#143e7c',
                    'blue-dd': '#0e2c57',
                    red: '#ce1b2d',
                    ink: '#16223c',
                    muted: '#5c6b85',
                    'muted-2': '#8493ad',
                    line: '#e4eaf3',
                    bg: '#f4f7fb',
                    green: '#1a8050',
                    amber: '#9a6a00',
                    wa: '#25d366',
                    purple: '#5b3fa8',
                    teal: '#0e7c86',
                    pale: '#cdddf2',
                    soft: '#9fb6d8',
                    nav: '#cfdcf0',
                },
            },
            fontFamily: {
                sans: ['Calibri', 'Carlito', 'Mulish', ...defaultTheme.fontFamily.sans],
                head: ['Gill Sans MT', 'Gill Sans', 'Mulish', ...defaultTheme.fontFamily.sans],
                mono: ['IBM Plex Mono', ...defaultTheme.fontFamily.mono],
            },
            boxShadow: {
                'coris-sm': '0 1px 2px rgba(16,44,87,0.06), 0 2px 8px rgba(16,44,87,0.05)',
                'coris-md': '0 4px 14px rgba(16,44,87,0.09), 0 1px 3px rgba(16,44,87,0.06)',
                'coris-lg': '0 18px 50px rgba(14,44,87,0.18)',
                'coris-blue': '0 6px 16px rgba(20,62,124,0.28)',
                'coris-red': '0 6px 16px rgba(206,27,45,0.28)',
                'slide': '0 24px 60px rgba(3,10,26,0.4)',
            },
            maxWidth: {
                wrap: '1240px',
                site: '1386px',
            },
            keyframes: {
                progress: {
                    from: { width: '0%' },
                    to: { width: '100%' },
                },
                fadein: {
                    from: { opacity: '0', transform: 'translateY(6px)' },
                    to: { opacity: '1', transform: 'translateY(0)' },
                },
                marquee: {
                    from: { transform: 'translateX(0)' },
                    to: { transform: 'translateX(-50%)' },
                },
            },
            animation: {
                progress: 'progress 7000ms linear forwards',
                fadein: 'fadein .35s ease-out both',
                marquee: 'marquee 110s linear infinite',
            },
        },
    },

    plugins: [forms],
};
