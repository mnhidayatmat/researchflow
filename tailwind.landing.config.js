/** @type {import('tailwindcss').Config} */
export default {
    content: ['./resources/views/landing.blade.php'],
    theme: {
        extend: {
            fontFamily: {
                serif: ['"Playfair Display"', 'Georgia', 'serif'],
                sans: ['"DM Sans"', 'system-ui', 'sans-serif'],
            },
            colors: {
                ink: '#1a1a2e',
                paper: '#faf9f7',
                cream: '#f5f3ef',
                amber: {
                    400: '#f59e0b',
                    500: '#d97706',
                    600: '#b45309',
                    700: '#92400e',
                },
                sage: {
                    50: '#f7f9f7',
                    100: '#e8ede9',
                    200: '#d5e0d8',
                    300: '#b8c9b9',
                    400: '#9aab9b',
                    500: '#7d8a7e',
                }
            },
            letterSpacing: {
                editorial: '0.02em',
                wide: '0.15em',
            }
        }
    }
};
