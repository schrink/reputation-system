import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';
import typography from '@tailwindcss/typography';

/** @type {import('tailwindcss').Config} */
export default {
    darkMode: 'selector',
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './vendor/laravel/jetstream/**/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.vue',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
                secondary: ['Geist', ...defaultTheme.fontFamily.sans],
                mono: ['Geist Mono', ...defaultTheme.fontFamily.mono],
                primary: ['Montserrat'],
                brand: ['Major Mono Display'],
            },
            colors: {
                background: "#051d26",
                primary: "#f27b50",
                secondary: "#1ed926",
                tertiary: "#FCCF47",
                rep_primary: '#F25041',
                rep_primary_accent: '#F2C94C',
                rep_secondary: '#F2F2F2',
                rep_secondary_accent: '#F2F2F2',

            },
        },

    },

    plugins: [forms, typography],
};
