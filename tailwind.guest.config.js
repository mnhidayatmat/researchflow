/** @type {import('tailwindcss').Config} */
export default {
    content: ['./resources/views/components/layouts/guest.blade.php', './resources/views/auth/**/*.blade.php', './resources/views/supervisor/approval-*.blade.php', './resources/views/components/*.blade.php'],
    theme: {
        extend: {
            colors: {
                surface: '#F7F7F5',
                card: '#FFFFFF',
                border: '#E5E7EB',
                primary: '#1F2937',
                secondary: '#6B7280',
                accent: '#D97706',
                'accent-light': '#FEF3C7',
            }
        }
    }
};
