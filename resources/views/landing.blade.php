<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>easyTax — Gestión Fiscal SAT para Contribuyentes y Despachos Contables</title>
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
                       class="inline-flex items-center gap-2 px-4 sm:px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 dark:bg-emerald-500 dark:hover:bg-emerald-400 text-white dark:text-slate-950 font-bold text-sm shadow-lg shadow-emerald-500/20 transition-all">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span class="hidden sm:inline">Acceso al Panel (Solo Registrados)</span>
                        <span class="sm:hidden">Acceder</span>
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
                    Tus declaraciones SAT bajo control,
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-600 to-teal-500 dark:from-emerald-400 dark:to-teal-300">
                        solo o para todo tu despacho
                    </span>
                </h1>

                <p class="text-lg text-slate-600 dark:text-slate-300 leading-relaxed max-w-2xl mx-auto">
                    Descarga tus CFDIs emitidos y recibidos directamente del SAT con tu e.Firma, calcula ISR e IVA al instante y emite declaraciones mensuales y Facturas Globales sin hojas de cálculo interminables.
                </p>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-4 pt-2">
                    @auth
                        <a href="{{ url('/admin') }}"
                           class="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 dark:bg-emerald-500 dark:hover:bg-emerald-400 text-white dark:text-slate-950 font-bold text-base shadow-xl shadow-emerald-500/25 transition-all flex items-center justify-center gap-2">
                            Entrar a mi Panel Fiscal
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>
                    @else
                        <a href="{{ route('filament.admin.auth.login') }}"
                           class="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 dark:bg-emerald-500 dark:hover:bg-emerald-400 text-white dark:text-slate-950 font-bold text-base shadow-xl shadow-emerald-500/25 transition-all flex items-center justify-center gap-2">
                            Iniciar Sesión en el Panel
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>
                    @endauth

                    <a href="#perfiles"
                       class="w-full sm:w-auto px-7 py-3.5 rounded-xl border border-slate-300 dark:border-slate-700 hover:border-emerald-500/60 bg-white dark:bg-slate-900/70 text-slate-800 dark:text-slate-200 font-semibold text-base transition-all text-center">
                        Explorar Beneficios
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Perfiles: Cliente Solitario vs Contadores y Despachos -->
    <section id="perfiles" class="py-16 lg:py-24 border-t border-slate-200 dark:border-slate-900 bg-white/70 dark:bg-slate-900/40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            <div class="text-center max-w-2xl mx-auto space-y-3">
                <span class="text-xs font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Diseñado para dos mundos</span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-slate-900 dark:text-white">Beneficios claros según tu operación</h2>
                <p class="text-slate-600 dark:text-slate-400 text-sm sm:text-base">
                    Alterna entre la vista de contribuyente independiente o la de contador y despacho contable.
                </p>

                <div class="inline-flex p-1.5 rounded-2xl bg-slate-100 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 mt-4">
                    <button type="button"
                            @click="perfil = 'solitario'"
                            :class="perfil === 'solitario' ? 'bg-emerald-600 dark:bg-emerald-500 text-white dark:text-slate-950 shadow-md' : 'text-slate-600 dark:text-slate-400 hover:text-slate-900 dark:hover:text-white'"
                            class="px-5 py-2.5 rounded-xl text-sm font-bold transition-all cursor-pointer">
                        Contribuyente Solitario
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
                <!-- Card 1: Cliente Solitario -->
                <div :class="perfil === 'solitario' ? 'border-emerald-500/70 ring-2 ring-emerald-500/20 bg-white dark:bg-slate-900 shadow-lg' : 'border-slate-200 dark:border-slate-800 bg-white/60 dark:bg-slate-900/60 opacity-85'"
                     class="rounded-3xl border p-8 transition-all duration-300 flex flex-col justify-between space-y-6">
                    <div class="space-y-5">
                        <div class="flex items-center justify-between gap-4">
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-700 dark:text-emerald-300 border border-emerald-500/30">
                                Cliente Solitario · Persona Física
                            </span>
                            <span class="text-xs text-slate-500 dark:text-slate-400 font-mono">RESICO · Act. Empresarial</span>
                        </div>

                        <div>
                            <h3 class="text-2xl font-extrabold text-slate-900 dark:text-white">Declara sin depender de terceros</h3>
                            <p class="text-sm text-slate-600 dark:text-slate-400 mt-2">
                                Ideal para freelancers, profesionistas, consultores y pequeños negocios que quieren claridad total sobre cuánto pagan al SAT cada mes.
                            </p>
                        </div>

                        <ul class="space-y-3.5 text-sm text-slate-700 dark:text-slate-200">
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Carga única de e.Firma y CSD:</strong> valida vigencia, RFC y par de llaves automáticamente con almacenamiento cifrado por usuario.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Sincronización directa con el SAT:</strong> descarga tus facturas emitidas (ingresos) y recibidas (gastos) por mes o rango personalizado.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Asistente guiado en 3 pasos:</strong> revisa tus comprobantes, valida el cálculo oficial de ISR/IVA y genera tu declaración y acuse.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Factura Global CFDI 4.0:</strong> emite ventas al público en general con tu CSD activo y descarga PDF y XML al instante.</span>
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
                                <span><strong>Auditoría y acuses listos para el cliente:</strong> genera representaciones impresas PDF de CFDI 4.0 y acuses oficiales con línea de captura.</span>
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
                                        <span class="text-slate-500 dark:text-slate-400 font-normal">(+ adicionales)</span>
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

                        <div class="pt-6">
                            <a href="{{ route('register', ['plan' => $plan->slug]) }}"
                               class="w-full inline-flex items-center justify-center px-5 py-3 rounded-xl font-bold text-sm transition-all {{ $plan->is_popular ? 'bg-emerald-600 hover:bg-emerald-500 text-white shadow-lg shadow-emerald-500/25' : 'bg-slate-900 dark:bg-slate-800 hover:bg-emerald-600 text-white' }}">
                                Contratar plan
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>

            <p class="text-center text-xs text-slate-500 dark:text-slate-400 max-w-2xl mx-auto">
                ¿Eres contribuyente y manejas tu RFC personal y el de tu empresa? No necesitas ser contador; elige el plan según el número de RFCs que quieras administrar.
            </p>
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
                    <p class="text-sm text-slate-600 dark:text-slate-400">Cálculo con tablas oficiales Art. 106 LISR y RESICO Art. 113-E, acumulado anual y firma digital de declaración.</p>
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
            </div>
        </div>
    </section>

    <!-- Footer CTA -->
    <footer class="border-t border-slate-200 dark:border-slate-800/80 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-6">
            <div class="text-center sm:text-left">
                <span class="text-lg font-extrabold text-slate-900 dark:text-white">easyTax</span>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Gestión fiscal inteligente para contribuyentes y despachos contables en México.</p>
            </div>

            <div class="flex items-center gap-4">
                @auth
                    <a href="{{ url('/admin') }}"
                       class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 dark:bg-emerald-500 dark:hover:bg-emerald-400 text-white dark:text-slate-950 font-bold text-sm transition-all">
                        Ir al Panel Fiscal
                    </a>
                @else
                    <a href="{{ route('filament.admin.auth.login') }}"
                       class="px-5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 hover:border-emerald-500 text-slate-700 dark:text-slate-200 font-semibold text-sm transition-all">
                        Acceso Usuarios Registrados
                    </a>
                @endauth
            </div>
        </div>
    </footer>
</body>
</html>
