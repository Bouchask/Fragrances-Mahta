<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <title>Fragrances Mahta — Admin</title>
        <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">

        <!-- Minimalist Modern Fonts -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Calistoga&family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500&display=swap" rel="stylesheet">

        <!-- Tailwind CSS CDN Fallback for Serverless / Vercel -->
        <script src="https://cdn.tailwindcss.com"></script>
        
        <!-- Minimalist Modern Configuration -->
        <script>
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: {
                            sans: ['Inter', 'system-ui', 'sans-serif'],
                            serif: ['Calistoga', 'Georgia', 'serif'],
                            mono: ['JetBrains Mono', 'monospace'],
                        },
                        colors: {
                            background: '#FAFAFA',
                            foreground: '#0F172A',
                            muted: '#F1F5F9',
                            'muted-foreground': '#64748B',
                            accent: '#0052FF',
                            'accent-secondary': '#4D7CFF',
                            border: '#E2E8F0',
                            card: '#FFFFFF',
                        }
                    }
                }
            }
        </script>

        <style>
            /* Minimalist Modern Global Styles */
            :root {
                --accent: #0052FF;
                --accent-secondary: #4D7CFF;
            }
            
            body {
                background-color: #FAFAFA;
                color: #0F172A;
                -webkit-font-smoothing: antialiased;
            }

            .gradient-text {
                background: linear-gradient(to right, var(--accent), var(--accent-secondary));
                -webkit-background-clip: text;
                background-clip: text;
                color: transparent;
            }
            
            .shadow-accent {
                box-shadow: 0 4px 14px rgba(0, 82, 255, 0.25);
            }
            
            .shadow-accent-lg {
                box-shadow: 0 8px 24px rgba(0, 82, 255, 0.35);
            }

            .bg-dot-pattern {
                background-image: radial-gradient(circle, #0F172A 1px, transparent 1px);
                background-size: 32px 32px;
                opacity: 0.03;
            }

            .bg-dot-pattern-white {
                background-image: radial-gradient(circle, #FFFFFF 1px, transparent 1px);
                background-size: 32px 32px;
                opacity: 0.05;
            }
            
            .transition-smooth {
                transition: all 300ms cubic-bezier(0.16, 1, 0.3, 1);
            }

            *:focus-visible {
                outline: none;
                box-shadow: 0 0 0 2px #FAFAFA, 0 0 0 4px var(--accent) !important;
            }

            /* Admin Base Styles */
            .admin-container {
                min-height: 100vh;
                background-color: #FAFAFA;
                position: relative;
                overflow-x: hidden;
            }
            
            .admin-container::after {
                content: '';
                position: fixed;
                top: -20%;
                right: -10%;
                width: 60%;
                height: 60%;
                background: radial-gradient(circle, rgba(0,82,255,0.03) 0%, transparent 70%);
                pointer-events: none;
                z-index: 0;
            }
            
            .relative-z {
                position: relative;
                z-index: 10;
            }
            
            @keyframes pulse-ring {
                0% { transform: scale(0.8); opacity: 0.5; }
                50% { transform: scale(1.2); opacity: 0.2; }
                100% { transform: scale(0.8); opacity: 0.5; }
            }
            
            .animate-pulse-ring {
                animation: pulse-ring 2s infinite ease-in-out;
            }
        </style>

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="font-sans antialiased bg-background text-foreground">
        <div class="admin-container">
            @include('layouts.navigation')

            <!-- Page Heading -->
            @isset($header)
                <header class="bg-card shadow-sm border-b border-border/60 relative-z">
                    <div class="max-w-7xl mx-auto py-8 px-4 sm:px-6 lg:px-8">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <!-- Page Content -->
            <main class="relative-z">
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
