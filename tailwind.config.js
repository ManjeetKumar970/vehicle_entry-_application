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
                sans: ['"Noto Sans Devanagari"', 'Figtree', ...defaultTheme.fontFamily.sans],
            },
            colors: {
                navy: {
                    900: '#0f233d',
                    800: '#142d4e',
                    700: '#1c3d69',
                },
            },
        },
    },

    plugins: [forms],
};
