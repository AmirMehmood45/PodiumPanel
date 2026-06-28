import defaultTheme from 'tailwindcss/defaultTheme';
import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
        './storage/framework/views/*.php',
        './resources/views/**/*.blade.php',
    ],

    theme: {
        extend: {
            fontFamily: {
                sans: ['Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                indigo: {
                    50: 'var(--color-brand-50, #eef2ff)',
                    100: 'var(--color-brand-100, #e0e7ff)',
                    200: 'var(--color-brand-200, #c7d2fe)',
                    300: 'var(--color-brand-300, #a5b4fc)',
                    400: 'var(--color-brand-400, #818cf8)',
                    500: 'var(--color-brand-500, #6366f1)',
                    600: 'var(--color-brand-600, #4f46e5)',
                    700: 'var(--color-brand-700, #4338ca)',
                    800: 'var(--color-brand-800, #3730a3)',
                    900: 'var(--color-brand-900, #312e81)',
                }
            }
        },
    },

    plugins: [forms],
};
