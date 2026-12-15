<!DOCTYPE html>
<html lang="en" class="h-full" x-data="themeManager()" x-init="initTheme()">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'ResearchFlow' }}</title>
    <script src="{{ asset('js/tailwind.js') }}"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        // Light mode colors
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

                        // Dark mode colors (Claude-inspired)
                        dark: {
                            bg: '#0D0D0D',
                            surface: '#141414',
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
                    fontFamily: {
                        sans: ['-apple-system', 'BlinkMacSystemFont', 'Inter', 'Segoe UI', 'sans-serif'],
                    },
                    boxShadow: {
                        'soft': '0 1px 3px rgba(0,0,0,0.04), 0 1px 2px rgba(0,0,0,0.06)',
                        'medium': '0 4px 6px -1px rgba(0,0,0,0.04), 0 2px 4px -1px rgba(0,0,0,0.02)',
                        'dark-soft': '0 1px 3px rgba(0,0,0,0.3), 0 1px 2px rgba(0,0,0,0.2)',
                        'dark-medium': '0 4px 6px -1px rgba(0,0,0,0.3), 0 2px 4px -1px rgba(0,0,0,0.2)',
                    }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.9/dist/cdn.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <style>
        [x-cloak] { display: none !important; }
        * { -webkit-font-smoothing: antialiased; -moz-osx-font-smoothing: grayscale; }

        /* Light mode scrollbar */
        .scrollbar-thin::-webkit-scrollbar { width: 6px; height: 6px; }
        .scrollbar-thin::-webkit-scrollbar-track { background: transparent; }
        .scrollbar-thin::-webkit-scrollbar-thumb { background: #E5E5E4; border-radius: 3px; }
        .scrollbar-thin::-webkit-scrollbar-thumb:hover { background: #D4D4D4; }

        /* Dark mode scrollbar */
        .dark .scrollbar-thin::-webkit-scrollbar-thumb { background: #3A3A3C; }
        .dark .scrollbar-thin::-webkit-scrollbar-thumb:hover { background: #4A4A4C; }

        /* Smooth color transitions */
        *, *::before, *::after {
            transition-property: color, background-color, border-color;
            transition-duration: 200ms;
        }
        *, *::before, *::after {
            transition-timing-function: cubic-bezier(0.4, 0, 0.2, 1);
        }

        /* Disable transitions for theme changes */
        .no-transition *, .no-transition *::before, .no-transition *::after {
            transition: none !important;
        }

        @media (max-width: 639px) {
            .mobile-safe-px {
                padding-left: max(1rem, env(safe-area-inset-left));
                padding-right: max(1rem, env(safe-area-inset-right));
            }
        }

        /* Bottom nav safe area spacing on mobile */
        @media (max-width: 1023px) {
            .mobile-bottom-spacing {
                padding-bottom: calc(4.5rem + env(safe-area-inset-bottom, 0px));
            }
        }

        /* Apple-style foundations */
        body { font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Inter', 'Segoe UI', sans-serif; font-optical-sizing: auto; }
        h1, .text-2xl, .text-3xl { letter-spacing: -0.022em; line-height: 1.15; }
        h2, h3, .text-lg, .text-xl { letter-spacing: -0.014em; }
        .text-\[10px\], .text-\[11px\] { letter-spacing: 0.01em; }
        .tabular-nums { font-variant-numeric: tabular-nums; }

        .glass { background: rgba(255,255,255,0.72); -webkit-backdrop-filter: blur(20px) saturate(180%); backdrop-filter: blur(20px) saturate(180%); }
        .dark .glass { background: rgba(28,28,30,0.72); }

        .press { transition: transform 160ms cubic-bezier(0.2, 0.8, 0.2, 1), background-color 200ms, color 200ms, border-color 200ms, box-shadow 200ms; }
        .press:active { transform: scale(0.97); }

        .seg { display: inline-flex; gap: 2px; padding: 3px; border-radius: 12px; background: rgba(120,113,108,0.10); }
        .dark .seg { background: rgba(255,255,255,0.06); }
        .seg > * { padding: 6px 12px; border-radius: 9px; font-size: 13px; font-weight: 500; color: #78716C; white-space: nowrap; transition: background-color 200ms, color 200ms, box-shadow 200ms; }
        .dark .seg > * { color: #86868B; }
        .seg > [aria-selected="true"], .seg > [aria-current="page"], .seg > .is-active { background: #fff; color: #1C1917; box-shadow: 0 1px 2px rgba(0,0,0,0.06), 0 1px 1px rgba(0,0,0,0.04); }
        .dark .seg > [aria-selected="true"], .dark .seg > [aria-current="page"], .dark .seg > .is-active { background: #3A3A3C; color: #F5F5F7; }

        .field { width: 100%; border-radius: 12px; border: 1px solid #E5E5E4; background: #fff; padding: 10px 14px; font-size: 14px; color: #1C1917; transition: border-color 200ms, box-shadow 200ms; }
        .field:focus { outline: none; border-color: #D97706; box-shadow: 0 0 0 4px rgba(217,119,6,0.12); }
        .dark .field { background: #1C1C1E; border-color: #2C2C2E; color: #F5F5F7; }
        .field::placeholder { color: #A8A29E; }
        select.field { appearance: none; -webkit-appearance: none; padding-right: 36px; background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 24 24' stroke='%2378716C' stroke-width='2'%3E%3Cpath stroke-linecap='round' stroke-linejoin='round' d='M8 9l4-4 4 4m0 6l-4 4-4-4'/%3E%3C/svg%3E"); background-repeat: no-repeat; background-position: right 12px center; background-size: 14px; }
        .field-label { display: block; font-size: 12px; font-weight: 500; color: #78716C; margin-bottom: 6px; }
        .dark .field-label { color: #86868B; }
        .section-label { display: block; padding: 0 4px; margin-bottom: 8px; font-size: 11px; font-weight: 600; letter-spacing: 0.06em; text-transform: uppercase; color: #A8A29E; }
        .section-note { padding: 0 4px; margin-top: 8px; font-size: 12px; line-height: 1.45; color: #A8A29E; }

        .search-field { position: relative; }
        .search-field > svg { position: absolute; left: 12px; top: 50%; transform: translateY(-50%); width: 16px; height: 16px; color: #A8A29E; pointer-events: none; }
        .search-field > input { width: 100%; border-radius: 12px; border: 1px solid transparent; background: rgba(120,113,108,0.10); padding: 9px 14px 9px 36px; font-size: 14px; color: #1C1917; transition: background-color 200ms, border-color 200ms, box-shadow 200ms; }
        .search-field > input:focus { outline: none; background: #fff; border-color: #D97706; box-shadow: 0 0 0 4px rgba(217,119,6,0.12); }
        .dark .search-field > input { background: rgba(255,255,255,0.06); color: #F5F5F7; }
        .dark .search-field > input:focus { background: #1C1C1E; }

        .switch { position: relative; flex-shrink: 0; width: 44px; height: 26px; appearance: none; -webkit-appearance: none; border-radius: 999px; background: rgba(120,113,108,0.22); cursor: pointer; transition: background-color 220ms cubic-bezier(0.2,0.8,0.2,1); }
        .switch::after { content: ''; position: absolute; top: 2px; left: 2px; width: 22px; height: 22px; border-radius: 999px; background: #fff; box-shadow: 0 2px 4px rgba(0,0,0,0.15), 0 0 1px rgba(0,0,0,0.1); transition: transform 260ms cubic-bezier(0.3,1.3,0.5,1); }
        .switch:checked { background: #34C759; }
        .switch:checked::after { transform: translateX(18px); }
        .switch:focus-visible { outline: none; box-shadow: 0 0 0 4px rgba(217,119,6,0.18); }
        .dark .switch { background: rgba(255,255,255,0.16); }

        .action-bar { position: sticky; bottom: 16px; z-index: 30; margin-top: 32px; }
        @media (max-width: 1023px) { .action-bar { bottom: calc(5rem + env(safe-area-inset-bottom, 0px)); } }

        .chip { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border-radius: 999px; font-size: 12px; font-weight: 500; white-space: nowrap; color: #78716C; background: rgba(120,113,108,0.08); transition: background-color 200ms, color 200ms; }
        .chip:hover { color: #1C1917; background: rgba(120,113,108,0.14); }
        .chip.is-active { color: #fff; background: #1C1917; }
        .dark .chip { color: #86868B; background: rgba(255,255,255,0.06); }
        .dark .chip:hover { color: #F5F5F7; }
        .dark .chip.is-active { color: #1C1917; background: #F5F5F7; }

        @media (prefers-reduced-motion: reduce) {
            *, *::before, *::after { animation-duration: 1ms !important; animation-iteration-count: 1 !important; transition-duration: 1ms !important; scroll-behavior: auto !important; }
            .press:active { transform: none; }
        }
        @media (prefers-reduced-transparency: reduce) {
            .glass { background: #fff !important; -webkit-backdrop-filter: none !important; backdrop-filter: none !important; }
            .dark .glass { background: #1C1C1E !important; }
        }
    </style>
    @stack('styles')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-surface dark:bg-dark-bg text-primary dark:text-dark-primary font-sans">
    <div class="min-h-full overflow-x-hidden" x-data="{
        sidebarOpen: false,
        sidebarCollapsed: localStorage.getItem('sidebarCollapsed') === 'true'
    }" x-init="
        $watch('sidebarCollapsed', val => localStorage.setItem('sidebarCollapsed', val));
        $el.addEventListener('sidebar-toggled', e => { sidebarCollapsed = e.detail.collapsed; });
        $el.addEventListener('close-mobile-sidebar', () => { sidebarOpen = false; });
    ">
        {{-- Mobile sidebar backdrop --}}
        <div x-show="sidebarOpen" x-cloak
             x-transition:enter="transition-opacity ease-out duration-200"
             x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="transition-opacity ease-in duration-150"
             x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-50 lg:hidden">
            <div class="fixed inset-0 bg-primary/20 dark:bg-dark-primary/20 backdrop-blur-sm" @click="sidebarOpen = false"></div>
            <div class="fixed inset-y-0 left-0 w-[calc(100vw-2.5rem)] max-w-72 bg-white dark:bg-dark-card shadow-2xl"
                 x-transition:enter="transition-transform ease-out duration-200"
                 x-transition:enter-start="-translate-x-full" x-transition:enter-end="translate-x-0"
                 x-transition:leave="transition-transform ease-in duration-150"
                 x-transition:leave-start="translate-x-0" x-transition:leave-end="-translate-x-full">
                @include('layouts.sidebar')
            </div>
        </div>

        {{-- Desktop sidebar --}}
        <aside :class="sidebarCollapsed ? 'w-16' : 'w-64'"
               class="hidden lg:fixed lg:inset-y-0 lg:flex lg:flex-col bg-white dark:bg-dark-card border-r border-border dark:border-dark-border transition-all duration-200 ease-in-out z-40">
            @include('layouts.sidebar')
        </aside>

        {{-- Main content area --}}
        <div :class="sidebarCollapsed ? 'lg:pl-16' : 'lg:pl-64'" class="min-h-screen transition-all duration-200 ease-in-out">
            {{-- Top bar --}}
            @include('layouts.topbar')

            {{-- Flash notifications --}}
            <div class="mobile-safe-px px-4 pt-4 space-y-2 sm:px-6 lg:px-8">
                @if(session('success'))
                    <div x-data="{ show: true }" x-show="show"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-2"
                         class="bg-success-light dark:bg-dark-success-light border border-success/20 dark:border-dark-success/30 text-success dark:text-dark-success text-sm px-4 py-3 rounded-lg flex items-start gap-3">
                        <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="flex-1">{{ session('success') }}</span>
                        <button @click="show = false" class="text-success/60 dark:text-dark-success/60 hover:text-success dark:hover:text-dark-success">&times;</button>
                    </div>
                @endif
                @if(session('error'))
                    <div x-data="{ show: true }" x-show="show"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-2"
                         class="bg-danger-light dark:bg-dark-danger-light border border-danger/20 dark:border-dark-danger/30 text-danger dark:text-dark-danger text-sm px-4 py-3 rounded-lg flex items-start gap-3">
                        <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="flex-1">{{ session('error') }}</span>
                        <button @click="show = false" class="text-danger/60 dark:text-dark-danger/60 hover:text-danger dark:hover:text-dark-danger">&times;</button>
                    </div>
                @endif
                @if(session('warning'))
                    <div x-data="{ show: true }" x-show="show"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-2"
                         class="bg-warning-light dark:bg-dark-warning-light border border-warning/20 dark:border-dark-warning/30 text-warning dark:text-dark-warning text-sm px-4 py-3 rounded-lg flex items-start gap-3">
                        <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                        <span class="flex-1">{{ session('warning') }}</span>
                        <button @click="show = false" class="text-warning/60 dark:text-dark-warning/60 hover:text-warning dark:hover:text-dark-warning">&times;</button>
                    </div>
                @endif
                @if(session('info'))
                    <div x-data="{ show: true }" x-show="show"
                         x-transition:enter="transition ease-out duration-200"
                         x-transition:enter-start="opacity-0 translate-y-2"
                         x-transition:enter-end="opacity-100 translate-y-0"
                         x-transition:leave="transition ease-in duration-150"
                         x-transition:leave-start="opacity-100 translate-y-0"
                         x-transition:leave-end="opacity-0 translate-y-2"
                         class="bg-info-light dark:bg-dark-info-light border border-info/20 dark:border-dark-info/30 text-info dark:text-dark-info text-sm px-4 py-3 rounded-lg flex items-start gap-3">
                        <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                        </svg>
                        <span class="flex-1">{{ session('info') }}</span>
                        <button @click="show = false" class="text-info/60 dark:text-dark-info/60 hover:text-info dark:hover:text-dark-info">&times;</button>
                    </div>
                @endif
            </div>

            {{-- Page content --}}
            <main class="mobile-safe-px px-4 py-6 sm:px-6 lg:px-8 mobile-bottom-spacing">
                {{ $slot }}
            </main>
        </div>

        {{-- Mobile Bottom Navigation --}}
        @auth
            @include('layouts.bottom-nav')
        @endauth
    </div>

    <script>
        axios.defaults.headers.common['X-CSRF-TOKEN'] = document.querySelector('meta[name="csrf-token"]').content;
        axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';
        axios.defaults.withCredentials = true;

        document.addEventListener('keydown', (e) => {
            // Global keyboard shortcuts
            if ((e.metaKey || e.ctrlKey) && e.key === 'k') {
                e.preventDefault();
                // Focus search or open command palette
                document.querySelector('[placeholder*="Search"]')?.focus();
            }
            if (e.key === 'Escape') {
                document.dispatchEvent(new CustomEvent('escape-key'));
            }
        });

        // Theme Manager - Dark/Light mode
        function themeManager() {
            return {
                theme: 'light',
                initTheme() {
                    // Priority: User's saved theme > localStorage > system preference
                    @auth
                        ? 'const userTheme = "{{ auth()->user()->theme ?? "" }}";'
                        : 'const userTheme = "";'
                    @endauth
                    const stored = localStorage.getItem('theme');
                    const system = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                    this.theme = userTheme || stored || system;
                    this.applyTheme();
                },
                toggleTheme() {
                    this.theme = this.theme === 'dark' ? 'light' : 'dark';
                    localStorage.setItem('theme', this.theme);
                    this.applyTheme();

                    // Save to server if user is authenticated
                    if (document.querySelector('meta[name="csrf-token"]')) {
                        axios.post('/settings/theme', { theme: this.theme }).catch(() => {});
                    }
                },
                applyTheme() {
                    const html = document.documentElement;
                    const body = document.body;

                    // Add no-transition class for instant change
                    body.classList.add('no-transition');

                    if (this.theme === 'dark') {
                        html.classList.add('dark');
                    } else {
                        html.classList.remove('dark');
                    }

                    // Force repaint and remove no-transition after a tick
                    requestAnimationFrame(() => {
                        requestAnimationFrame(() => {
                            body.classList.remove('no-transition');
                        });
                    });
                }
            }
        }
    </script>
    @stack('scripts')
</body>
</html>
