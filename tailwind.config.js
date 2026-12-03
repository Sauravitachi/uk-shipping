import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'class',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Inter', ...defaultTheme.fontFamily.sans],
                display: ['Plus Jakarta Sans', ...defaultTheme.fontFamily.sans],
                mono: ['ui-monospace', 'SFMono-Regular', 'Menlo', 'Monaco', 'Consolas', ...defaultTheme.fontFamily.mono],
            },
            colors: {
                alabaster: '#FAF9F6',
                maritime: '#0F2942',
                terracotta: {
                    DEFAULT: '#E85D3F',
                    hover: '#D1482B',
                },
                sage: {
                    DEFAULT: '#0D9488',
                    tint: '#CCFBF1',
                },
            },
        },
    },

    plugins: [forms],
};
