<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>easyTax — Software de Descarga Masiva de XML del SAT y Cálculo ISR/IVA RESICO</title>
    <meta name="description" content="Software de descarga masiva de XML del SAT con e.Firma, cálculo automático de ISR e IVA RESICO y Art. 106 LISR, y sistema fiscal multi-RFC para despachos contables en México.">
    <script>
        (function () {
            const isAuth = @json(auth()->check());
            const serverTheme = @json(auth()->user()?->theme_front ?? 'system');
            const initialTheme = isAuth
                ? serverTheme
                : (localStorage.getItem('easytax_front_theme') || 'system');

            window.__easytaxFrontTheme = ['light', 'dark', 'system'].includes(initialTheme)
                ? initialTheme
                : 'system';

            const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
            const shouldBeDark = window.__easytaxFrontTheme === 'dark'
                || (window.__easytaxFrontTheme === 'system' && prefersDark);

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
    <style>
        [x-cloak] { display: none !important; }
    </style>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
    <script>
        window.easyTaxLandingData = function () {
            return {
                themeMode: window.__easytaxFrontTheme || 'system',
                isAuth: @json(auth()->check()),
                themeEndpoint: @json(route('theme.front.update')),
                mockupTab: 'descarga',
                perfil: 'solitario',
                regimen: 'actividad_empresarial',
                ingresos: 120000,
                deducciones: 45000,
                retenciones: 4000,
                init() {
                    const media = window.matchMedia('(prefers-color-scheme: dark)');
                    media.addEventListener('change', () => {
                        if (this.themeMode === 'system') {
                            this.applyTheme('system', false);
                        }
                    });
                },
                applyTheme(mode, persist = true) {
                    if (!['light', 'dark', 'system'].includes(mode)) return;
                    this.themeMode = mode;
                    const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                    const isDark = mode === 'dark' || (mode === 'system' && prefersDark);
                    document.documentElement.classList.toggle('dark', isDark);

                    if (!persist) return;

                    if (this.isAuth) {
                        fetch(this.themeEndpoint, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                                'Accept': 'application/json'
                            },
                            body: JSON.stringify({ theme: mode })
                        }).catch(() => {});
                    } else {
                        localStorage.setItem('easytax_front_theme', mode);
                    }
                },
                calcular() {
                    const base = this.regimen === 'resico' ? this.ingresos : Math.max(0, this.ingresos - this.deducciones);
                    const tasa = this.regimen === 'resico' ? 0.015 : 0.30;
                    const isr = Math.max(0, (base * tasa) - this.retenciones);
                    const iva = Math.max(0, (this.ingresos * 0.16) - (this.deducciones * 0.16));
                    return { base, isr, iva, total: isr + iva };
                },
                money(val) {
                    return new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format(val);
                }
            };
        };
    </script>
</head>
<body class="bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 antialiased font-sans selection:bg-emerald-500/30 selection:text-emerald-900 dark:selection:text-emerald-200 transition-colors duration-200"
      x-data="easyTaxLandingData()">

    <!-- Navbar -->
    <header class="sticky top-0 z-50 border-b border-slate-200/80 dark:border-slate-800/80 bg-white/85 dark:bg-slate-950/85 backdrop-blur-xl">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-4 flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-emerald-500 flex items-center justify-center shadow-lg shadow-emerald-500/25 group-hover:scale-105 transition-transform">
                    <svg class="w-6 h-6 text-white dark:text-slate-950" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
                <div>
                    <span class="text-xl font-extrabold tracking-tight text-slate-900 dark:text-white block leading-none">easyTax</span>
                    <span class="text-[11px] font-medium text-emerald-600 dark:text-emerald-400">Plataforma Fiscal SAT</span>
                </div>
            </a>

            <nav class="hidden lg:flex items-center gap-7 text-sm font-medium text-slate-600 dark:text-slate-300">
                <a href="#perfiles" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">¿Para quién es?</a>
                <a href="#planes" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">Planes y Precios</a>
                <a href="#funcionalidades" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">Funcionalidades</a>
                <a href="#simulador" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">Simulador Fiscal</a>
            </nav>

            <div class="flex items-center gap-3">
                <!-- Selector de Tema Front: Claro / Oscuro / Sistema -->
                <div role="group" aria-label="Selector de tema del sitio"
                     class="inline-flex items-center p-1 rounded-xl bg-slate-100 dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                    <button type="button"
                            @click="applyTheme('light')"
                            :class="themeMode === 'light' ? 'bg-white dark:bg-slate-800 text-amber-600 shadow-sm' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                            title="Tema claro"
                            aria-label="Tema claro"
                            class="p-1.5 rounded-lg transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z" />
                        </svg>
                    </button>
                    <button type="button"
                            @click="applyTheme('dark')"
                            :class="themeMode === 'dark' ? 'bg-white dark:bg-slate-800 text-emerald-500 shadow-sm' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                            title="Tema oscuro"
                            aria-label="Tema oscuro"
                            class="p-1.5 rounded-lg transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z" />
                        </svg>
                    </button>
                    <button type="button"
                            @click="applyTheme('system')"
                            :class="themeMode === 'system' ? 'bg-white dark:bg-slate-800 text-blue-600 dark:text-blue-400 shadow-sm' : 'text-slate-500 hover:text-slate-900 dark:text-slate-400 dark:hover:text-white'"
                            title="Tema del sistema"
                            aria-label="Tema del sistema"
                            class="p-1.5 rounded-lg transition-all cursor-pointer">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                        </svg>
                    </button>
                </div>

                @auth
                    <a href="{{ url('/admin') }}"
                       class="inline-flex items-center gap-2 px-4 sm:px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 dark:bg-emerald-500 dark:hover:bg-emerald-400 text-white dark:text-slate-950 font-bold text-sm shadow-lg shadow-emerald-500/20 transition-all">
                        <span>Ir al Panel Fiscal</span>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                @else
                    <a href="{{ route('filament.admin.auth.login') }}"
                       class="text-sm font-medium text-slate-600 dark:text-slate-300 hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors px-2 py-1.5">
                        Iniciar sesión
                    </a>
                    <a href="#planes"
                       class="inline-flex items-center gap-2 px-4 sm:px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 dark:bg-emerald-500 dark:hover:bg-emerald-400 text-white dark:text-slate-950 font-bold text-sm shadow-lg shadow-emerald-500/20 transition-all">
                        <span>Empezar</span>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Hero -->
    <section class="relative overflow-hidden pt-16 pb-20 lg:pt-24 lg:pb-28">
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-emerald-500/10 via-slate-50 to-slate-50 dark:from-emerald-500/15 dark:via-slate-950 dark:to-slate-950 pointer-events-none"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl mx-auto text-center space-y-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/30 text-emerald-700 dark:text-emerald-300 text-xs font-semibold tracking-wide">
                    <span class="w-2 h-2 rounded-full bg-emerald-500 dark:bg-emerald-400 animate-pulse"></span>
                    Conexión directa SAT · CFDI 4.0 · e.Firma y CSD reales
                </div>

                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black tracking-tight text-slate-900 dark:text-white leading-[1.08]">
                    Software de descarga masiva de XML del SAT,
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-600 to-teal-500 dark:from-emerald-400 dark:to-teal-300">
                        por tu cuenta o para todo tu despacho
                    </span>
                </h1>

                <p class="text-lg text-slate-600 dark:text-slate-300 leading-relaxed max-w-2xl mx-auto">
                    Conéctate al WebService oficial del SAT con tu e.Firma, obtén el <strong>cálculo automático de ISR e IVA RESICO</strong> y Art. 106 LISR, y prepara tu hoja de trabajo lista para presentar en el portal del SAT.
                </p>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-4 pt-2">
                    <a href="#planes"
                       class="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 dark:bg-emerald-500 dark:hover:bg-emerald-400 text-white dark:text-slate-950 font-bold text-base shadow-xl shadow-emerald-500/25 transition-all flex items-center justify-center gap-2">
                        Ver Planes y Empezar
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>

                    <a href="#simulador"
                       class="w-full sm:w-auto px-7 py-3.5 rounded-xl border border-slate-300 dark:border-slate-700 hover:border-emerald-500/60 bg-white dark:bg-slate-900/70 text-slate-800 dark:text-slate-200 font-semibold text-base transition-all text-center">
                        Probar Simulador Fiscal
                    </a>
                </div>
            </div>

            <!-- Mockup Interactivo de la Interfaz Real (3 vistas) -->
            <div class="mt-14 max-w-5xl mx-auto">
                <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-2xl overflow-hidden">
                    <!-- Barra superior estilo navegador + tabs -->
                    <div class="px-4 sm:px-6 py-3.5 bg-slate-100 dark:bg-slate-950 border-b border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="flex items-center gap-2">
                            <span class="w-3 h-3 rounded-full bg-rose-400"></span>
                            <span class="w-3 h-3 rounded-full bg-amber-400"></span>
                            <span class="w-3 h-3 rounded-full bg-emerald-400"></span>
                            <span class="ml-2 text-xs font-mono text-slate-500 dark:text-slate-400">easytax.axiacorehub.com/admin</span>
                        </div>

                        <div class="inline-flex p-1 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800">
                            <button type="button" @click="mockupTab = 'descarga'"
                                    :class="mockupTab === 'descarga' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer">
                                Descarga masiva SAT
                            </button>
                            <button type="button" @click="mockupTab = 'resumen'"
                                    :class="mockupTab === 'resumen' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer">
                                Resumen ISR / IVA
                            </button>
                            <button type="button" @click="mockupTab = 'boveda'"
                                    :class="mockupTab === 'boveda' ? 'bg-emerald-600 text-white shadow-sm' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                                    class="px-3 py-1.5 rounded-lg text-xs font-bold transition-all cursor-pointer">
                                Bóveda XML / PDF
                            </button>
                        </div>
                    </div>

                    <!-- Vista 1: Descarga Masiva SAT -->
                    <div x-show="mockupTab === 'descarga'" class="p-6 sm:p-8 space-y-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">WebService Oficial del SAT</span>
                                <h3 class="text-lg font-extrabold text-slate-900 dark:text-white">Descarga Masiva de CFDIs con e.Firma</h3>
                            </div>
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">
                                <span class="w-2 h-2 rounded-full bg-emerald-500"></span> e.Firma Vigente · RFC PEAJ890521XXX
                            </span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800">
                                <span class="text-[11px] text-slate-500 block">Alcance seleccionado</span>
                                <span class="text-sm font-bold text-slate-900 dark:text-white mt-1 block">Emitidos y Recibidos</span>
                            </div>
                            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800">
                                <span class="text-[11px] text-slate-500 block">Formato</span>
                                <span class="text-sm font-bold text-slate-900 dark:text-white mt-1 block">XML completos (CFDI 4.0)</span>
                            </div>
                            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800">
                                <span class="text-[11px] text-slate-500 block">Periodo</span>
                                <span class="text-sm font-bold text-slate-900 dark:text-white mt-1 block">Mes actual (Vigentes)</span>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div class="text-xs text-emerald-800 dark:text-emerald-200">
                                <strong>Descarga completada (SAT #5000):</strong> 42 CFDIs emitidos y 18 recibidos importados automáticamente.
                            </div>
                            <span class="font-mono text-[11px] font-bold text-emerald-700 dark:text-emerald-300">100% Sincronizado</span>
                        </div>
                    </div>

                    <!-- Vista 2: Resumen ISR / IVA -->
                    <div x-show="mockupTab === 'resumen'" x-cloak class="p-6 sm:p-8 space-y-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Motor Art. 106 LISR &amp; RESICO</span>
                                <h3 class="text-lg font-extrabold text-slate-900 dark:text-white">Resumen Fiscal del Periodo</h3>
                            </div>
                            <span class="text-xs font-mono text-slate-500 dark:text-slate-400">Cálculo en tiempo real sobre CFDIs vigentes</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800">
                                <span class="text-xs text-slate-500 block">Ingresos Cobrados</span>
                                <span class="text-xl font-black font-mono text-slate-900 dark:text-white mt-1 block">$150,000.00</span>
                                <span class="text-[11px] text-blue-600 dark:text-blue-400 mt-1 block">42 facturas emitidas</span>
                            </div>
                            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800">
                                <span class="text-xs text-slate-500 block">Deducciones Autorizadas</span>
                                <span class="text-xl font-black font-mono text-slate-900 dark:text-white mt-1 block">$85,000.00</span>
                                <span class="text-[11px] text-rose-600 dark:text-rose-400 mt-1 block">18 gastos deducibles</span>
                            </div>
                            <div class="p-4 rounded-2xl bg-emerald-500/10 border border-emerald-500/30">
                                <span class="text-xs text-emerald-700 dark:text-emerald-300 font-semibold block">Impuestos Estimados</span>
                                <span class="text-xl font-black font-mono text-emerald-600 dark:text-emerald-400 mt-1 block">$19,240.00</span>
                                <span class="text-[11px] text-emerald-700/80 dark:text-emerald-300/80 mt-1 block">ISR + IVA definitivo</span>
                            </div>
                            <div class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800">
                                <span class="text-xs text-slate-500 block">Retenciones ISR</span>
                                <span class="text-xl font-black font-mono text-amber-600 dark:text-amber-400 mt-1 block">-$5,000.00</span>
                                <span class="text-[11px] text-slate-500 mt-1 block">Acreditable a tu favor</span>
                            </div>
                        </div>
                    </div>

                    <!-- Vista 3: Bóveda XML / PDF -->
                    <div x-show="mockupTab === 'boveda'" x-cloak class="p-6 sm:p-8 space-y-5">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div>
                                <span class="text-[11px] font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Almacenamiento Privado por RFC</span>
                                <h3 class="text-lg font-extrabold text-slate-900 dark:text-white">Bóveda de Comprobantes CFDI 4.0</h3>
                            </div>
                            <span class="text-xs font-mono text-slate-500 dark:text-slate-400">XML original SAT + Representación PDF</span>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs">
                                <thead class="text-slate-500 border-b border-slate-200 dark:border-slate-800">
                                    <tr>
                                        <th class="py-2 pr-4">Tipo</th>
                                        <th class="py-2 pr-4">Folio</th>
                                        <th class="py-2 pr-4">Emisor / Receptor</th>
                                        <th class="py-2 pr-4 text-right">Total MXN</th>
                                        <th class="py-2 text-right">Archivos</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-200 dark:divide-slate-800 text-slate-700 dark:text-slate-300">
                                    <tr>
                                        <td class="py-3 pr-4"><span class="px-2 py-0.5 rounded-full bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 font-bold">Ingreso</span></td>
                                        <td class="py-3 pr-4 font-mono font-bold">FAC-00142</td>
                                        <td class="py-3 pr-4">BBVA MEXICO SA</td>
                                        <td class="py-3 pr-4 text-right font-mono font-bold">$17,400.00</td>
                                        <td class="py-3 text-right space-x-1.5">
                                            <span class="px-2 py-1 rounded bg-slate-100 dark:bg-slate-800 font-mono font-bold">XML</span>
                                            <span class="px-2 py-1 rounded bg-blue-500/15 text-blue-600 dark:text-blue-400 font-mono font-bold">PDF</span>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="py-3 pr-4"><span class="px-2 py-0.5 rounded-full bg-rose-500/15 text-rose-700 dark:text-rose-300 font-bold">Gasto</span></td>
                                        <td class="py-3 pr-4 font-mono font-bold">GTO-00518</td>
                                        <td class="py-3 pr-4">AMAZON WEB SERVICES MEXICO</td>
                                        <td class="py-3 pr-4 text-right font-mono font-bold">$4,872.00</td>
                                        <td class="py-3 text-right space-x-1.5">
                                            <span class="px-2 py-1 rounded bg-slate-100 dark:bg-slate-800 font-mono font-bold">XML</span>
                                            <span class="px-2 py-1 rounded bg-blue-500/15 text-blue-600 dark:text-blue-400 font-mono font-bold">PDF</span>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Perfiles: Cliente Solitario vs Contadores y Despachos -->
    <section id="perfiles" class="py-16 lg:py-24 border-t border-slate-200 dark:border-slate-900 bg-white/70 dark:bg-slate-900/40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            <div class="text-center max-w-2xl mx-auto space-y-3">
                <span class="text-xs font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Sistema fiscal para despachos contables y personas físicas en México</span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white">Beneficios claros según tu operación</h2>
                <p class="text-slate-600 dark:text-slate-400 text-sm sm:text-base">
                    Alterna entre la vista de contribuyente independiente o la de contador y despacho contable.
                </p>

                <div class="inline-flex p-1.5 rounded-2xl bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 mt-4">
                    <button type="button"
                            @click="perfil = 'solitario'"
                            :class="perfil === 'solitario' ? 'bg-emerald-600 dark:bg-emerald-500 text-white dark:text-slate-950 shadow-md' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                            class="px-5 py-2.5 rounded-xl text-sm font-bold transition-all cursor-pointer">
                        Contribuyente Independiente
                    </button>
                    <button type="button"
                            @click="perfil = 'despacho'"
                            :class="perfil === 'despacho' ? 'bg-emerald-600 dark:bg-emerald-500 text-white dark:text-slate-950 shadow-md' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                            class="px-5 py-2.5 rounded-xl text-sm font-bold transition-all cursor-pointer">
                        Contadores y Despachos
                    </button>
                </div>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Card 1: Contribuyente Independiente -->
                <div :class="perfil === 'solitario' ? 'border-emerald-500/70 ring-2 ring-emerald-500/20 bg-white dark:bg-slate-900 shadow-lg' : 'border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-slate-900/60 opacity-85'"
                     class="rounded-3xl border p-8 transition-all duration-300 flex flex-col justify-between space-y-6">
                    <div class="space-y-5">
                        <div class="flex items-center justify-between gap-4">
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">
                                Por tu cuenta · Persona Física
                            </span>
                            <span class="text-xs text-slate-500 dark:text-slate-400 font-mono">RESICO · Act. Empresarial</span>
                        </div>

                        <div>
                            <h3 class="text-2xl font-extrabold text-slate-900 dark:text-white">Prepara tus impuestos sin depender de terceros</h3>
                            <p class="text-sm text-slate-600 dark:text-slate-400 mt-2">
                                Ideal para freelancers, profesionistas, consultores y pequeños negocios que quieren claridad total sobre cuánto corresponde pagar al SAT cada mes.
                            </p>
                        </div>

                        <ul class="space-y-3.5 text-sm text-slate-700 dark:text-slate-200">
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Carga única de e.Firma y CSD:</strong> valida vigencia, RFC y par de llaves automáticamente con almacenamiento cifrado por usuario.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Sincronización directa con el SAT:</strong> descarga tus facturas emitidas (ingresos) y recibidas (gastos) vía WebService SOAP oficial por mes o rango.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Hoja de trabajo en 3 pasos:</strong> revisa tus comprobantes, obtén el cálculo oficial de ISR/IVA listo para capturar en el portal DyP del SAT y resguarda tu acuse.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Factura Global CFDI 4.0:</strong> prepara ventas al público en general con tu CSD activo y descarga PDF y XML al instante.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                        <span>Sin configuraciones complejas</span>
                        <span class="text-emerald-600 dark:text-emerald-400 font-semibold">Listo en 5 minutos</span>
                    </div>
                </div>

                <!-- Card 2: Contadores y Despachos -->
                <div :class="perfil === 'despacho' ? 'border-emerald-500/70 ring-2 ring-emerald-500/20 bg-white dark:bg-slate-900 shadow-lg' : 'border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-slate-900/60 opacity-85'"
                     class="rounded-3xl border p-8 transition-all duration-300 flex flex-col justify-between space-y-6">
                    <div class="space-y-5">
                        <div class="flex items-center justify-between gap-4">
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-500/15 text-blue-700 dark:text-blue-300 border border-blue-500/30">
                                Contadores y Despachos Contables
                            </span>
                            <span class="text-xs text-slate-500 dark:text-slate-400 font-mono">Multi-RFC · Bóveda por Cliente</span>
                        </div>

                        <div>
                            <h3 class="text-2xl font-extrabold text-slate-900 dark:text-white">Multiplica la productividad de tu despacho</h3>
                            <p class="text-sm text-slate-600 dark:text-slate-400 mt-2">
                                Pensado para contadores independientes y firmas que gestionan declaraciones mensuales, descargas masivas y cierres de múltiples clientes.
                            </p>
                        </div>

                        <ul class="space-y-3.5 text-sm text-slate-700 dark:text-slate-200">
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-blue-500/20 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Credenciales aisladas por cliente:</strong> cada cuenta almacena su propia FIEL, CSD y bóveda privada de XMLs sin mezclar información.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-blue-500/20 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Descarga masiva selectiva:</strong> elige descargar solo Emitidos, solo Recibidos o Ambos, en XML completo o Metadatos rápidos.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-blue-500/20 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Resumen Fiscal y control de deducibilidad:</strong> filtra automáticamente CFDIs cancelados, clasifica gastos deducibles y visualiza históricos de 6 meses.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-blue-500/20 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Hojas de trabajo y resguardo para el cliente:</strong> genera representaciones impresas PDF de CFDI 4.0, prepara papeles de trabajo exactos para DyP y centraliza acuses oficiales.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between text-xs text-slate-500 dark:text-slate-400">
                        <span>Ahorra horas de captura manual</span>
                        <span class="text-blue-600 dark:text-blue-400 font-semibold">Cierres mensuales ágiles</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Planes y Precios -->
    <section id="planes" class="py-16 lg:py-24 border-t border-slate-200 dark:border-slate-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            <div class="text-center max-w-3xl mx-auto space-y-3">
                <span class="text-xs font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Planes Anuales en MXN</span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white">Paga solo por los RFCs que necesitas administrar</h2>
                <p class="text-sm font-semibold text-emerald-700 dark:text-emerald-300 bg-emerald-500/10 border border-emerald-500/25 inline-flex items-center gap-2 px-4 py-1.5 rounded-full">
                    Precios en MXN con IVA incluido · Factura CFDI 4.0 deducible inmediata
                </p>
                <p class="text-slate-600 dark:text-slate-400 text-sm sm:text-base">
                    Todos los planes incluyen cálculo de declaraciones, descarga y gestión de CFDIs 4.0 y bóveda documental.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-6">
                @foreach($plans as $plan)
                    <div class="relative rounded-3xl p-7 flex flex-col justify-between transition-all {{ $plan->is_popular ? 'bg-white dark:bg-slate-900 border-2 border-emerald-500 ring-4 ring-emerald-500/15 shadow-2xl' : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm' }}">
                        @if($plan->is_popular)
                            <span class="absolute -top-3.5 left-1/2 -translate-x-1/2 px-3.5 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider bg-emerald-500 text-white dark:text-slate-950 shadow">
                                Más popular
                            </span>
                        @endif

                        <div class="space-y-5">
                            <div>
                                <h3 class="text-xl font-extrabold text-slate-900 dark:text-white">{{ $plan->name }}</h3>
                                <p class="text-xs font-bold text-emerald-600 dark:text-emerald-400 mt-1">
                                    {{ $plan->max_rfcs === 1 ? '1 RFC incluido' : "Hasta {$plan->max_rfcs} RFCs" }}
                                    @if($plan->allows_extra_rfcs)
                                        <span class="text-slate-500 dark:text-slate-400 font-normal">(+ paquetes de 5 RFCs por $1,490 MXN/año)</span>
                                    @endif
                                </p>
                            </div>

                            <div class="pb-4 border-b border-slate-200 dark:border-slate-800">
                                <div class="flex items-baseline gap-1.5">
                                    <span class="text-3xl font-black text-slate-900 dark:text-white font-mono">${{ number_format((float) $plan->price_annual_mxn, 0) }}</span>
                                    <span class="text-xs text-slate-500 dark:text-slate-400">MXN / año</span>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                                    Equivalente a ~${{ number_format((float) $plan->price_monthly_mxn, 0) }} MXN / mes
                                </p>
                            </div>

                            <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">{{ $plan->target_audience }}</p>

                            <ul class="space-y-2.5 text-xs text-slate-700 dark:text-slate-300">
                                @foreach(($plan->features_json ?? []) as $feature)
                                    <li class="flex items-start gap-2">
                                        <span class="text-emerald-600 dark:text-emerald-400 font-bold">✓</span>
                                        <span>{{ $feature }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </div>

                        <div class="pt-6 space-y-2 text-center">
                            <a href="{{ route('register', ['plan' => $plan->slug]) }}"
                               class="w-full inline-flex items-center justify-center px-5 py-3 rounded-xl font-bold text-sm transition-all {{ $plan->is_popular ? 'bg-emerald-600 hover:bg-emerald-500 text-white shadow-lg shadow-emerald-500/25' : 'bg-slate-900 dark:bg-slate-800 hover:bg-emerald-600 text-white' }}">
                                Contratar plan
                            </a>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                Garantía de satisfacción de 14 días
                            </p>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="max-w-3xl mx-auto p-4 rounded-2xl bg-slate-100 dark:bg-slate-900/70 border border-slate-200 dark:border-slate-800 text-center space-y-1.5">
                <p class="text-xs font-semibold text-slate-800 dark:text-slate-200">
                    Garantía de satisfacción de 14 días en todos los planes · ¿Prefieres una demo guiada para tu despacho?
                    <a href="mailto:soporte@easytax.axiacorehub.com?subject=Solicitar%20demo%20guiada%20easyTax" class="text-emerald-600 dark:text-emerald-400 underline font-bold">Solicitar demo guiada</a>
                </p>
                <p class="text-xs text-slate-500 dark:text-slate-400">
                    ¿Eres contribuyente y manejas tu RFC personal y el de tu empresa? No necesitas ser contador; elige el plan según el número de RFCs que quieras administrar. Paquete adicional de +5 RFCs en Plan Despacho: <strong>$1,490 MXN / año</strong> (IVA incluido).
                </p>
            </div>
        </div>
    </section>

    <!-- Funcionalidades Core -->
    <section id="funcionalidades" class="py-16 lg:py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            <div class="text-center max-w-2xl mx-auto space-y-3">
                <span class="text-xs font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Capacidades Reales</span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white">Todo el ciclo fiscal SAT en un solo lugar</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 space-y-3 shadow-sm">
                    <div class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-lg">01</div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Validación Real de FIEL y CSD</h3>
                    <p class="text-sm text-slate-600 dark:text-slate-400">Verifica vigencia, correspondencia .cer/.key, tipo de certificado y coincidencia de RFC antes de guardar.</p>
                </div>

                <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 space-y-3 shadow-sm">
                    <div class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-lg">02</div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">WebService Oficial del SAT</h3>
                    <p class="text-sm text-slate-600 dark:text-slate-400">Solicitudes firmadas con e.Firma, verificación de paquetes listos e importación automática de XMLs y metadatos.</p>
                </div>

                <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 space-y-3 shadow-sm">
                    <div class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-lg">03</div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Resumen Fiscal en Tiempo Real</h3>
                    <p class="text-sm text-slate-600 dark:text-slate-400">Tablero dinámico ajustado a tus CFDIs vigentes, retenciones de ISR/IVA, IVA acreditable y comparativa de 6 meses.</p>
                </div>

                <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 space-y-3 shadow-sm">
                    <div class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-lg">04</div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Asistente de Declaración</h3>
                    <p class="text-sm text-slate-600 dark:text-slate-400">Cálculo con tablas oficiales Art. 106 LISR y RESICO Art. 113-E, acumulado anual y hoja de trabajo lista para el portal DyP del SAT.</p>
                </div>

                <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 space-y-3 shadow-sm">
                    <div class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-lg">05</div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Factura Global Mensual</h3>
                    <p class="text-sm text-slate-600 dark:text-slate-400">Genera el CFDI 4.0 de público en general (XAXX010101000) con tu número de serie CSD en segundos.</p>
                </div>

                <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 space-y-3 shadow-sm">
                    <div class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-600 dark:text-emerald-400 flex items-center justify-center font-bold text-lg">06</div>
                    <h3 class="text-lg font-bold text-slate-900 dark:text-white">Bóveda Privada XML y PDF</h3>
                    <p class="text-sm text-slate-600 dark:text-slate-400">Almacenamiento aislado por usuario para descargar el XML original del SAT o su representación impresa PDF.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Simulador Interactivo / Resumen Fiscal -->
    <section id="simulador" class="py-16 lg:py-24 border-t border-slate-200 dark:border-slate-900 bg-white/70 dark:bg-slate-900/40">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 p-6 sm:p-10 shadow-xl space-y-8">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-200 dark:border-slate-800 pb-6">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Vista Previa Interactiva</span>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-slate-900 dark:text-white mt-1">Resumen Fiscal Estimado</h2>
                        <p class="text-sm text-slate-600 dark:text-slate-400">Simula cómo easyTax calcula tus impuestos según tu régimen fiscal.</p>
                    </div>

                    <div class="inline-flex p-1 rounded-xl bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-800">
                        <button type="button"
                                @click="regimen = 'actividad_empresarial'"
                                :class="regimen === 'actividad_empresarial' ? 'bg-emerald-600 dark:bg-emerald-500 text-white dark:text-slate-950 font-bold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                                class="px-4 py-2 rounded-lg text-xs transition-all cursor-pointer">
                            Act. Empresarial
                        </button>
                        <button type="button"
                                @click="regimen = 'resico'"
                                :class="regimen === 'resico' ? 'bg-emerald-600 dark:bg-emerald-500 text-white dark:text-slate-950 font-bold' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                                class="px-4 py-2 rounded-lg text-xs transition-all cursor-pointer">
                            RESICO
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">Ingresos del Mes ($ MXN)</label>
                        <input type="number" x-model.number="ingresos" min="0" step="1000"
                               class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-mono text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">Gastos Deducibles ($ MXN)</label>
                        <input type="number" x-model.number="deducciones" min="0" step="1000"
                               class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-mono text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1.5">Retenciones ISR ($ MXN)</label>
                        <input type="number" x-model.number="retenciones" min="0" step="500"
                               class="w-full px-4 py-3 rounded-xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 text-slate-900 dark:text-white font-mono text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                    <div class="p-5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800">
                        <span class="text-xs text-slate-500 dark:text-slate-400 block">ISR Estimado</span>
                        <span class="text-2xl font-extrabold text-slate-900 dark:text-white font-mono mt-1 block" x-text="money(calcular().isr)"></span>
                    </div>
                    <div class="p-5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800">
                        <span class="text-xs text-slate-500 dark:text-slate-400 block">IVA a Pagar</span>
                        <span class="text-2xl font-extrabold text-slate-900 dark:text-white font-mono mt-1 block" x-text="money(calcular().iva)"></span>
                    </div>
                    <div class="p-5 rounded-2xl bg-emerald-500/10 border border-emerald-500/40">
                        <span class="text-xs text-emerald-700 dark:text-emerald-300 font-semibold block">Total Contribuciones SAT</span>
                        <span class="text-2xl font-extrabold text-emerald-600 dark:text-emerald-400 font-mono mt-1 block" x-text="money(calcular().total)"></span>
                    </div>
                </div>

                <!-- CTA de conversión post-simulador -->
                <div class="mt-6 p-5 sm:p-6 rounded-2xl bg-emerald-600/10 dark:bg-emerald-500/10 border border-emerald-500/30 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <p class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                            ¿Quieres este cálculo en automático cada mes con tus XML reales del SAT?
                        </p>
                        <p class="text-xs text-slate-600 dark:text-slate-300 mt-0.5">
                            Conecta tu e.Firma una sola vez y deja que easyTax descargue y clasifique tus CFDIs por ti.
                        </p>
                    </div>
                    <a href="#planes"
                       class="shrink-0 inline-flex items-center justify-center gap-2 px-6 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 dark:bg-emerald-500 dark:hover:bg-emerald-400 text-white dark:text-slate-950 font-bold text-sm shadow-lg shadow-emerald-500/20 transition-all">
                        Elegir mi plan →
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Seguridad Bancaria y Pasarelas de Pago -->
    <section id="seguridad" class="py-16 lg:py-24 border-t border-slate-200 dark:border-slate-900">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            <div class="rounded-3xl bg-slate-900 dark:bg-slate-900/90 border border-slate-800 p-8 sm:p-12 text-white shadow-2xl space-y-10">
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-6 border-b border-slate-800 pb-8">
                    <div class="max-w-2xl space-y-2">
                        <span class="inline-flex items-center gap-2 text-xs font-bold uppercase tracking-widest text-emerald-400">
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                            </svg>
                            Arquitectura Zero-Trust Fiscal
                        </span>
                        <h2 class="text-2xl sm:text-4xl font-extrabold text-white">Seguridad Bancaria para tu e.Firma</h2>
                        <p class="text-sm sm:text-base text-slate-300">
                            Sabemos que tus archivos <code class="font-mono text-emerald-300">.cer</code> y <code class="font-mono text-emerald-300">.key</code> son la llave de tu identidad fiscal. Por eso protegemos cada credencial bajo estándares de nivel bancario.
                        </p>
                    </div>
                    <div class="shrink-0">
                        <a href="{{ route('legal.security') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl border border-emerald-500/40 bg-emerald-500/10 text-emerald-300 hover:bg-emerald-500/20 text-xs font-bold transition-all">
                            Ver Política de Seguridad →
                        </a>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div class="p-6 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-2.5">
                        <div class="w-10 h-10 rounded-xl bg-emerald-500/15 text-emerald-400 flex items-center justify-center font-mono font-bold text-xs">AES</div>
                        <h3 class="text-base font-bold text-white">Cifrado AES-256</h3>
                        <p class="text-xs text-slate-400 leading-relaxed">
                            Las contraseñas de tu e.Firma y CSD se cifran con algoritmo AES-256-CBC antes de guardarse en la base de datos.
                        </p>
                    </div>

                    <div class="p-6 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-2.5">
                        <div class="w-10 h-10 rounded-xl bg-blue-500/15 text-blue-400 flex items-center justify-center font-mono font-bold text-xs">RFC</div>
                        <h3 class="text-base font-bold text-white">Aislamiento por RFC</h3>
                        <p class="text-xs text-slate-400 leading-relaxed">
                            Cada certificado, llave privada y XML descargado vive en almacenamiento privado aislado por usuario y RFC, inaccesible desde la web pública.
                        </p>
                    </div>

                    <div class="p-6 rounded-2xl bg-slate-950/70 border border-slate-800 space-y-2.5">
                        <div class="w-10 h-10 rounded-xl bg-amber-500/15 text-amber-400 flex items-center justify-center font-mono font-bold text-xs">0%</div>
                        <h3 class="text-base font-bold text-white">Cero claves en texto plano</h3>
                        <p class="text-xs text-slate-400 leading-relaxed">
                            Nunca almacenamos, imprimimos ni exponemos contraseñas en texto plano en archivos de registro o respuestas de la API.
                        </p>
                    </div>
                </div>

                <!-- Pasarelas de Pago -->
                <div class="pt-6 border-t border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-6">
                    <span class="text-xs font-semibold uppercase tracking-wider text-slate-400">
                        Pagos seguros procesados con certificación PCI-DSS mediante:
                    </span>
                    <div class="flex flex-wrap items-center gap-4">
                        <!-- Stripe Logo Badge -->
                        <div class="inline-flex items-center gap-2.5 px-4 py-2 rounded-xl bg-slate-950 border border-slate-800" aria-label="Stripe">
                            <svg class="h-5 w-auto text-[#635BFF]" viewBox="0 0 60 25" fill="currentColor" role="img" aria-label="Stripe">
                                <path d="M59.64 14.28h-8.06c.19 1.93 1.6 2.55 3.2 2.55 1.64 0 2.96-.37 4.05-.95v3.32a8.33 8.33 0 0 1-4.56 1.1c-4.01 0-6.83-2.5-6.83-7.48 0-4.19 2.39-7.52 6.3-7.52 3.92 0 5.96 3.28 5.96 7.5 0 .4-.04 1.26-.06 1.48zm-5.92-5.62c-1.03 0-2.17.73-2.17 2.58h4.25c0-1.85-1.07-2.58-2.08-2.58zM40.95 20.3c-1.44 0-2.32-.6-2.9-1.04l-.02 4.63-4.12.87V5.57h3.76l.08 1.02a4.7 4.7 0 0 1 3.23-1.29c2.9 0 5.62 2.6 5.62 7.4 0 5.23-2.7 7.6-5.65 7.6zM40 8.95c-.95 0-1.54.34-1.97.81l.02 6.12c.4.44.98.78 1.95.78 1.52 0 2.54-1.65 2.54-3.87 0-2.15-1.04-3.84-2.54-3.84zM28.24 5.57h4.13v14.44h-4.13V5.57zm0-4.7L32.37 0v3.36l-4.13.88V.88zm-4.32 9.35v9.79H19.8V5.57h3.7l.12 1.22c1-1.77 3.07-1.41 3.62-1.22v3.79c-.52-.17-2.29-.43-3.32.86zm-8.55 4.72c0 2.43 2.6 1.68 3.12 1.46v3.36c-.55.3-1.54.54-2.89.54a4.15 4.15 0 0 1-4.27-4.24l.01-13.17 4.02-.86v3.54h3.14V9.1h-3.13v5.85zm-4.91.7c0 2.97-2.31 4.66-5.73 4.66a11.2 11.2 0 0 1-4.46-.93v-3.93c1.38.75 3.1 1.31 4.46 1.31.92 0 1.53-.24 1.53-1C6.26 13.77 0 14.51 0 9.95 0 7.04 2.28 5.3 5.62 5.3c1.36 0 2.72.2 4.09.75v3.88a9.23 9.23 0 0 0-4.1-1.06c-.86 0-1.44.25-1.44.9 0 1.85 6.29.97 6.29 5.88z"/>
                            </svg>
                            <span class="text-xs text-slate-400">Tarjetas</span>
                        </div>

                        <!-- Mercado Pago Logo Badge -->
                        <div class="inline-flex items-center gap-2.5 px-4 py-2 rounded-xl bg-slate-950 border border-slate-800" aria-label="Mercado Pago">
                            <svg class="h-5 w-5 text-[#00B1EA]" viewBox="0 0 24 24" fill="currentColor" role="img" aria-label="Mercado Pago">
                                <path d="M12 2C6.48 2 2 5.58 2 10c0 2.22 1.12 4.22 2.93 5.66L4 21l4.86-2.43c1 .28 2.05.43 3.14.43 5.52 0 10-3.58 10-8s-4.48-9-10-9zm-3.5 9.5c-.83 0-1.5-.67-1.5-1.5S7.67 8.5 8.5 8.5s1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm7 0c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>
                            </svg>
                            <span class="text-xs font-extrabold text-[#00B1EA]">mercado<span class="text-white">pago</span></span>
                            <span class="text-[11px] text-slate-400">SPEI · OXXO</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Testimonios y Prueba Social -->
    <section id="testimonios" class="py-16 lg:py-20 border-t border-slate-200 dark:border-slate-900 bg-white/70 dark:bg-slate-900/40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="text-center max-w-2xl mx-auto space-y-2">
                <span class="text-xs font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Prueba Social</span>
                <h2 class="text-3xl font-extrabold text-slate-900 dark:text-white">Lo que dicen contribuyentes y contadores</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between space-y-4">
                    <p class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
                        "Antes tardaba medio día bajando XMLs del portal del SAT uno por uno. Ahora en RESICO descargo todo el mes con mi e.Firma y reviso mi ISR exacto en cinco minutos."
                    </p>
                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800">
                        <p class="text-sm font-bold text-slate-900 dark:text-white">Alejandro Mendoza</p>
                        <p class="text-xs text-slate-500">Consultor TI (RESICO) · Ciudad de México</p>
                    </div>
                </div>

                <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between space-y-4">
                    <p class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
                        "Llevo 8 clientes en el Plan Profesional. Tener las FIEL aisladas por RFC y el cálculo acumulativo del Art. 106 LISR me ahorró horas de hojas de cálculo cada cierre."
                    </p>
                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800">
                        <p class="text-sm font-bold text-slate-900 dark:text-white">C.P. Laura Hernández</p>
                        <p class="text-xs text-slate-500">Contadora Independiente · Guadalajara, Jal.</p>
                    </div>
                </div>

                <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between space-y-4">
                    <p class="text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
                        "Apreciamos que easyTax no venda promesas irreales: se conecta directo al WebService del SAT para descargar XMLs y prepara el papel de trabajo exacto para DyP."
                    </p>
                    <div class="pt-3 border-t border-slate-200 dark:border-slate-800">
                        <p class="text-sm font-bold text-slate-900 dark:text-white">Despacho Morales &amp; Asociados</p>
                        <p class="text-xs text-slate-500">Despacho Contable (25+ RFCs) · Monterrey, N.L.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Preguntas Frecuentes (FAQ) con Schema.org FAQPage -->
    <section id="faq" class="py-16 lg:py-24 border-t border-slate-200 dark:border-slate-900" x-data="{ openFaq: 0 }">
        <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="text-center space-y-2">
                <span class="text-xs font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Resuelve tus dudas</span>
                <h2 class="text-3xl font-extrabold text-slate-900 dark:text-white">Preguntas Frecuentes</h2>
            </div>

            @php
                $faqs = [
                    [
                        'q' => '¿Cómo protege easyTax mi e.Firma (FIEL) y mi CSD?',
                        'a' => 'Tus archivos .cer y .key se almacenan en directorios privados inaccesibles desde la web y aislados por usuario y RFC. Todas las contraseñas se cifran con AES-256-CBC antes de guardarse en la base de datos y nunca se registran en texto plano.',
                    ],
                    [
                        'q' => '¿easyTax presenta la declaración directo en el SAT o prepara la hoja de trabajo?',
                        'a' => 'El SAT no ofrece un API público para enviar declaraciones mensuales desde aplicaciones de terceros. easyTax se conecta al WebService oficial SOAP del SAT para descargar tus XMLs, calcula exactamente tus impuestos (Art. 106 LISR acumulado y RESICO) y genera la hoja de trabajo lista para capturar en el portal DyP del SAT, además de resguardar tu acuse PDF y línea de captura.',
                    ],
                    [
                        'q' => '¿Con qué regímenes fiscales del SAT es compatible?',
                        'a' => 'Es compatible con Personas Físicas en Actividad Empresarial y Profesional (612), RESICO (626), Arrendamiento (606), Sueldos y Salarios (605) y Personas Morales (601) para gestión multi-RFC.',
                    ],
                    [
                        'q' => '¿Puedo facturar (CFDI 4.0) mi suscripción a easyTax?',
                        'a' => 'Sí. Todos los precios incluyen IVA y son 100% deducibles. Puedes solicitar tu factura CFDI 4.0 directamente en el checkout o desde tu panel en Mis Pagos durante el mismo mes calendario en que realizaste el pago.',
                    ],
                    [
                        'q' => '¿Puedo cambiar de plan o agregar más RFCs después?',
                        'a' => 'Sí. Puedes hacer upgrade de plan en cualquier momento desde tu panel en Facturación y Pagos, y en el Plan Despacho puedes sumar paquetes adicionales de +5 RFCs por $1,490 MXN al año.',
                    ],
                    [
                        'q' => '¿Qué pasa con los CFDIs cancelados y la vigencia de mis certificados?',
                        'a' => 'El sistema excluye automáticamente los comprobantes con estado cancelado en el cálculo de ingresos, deducciones e impuestos, y valida criptográficamente la vigencia y RFC de tu FIEL y CSD antes de guardarlos.',
                    ],
                ];
            @endphp

            <div class="space-y-3">
                @foreach($faqs as $idx => $faq)
                    <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 overflow-hidden">
                        <button type="button"
                                @click="openFaq = openFaq === {{ $idx }} ? -1 : {{ $idx }}"
                                class="w-full px-6 py-4 text-left flex items-center justify-between gap-4 cursor-pointer">
                            <span class="font-bold text-sm sm:text-base text-slate-900 dark:text-white">{{ $faq['q'] }}</span>
                            <span class="text-emerald-600 dark:text-emerald-400 font-bold text-lg shrink-0" x-text="openFaq === {{ $idx }} ? '−' : '+'"></span>
                        </button>
                        <div x-show="openFaq === {{ $idx }}" x-cloak class="px-6 pb-5 text-sm text-slate-600 dark:text-slate-300 leading-relaxed">
                            {{ $faq['a'] }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <script type="application/ld+json">
            {!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'FAQPage',
                'mainEntity' => collect($faqs)->map(fn ($f) => [
                    '@type' => 'Question',
                    'name' => $f['q'],
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => $f['a'],
                    ],
                ])->values()->all(),
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
        </script>
    </section>

    <!-- Footer -->
    <footer class="border-t border-slate-200 dark:border-slate-800/80 py-14 bg-white/60 dark:bg-slate-950">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8">
                <div class="md:col-span-2 space-y-2">
                    <span class="text-lg font-extrabold text-slate-900 dark:text-white">easyTax</span>
                    <p class="text-xs text-slate-600 dark:text-slate-400 max-w-md leading-relaxed">
                        Gestión fiscal inteligente para contribuyentes, contadores y despachos contables en México.
                    </p>
                    <p class="text-xs font-semibold text-slate-700 dark:text-slate-300 pt-1">
                        Razón Social: AxiaCore Hub S.A.S. de C.V. · México
                    </p>
                </div>

                <div class="space-y-2.5">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white">Legal y Seguridad</h4>
                    <ul class="space-y-2 text-xs text-slate-600 dark:text-slate-400">
                        <li><a href="{{ route('legal.privacy') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">Aviso de Privacidad</a></li>
                        <li><a href="{{ route('legal.terms') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">Términos de Servicio</a></li>
                        <li><a href="{{ route('legal.security') }}" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">Política de Seguridad</a></li>
                    </ul>
                </div>

                <div class="space-y-2.5">
                    <h4 class="text-xs font-bold uppercase tracking-wider text-slate-900 dark:text-white">Soporte</h4>
                    <ul class="space-y-2 text-xs text-slate-600 dark:text-slate-400">
                        <li>
                            <a href="mailto:soporte@easytax.axiacorehub.com" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">
                                soporte@easytax.axiacorehub.com
                            </a>
                        </li>
                        <li>
                            <a href="https://wa.me/525500000000?text=Hola%2C%20necesito%20soporte%20con%20easyTax" target="_blank" rel="noopener noreferrer" class="hover:text-emerald-600 dark:hover:text-emerald-400 transition-colors">
                                WhatsApp Soporte (+52 55 0000 0000)
                            </a>
                        </li>
                    </ul>
                </div>
            </div>

            <div class="pt-6 border-t border-slate-200 dark:border-slate-800/80 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-slate-500 dark:text-slate-400">
                <span>© {{ now()->year }} easyTax · AxiaCore Hub S.A.S. de C.V. Todos los derechos reservados.</span>
                <div>
                    @auth
                        <a href="{{ url('/admin') }}" class="font-bold text-emerald-600 dark:text-emerald-400 hover:underline">Ir al Panel Fiscal</a>
                    @else
                        <a href="{{ route('filament.admin.auth.login') }}" class="font-semibold hover:text-emerald-600 dark:hover:text-emerald-400">Iniciar sesión</a>
                    @endauth
                </div>
            </div>
        </div>
    </footer>
</body>
</html>
