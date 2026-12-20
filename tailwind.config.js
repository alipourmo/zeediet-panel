import forms from '@tailwindcss/forms';

/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/**/*.blade.php',
        './resources/**/*.js',
    ],
    theme: {
        extend: {
            colors: {
                zee: {
                    primary: '#ee475e',
                    ink: '#21201f',
                    deep: '#6f212c',
                    soft: '#ff99a7',
                },
            },
            fontFamily: {
                sans: ['Vazirmatn', 'Tahoma', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            },
        },
    },
    plugins: [forms],
};
