<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'easyTax — Plataforma Fiscal SAT' }}</title>
    <script>
        (function () {
            const isAuth = @json(auth()->check());
            const serverTheme = @json(auth()->user()?->theme_front ?? 'system');
            const initialTheme = isAuth ? serverTheme : (localStorage.getItem('easytax_front_theme') || 'system');
            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const shouldBeDark = initialTheme === 'dark' || (initialTheme === 'system' && prefersDark);
            document.documentElement.classList.toggle('dark', shouldBeDark);
        })();
    </script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                        mono: ['JetBrains Mono', 'monospace'],
                    }
                }
            }
        }
    </script>
    @livewireStyles
</head>
<body class="min-h-screen bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 antialiased font-sans">
    <header class="border-b border-slate-200 dark:border-slate-800 bg-white/85 dark:bg-slate-950/85 backdrop-blur-xl">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 py-4 flex items-center justify-between">
            <a href="{{ url('/') }}" class="flex items-center gap-2.5">
                <div class="w-9 h-9 rounded-xl bg-emerald-500 flex items-center justify-center text-white dark:text-slate-950 font-black">eT</div>
                <span class="text-lg font-extrabold tracking-tight">easyTax</span>
            </a>
            <div class="flex items-center gap-4 text-xs font-semibold">
                <a href="{{ url('/') }}" class="text-slate-600 dark:text-slate-400 hover:text-emerald-600">Inicio</a>
                @auth
                    <a href="{{ url('/admin') }}" class="px-3.5 py-2 rounded-xl bg-emerald-600 text-white">Ir al Panel</a>
                @else
                    <a href="{{ route('filament.admin.auth.login') }}" class="text-emerald-600 dark:text-emerald-400">Iniciar Sesión</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="max-w-5xl mx-auto px-4 sm:px-6 py-10">
        {{ $slot }}
    </main>

    @livewireScripts
</body>
</html>
