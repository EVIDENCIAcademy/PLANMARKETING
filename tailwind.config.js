/** @type {import('tailwindcss').Config} */
export default {
    content: ['./resources/**/*.blade.php', './resources/**/*.js'],
    theme: {
        extend: {
            fontFamily: { sans: ['Nunito', 'ui-sans-serif', 'system-ui', 'sans-serif'] },
            colors: {
                nuit: { DEFAULT: '#0B1F3A', 700: '#132D56' },
                gauloise: { DEFAULT: '#2C6FB7', 50: '#EEF4FB', 100: '#D9E7F5', 600: '#245E9C' },
                ciel: { DEFAULT: '#87CEEB', 50: '#F2FAFD', 100: '#E1F3FA' },
            },
        },
    },
    plugins: [],
};
