import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
        './resources/js/**/*.jsx',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Onest', ...defaultTheme.fontFamily.sans],
            },
            // the site's colours from theme.css, so that these pages follow the light and dark theme too
            colors: {
                accent: { DEFAULT: 'var(--accent)', fill: 'var(--accent-fill)', hover: 'var(--accent-fill-hover)', soft: 'var(--accent-soft)' },
                indigo: { 400: 'var(--accent)', 500: 'var(--accent)', 600: 'var(--accent)', 700: 'var(--accent)' },
                blue: { 600: 'var(--accent)' },
            },
            backgroundColor: {
                white: 'var(--surface)',
                gray: { 50: 'var(--surface-soft)', 100: 'var(--page)' },
                indigo: { 50: 'var(--accent-soft)', 100: 'var(--accent-soft)' },
            },
            textColor: {
                gray: { 400: 'var(--muted)', 500: 'var(--muted)', 600: 'var(--muted)', 700: 'var(--ink)', 800: 'var(--ink)', 900: 'var(--ink)' },
                blue: { 900: 'var(--ink)' },
                indigo: { 800: 'var(--accent)' },
                green: { 600: 'var(--ok)' },
                red: { 600: 'var(--bad)' },
            },
            borderColor: {
                DEFAULT: 'var(--line)',
                gray: { 100: 'var(--line)', 200: 'var(--line)', 300: 'var(--line)' },
            },
            ringOffsetColor: { DEFAULT: 'var(--surface)', surface: 'var(--surface)' },
        },
    },

    plugins: [forms],
};
