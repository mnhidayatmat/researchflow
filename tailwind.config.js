/** @type {import('tailwindcss').Config} */
export default {
    content: [
        './resources/views/**/*.blade.php',
        './resources/js/**/*.js',
        './app/**/*.php',
        './vendor/laravel/framework/src/Illuminate/Pagination/resources/views/*.blade.php',
    ],
    darkMode: 'class',
    theme: {
        extend: {
            fontFamily: {
                sans: ['-apple-system', 'BlinkMacSystemFont', 'Inter', 'Segoe UI', 'sans-serif'],
            },
            colors: {
                surface: '#FAFAF9',
                card: '#FFFFFF',
                border: '#E5E5E4',
                'border-light': '#F5F5F4',
                primary: '#1C1917',
                secondary: '#78716C',
                tertiary: '#A8A29E',
                accent: '#D97706',
                'accent-light': '#FEF3C7',
                success: '#059669',
                'success-light': '#D1FAE5',
                warning: '#F59E0B',
                'warning-light': '#FEF3C7',
                danger: '#DC2626',
                'danger-light': '#FEE2E2',
                info: '#2563EB',
                'info-light': '#DBEAFE',
                dark: {
                    bg: '#0D0D0D',
                    surface: '#1A1A1A',
                    card: '#1C1C1E',
                    border: '#2C2C2E',
                    'border-light': '#252527',
                    primary: '#F5F5F7',
                    secondary: '#86868B',
                    tertiary: '#636366',
                    accent: '#FF9F0A',
                    'accent-light': 'rgba(255, 159, 10, 0.15)',
                    success: '#30D158',
                    'success-light': 'rgba(48, 209, 88, 0.15)',
                    warning: '#FFD60A',
                    'warning-light': 'rgba(255, 214, 10, 0.15)',
                    danger: '#FF453A',
                    'danger-light': 'rgba(255, 69, 58, 0.15)',
                    info: '#0A84FF',
                    'info-light': 'rgba(10, 132, 255, 0.15)',
                }
            },
            boxShadow: {
                'soft': '0 1px 3px rgba(0,0,0,0.04), 0 1px 2px rgba(0,0,0,0.06)',
                'medium': '0 4px 6px -1px rgba(0,0,0,0.04), 0 2px 4px -1px rgba(0,0,0,0.02)',
                'dark-soft': '0 1px 3px rgba(0,0,0,0.3), 0 1px 2px rgba(0,0,0,0.2)',
                'dark-medium': '0 4px 6px -1px rgba(0,0,0,0.3), 0 2px 4px -1px rgba(0,0,0,0.2)',
            }
        }
    }
};
