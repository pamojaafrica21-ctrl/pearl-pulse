import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './app/Livewire/**/*.php',
    ],

    theme: {
        extend: {
            colors: {
                forest: {
                    DEFAULT: '#254520',
                    light: '#335525',
                },
                earth: {
                    DEFAULT: '#9f5839',
                    light: '#b56b49',
                },
                sand: {
                    DEFAULT: '#ebe4d4',
                    deep: '#d5c3a3',
                },
                cream: '#ffffff',
                beige: '#eae3dc',
                brown: '#c3aa84',
                surface: '#ffffff',
                charcoal: '#1c1b1f',
                gold: '#a8926a',
                muted: '#55504c',
            },
            fontFamily: {
                sans: ['Outfit', ...defaultTheme.fontFamily.sans],
                display: ['Wanderer', ...defaultTheme.fontFamily.serif],
                script: ['Great Vibes', 'cursive'],
            },
        },
    },

    plugins: [forms, typography],
};
