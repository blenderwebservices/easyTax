<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>easyTax — Gestión Fiscal SAT para Contribuyentes y Despachos Contables</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=JetBrains+Mono:wght@400;600&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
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
</head>
<body class="bg-slate-950 text-slate-100 antialiased font-sans selection:bg-emerald-500/30 selection:text-emerald-200"
      x-data="{
          perfil: 'solitario',
          regimen: 'actividad_empresarial',
          ingresos: 120000,
          deducciones: 45000,
          retenciones: 4000,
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
      }">

    <!-- Navbar -->
    <header class="sticky top-0 z-50 border-b border-slate-800/80 bg-slate-950/85 backdrop-blur-xl">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-18 py-4 flex items-center justify-between gap-4">
            <a href="{{ url('/') }}" class="flex items-center gap-3 group">
                <div class="w-10 h-10 rounded-xl bg-emerald-500 flex items-center justify-center shadow-lg shadow-emerald-500/25 group-hover:scale-105 transition-transform">
                    <svg class="w-6 h-6 text-slate-950" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                    </svg>
                </div>
                <div>
                    <span class="text-xl font-extrabold tracking-tight text-white block leading-none">easyTax</span>
                    <span class="text-[11px] font-medium text-emerald-400">Plataforma Fiscal SAT</span>
                </div>
            </a>

            <nav class="hidden md:flex items-center gap-7 text-sm font-medium text-slate-300">
                <a href="#perfiles" class="hover:text-emerald-400 transition-colors">¿Para quién es?</a>
                <a href="#funcionalidades" class="hover:text-emerald-400 transition-colors">Funcionalidades</a>
                <a href="#simulador" class="hover:text-emerald-400 transition-colors">Simulador Fiscal</a>
            </nav>

            <div class="flex items-center gap-3">
                @auth
                    <a href="{{ url('/admin') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm shadow-lg shadow-emerald-500/20 transition-all">
                        <span>Ir al Panel Fiscal</span>
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                        </svg>
                    </a>
                @else
                    <a href="{{ route('filament.admin.auth.login') }}"
                       class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm shadow-lg shadow-emerald-500/20 transition-all">
                        <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                        <span>Acceso al Panel (Solo Registrados)</span>
                    </a>
                @endauth
            </div>
        </div>
    </header>

    <!-- Hero -->
    <section class="relative overflow-hidden pt-16 pb-20 lg:pt-24 lg:pb-28">
        <div class="absolute inset-0 bg-[radial-gradient(ellipse_at_top,_var(--tw-gradient-stops))] from-emerald-500/15 via-slate-950 to-slate-950 pointer-events-none"></div>

        <div class="relative max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl mx-auto text-center space-y-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-emerald-500/10 border border-emerald-500/30 text-emerald-300 text-xs font-semibold tracking-wide">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    Conexión directa SAT · CFDI 4.0 · e.Firma y CSD reales
                </div>

                <h1 class="text-4xl sm:text-5xl lg:text-6xl font-black tracking-tight text-white leading-[1.08]">
                    Tus declaraciones SAT bajo control,
                    <span class="text-transparent bg-clip-text bg-gradient-to-r from-emerald-400 to-teal-300">
                        solo o para todo tu despacho
                    </span>
                </h1>

                <p class="text-lg text-slate-300 leading-relaxed max-w-2xl mx-auto">
                    Descarga tus CFDIs emitidos y recibidos directamente del SAT con tu e.Firma, calcula ISR e IVA al instante y emite declaraciones mensuales y Facturas Globales sin hojas de cálculo interminables.
                </p>

                <div class="flex flex-col sm:flex-row items-center justify-center gap-4 pt-2">
                    @auth
                        <a href="{{ url('/admin') }}"
                           class="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-base shadow-xl shadow-emerald-500/25 transition-all flex items-center justify-center gap-2">
                            Entrar a mi Panel Fiscal
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>
                    @else
                        <a href="{{ route('filament.admin.auth.login') }}"
                           class="w-full sm:w-auto px-7 py-3.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-base shadow-xl shadow-emerald-500/25 transition-all flex items-center justify-center gap-2">
                            Iniciar Sesión en el Panel
                            <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" />
                            </svg>
                        </a>
                    @endauth

                    <a href="#perfiles"
                       class="w-full sm:w-auto px-7 py-3.5 rounded-xl border border-slate-700 hover:border-emerald-500/60 bg-slate-900/70 text-slate-200 font-semibold text-base transition-all text-center">
                        Explorar Beneficios
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Perfiles: Cliente Solitario vs Contadores y Despachos -->
    <section id="perfiles" class="py-16 lg:py-24 border-t border-slate-900 bg-slate-900/40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            <div class="text-center max-w-2xl mx-auto space-y-3">
                <span class="text-xs font-bold uppercase tracking-widest text-emerald-400">Diseñado para dos mundos</span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-white">Beneficios claros según tu operación</h2>
                <p class="text-slate-400 text-sm sm:text-base">
                    Alterna entre la vista de contribuyente independiente o la de contador y despacho contable.
                </p>

                <!-- Selector interactivo de audiencia -->
                <div class="inline-flex p-1.5 rounded-2xl bg-slate-950 border border-slate-800 mt-4">
                    <button type="button"
                            @click="perfil = 'solitario'"
                            :class="perfil === 'solitario' ? 'bg-emerald-500 text-slate-950 shadow-md' : 'text-slate-400 hover:text-white'"
                            class="px-5 py-2.5 rounded-xl text-sm font-bold transition-all cursor-pointer">
                        Contribuyente Solitario
                    </button>
                    <button type="button"
                            @click="perfil = 'despacho'"
                            :class="perfil === 'despacho' ? 'bg-emerald-500 text-slate-950 shadow-md' : 'text-slate-400 hover:text-white'"
                            class="px-5 py-2.5 rounded-xl text-sm font-bold transition-all cursor-pointer">
                        Contadores y Despachos
                    </button>
                </div>
            </div>

            <!-- Comparativa en 2 columnas (resaltando la seleccionada) -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
                <!-- Card 1: Cliente Solitario -->
                <div :class="perfil === 'solitario' ? 'border-emerald-500/70 ring-2 ring-emerald-500/20 bg-slate-900' : 'border-slate-800 bg-slate-900/60 opacity-85'"
                     class="rounded-3xl border p-8 transition-all duration-300 flex flex-col justify-between space-y-6">
                    <div class="space-y-5">
                        <div class="flex items-center justify-between gap-4">
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30">
                                Cliente Solitario · Persona Física
                            </span>
                            <span class="text-xs text-slate-400 font-mono">RESICO · Act. Empresarial · Arrendamiento</span>
                        </div>

                        <div>
                            <h3 class="text-2xl font-extrabold text-white">Declara sin depender de terceros</h3>
                            <p class="text-sm text-slate-400 mt-2">
                                Ideal para freelancers, profesionistas, consultores y pequeños negocios que quieren claridad total sobre cuánto pagan al SAT cada mes.
                            </p>
                        </div>

                        <ul class="space-y-3.5 text-sm text-slate-200">
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Carga única de e.Firma y CSD:</strong> valida vigencia, RFC y par de llaves automáticamente con almacenamiento cifrado por usuario.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Sincronización directa con el SAT:</strong> descarga tus facturas emitidas (ingresos) y recibidas (gastos) por mes o rango personalizado.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Asistente guiado en 3 pasos:</strong> revisa tus comprobantes, valida el cálculo de ISR/IVA y genera tu declaración y acuse en minutos.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Factura Global CFDI 4.0:</strong> emite ventas al público en general con tu CSD activo y descarga PDF y XML al instante.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="pt-4 border-t border-slate-800 flex items-center justify-between text-xs text-slate-400">
                        <span>Sin configuraciones complejas</span>
                        <span class="text-emerald-400 font-semibold">Listo en 5 minutos</span>
                    </div>
                </div>

                <!-- Card 2: Contadores y Despachos -->
                <div :class="perfil === 'despacho' ? 'border-emerald-500/70 ring-2 ring-emerald-500/20 bg-slate-900' : 'border-slate-800 bg-slate-900/60 opacity-85'"
                     class="rounded-3xl border p-8 transition-all duration-300 flex flex-col justify-between space-y-6">
                    <div class="space-y-5">
                        <div class="flex items-center justify-between gap-4">
                            <span class="px-3 py-1 rounded-full text-xs font-bold bg-blue-500/15 text-blue-300 border border-blue-500/30">
                                Contadores y Despachos Contables
                            </span>
                            <span class="text-xs text-slate-400 font-mono">Multi-RFC · Bóveda por Cliente</span>
                        </div>

                        <div>
                            <h3 class="text-2xl font-extrabold text-white">Multiplica la productividad de tu despacho</h3>
                            <p class="text-sm text-slate-400 mt-2">
                                Pensado para contadores independientes y firmas que gestionan declaraciones mensuales, descargas masivas y cierres de múltiples clientes.
                            </p>
                        </div>

                        <ul class="space-y-3.5 text-sm text-slate-200">
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-blue-500/20 text-blue-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Credenciales aisladas por cliente:</strong> cada cuenta almacena su propia FIEL, CSD y bóveda privada de XMLs sin mezclar información.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-blue-500/20 text-blue-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Descarga masiva selectiva:</strong> elige descargar solo Emitidos, solo Recibidos o Ambos, en XML completo o Metadatos rápidos.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-blue-500/20 text-blue-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Resumen Fiscal y control de deducibilidad:</strong> filtra automáticamente CFDIs cancelados, clasifica gastos deducibles y visualiza históricos de 6 meses.</span>
                            </li>
                            <li class="flex items-start gap-3">
                                <span class="w-5 h-5 rounded-full bg-blue-500/20 text-blue-400 flex items-center justify-center shrink-0 mt-0.5">✓</span>
                                <span><strong>Auditoría y acuses listos para el cliente:</strong> genera representaciones impresas PDF de CFDI 4.0 y acuses oficiales con línea de captura.</span>
                            </li>
                        </ul>
                    </div>

                    <div class="pt-4 border-t border-slate-800 flex items-center justify-between text-xs text-slate-400">
                        <span>Ahorra horas de captura manual</span>
                        <span class="text-blue-400 font-semibold">Cierres mensuales ágiles</span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Funcionalidades Core -->
    <section id="funcionalidades" class="py-16 lg:py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
            <div class="text-center max-w-2xl mx-auto space-y-3">
                <span class="text-xs font-bold uppercase tracking-widest text-emerald-400">Capacidades Reales</span>
                <h2 class="text-3xl sm:text-4xl font-extrabold text-white">Todo el ciclo fiscal SAT en un solo lugar</h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                <div class="p-6 rounded-2xl bg-slate-900 border border-slate-800 space-y-3">
                    <div class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center font-bold text-lg">01</div>
                    <h3 class="text-lg font-bold text-white">Validación Real de FIEL y CSD</h3>
                    <p class="text-sm text-slate-400">Verifica vigencia, correspondencia .cer/.key, tipo de certificado y coincidencia de RFC antes de guardar.</p>
                </div>

                <div class="p-6 rounded-2xl bg-slate-900 border border-slate-800 space-y-3">
                    <div class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center font-bold text-lg">02</div>
                    <h3 class="text-lg font-bold text-white">WebService Oficial del SAT</h3>
                    <p class="text-sm text-slate-400">Solicitudes firmadas con e.Firma, verificación de paquetes listos e importación automática de XMLs y metadatos.</p>
                </div>

                <div class="p-6 rounded-2xl bg-slate-900 border border-slate-800 space-y-3">
                    <div class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center font-bold text-lg">03</div>
                    <h3 class="text-lg font-bold text-white">Resumen Fiscal en Tiempo Real</h3>
                    <p class="text-sm text-slate-400">Tablero dinámico ajustado a tus CFDIs vigentes, retenciones de ISR/IVA, IVA acreditable y comparativa de 6 meses.</p>
                </div>

                <div class="p-6 rounded-2xl bg-slate-900 border border-slate-800 space-y-3">
                    <div class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center font-bold text-lg">04</div>
                    <h3 class="text-lg font-bold text-white">Asistente de Declaración</h3>
                    <p class="text-sm text-slate-400">Selector de periodo y régimen (RESICO o Actividad Empresarial), cálculo transparente y firma digital de la declaración.</p>
                </div>

                <div class="p-6 rounded-2xl bg-slate-900 border border-slate-800 space-y-3">
                    <div class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center font-bold text-lg">05</div>
                    <h3 class="text-lg font-bold text-white">Factura Global Mensual</h3>
                    <p class="text-sm text-slate-400">Genera el CFDI 4.0 de público en general (XAXX010101000) con tu número de serie CSD en segundos.</p>
                </div>

                <div class="p-6 rounded-2xl bg-slate-900 border border-slate-800 space-y-3">
                    <div class="w-11 h-11 rounded-xl bg-emerald-500/10 text-emerald-400 flex items-center justify-center font-bold text-lg">06</div>
                    <h3 class="text-lg font-bold text-white">Bóveda Privada XML y PDF</h3>
                    <p class="text-sm text-slate-400">Almacenamiento aislado por usuario para descargar el XML original del SAT o su representación impresa PDF.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Simulador Interactivo / Resumen Fiscal -->
    <section id="simulador" class="py-16 lg:py-24 border-t border-slate-900 bg-slate-900/40">
        <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="rounded-3xl bg-slate-900 border border-slate-800 p-6 sm:p-10 shadow-2xl space-y-8">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 border-b border-slate-800 pb-6">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-widest text-emerald-400">Vista Previa Interactiva</span>
                        <h2 class="text-2xl sm:text-3xl font-extrabold text-white mt-1">Resumen Fiscal Estimado</h2>
                        <p class="text-sm text-slate-400">Simula cómo easyTax calcula tus impuestos según tu régimen fiscal.</p>
                    </div>

                    <div class="inline-flex p-1 rounded-xl bg-slate-950 border border-slate-800">
                        <button type="button"
                                @click="regimen = 'actividad_empresarial'"
                                :class="regimen === 'actividad_empresarial' ? 'bg-emerald-500 text-slate-950 font-bold' : 'text-slate-400 hover:text-white'"
                                class="px-4 py-2 rounded-lg text-xs transition-all cursor-pointer">
                            Act. Empresarial (30%)
                        </button>
                        <button type="button"
                                @click="regimen = 'resico'"
                                :class="regimen === 'resico' ? 'bg-emerald-500 text-slate-950 font-bold' : 'text-slate-400 hover:text-white'"
                                class="px-4 py-2 rounded-lg text-xs transition-all cursor-pointer">
                            RESICO (1.5%)
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1.5">Ingresos del Mes ($ MXN)</label>
                        <input type="number" x-model.number="ingresos" min="0" step="1000"
                               class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 text-white font-mono text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1.5">Gastos Deducibles ($ MXN)</label>
                        <input type="number" x-model.number="deducciones" min="0" step="1000"
                               class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 text-white font-mono text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-slate-400 mb-1.5">Retenciones ISR ($ MXN)</label>
                        <input type="number" x-model.number="retenciones" min="0" step="500"
                               class="w-full px-4 py-3 rounded-xl bg-slate-950 border border-slate-800 text-white font-mono text-sm focus:ring-2 focus:ring-emerald-500 outline-none">
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 pt-2">
                    <div class="p-5 rounded-2xl bg-slate-950 border border-slate-800">
                        <span class="text-xs text-slate-400 block">ISR Estimado</span>
                        <span class="text-2xl font-extrabold text-white font-mono mt-1 block" x-text="money(calcular().isr)"></span>
                    </div>
                    <div class="p-5 rounded-2xl bg-slate-950 border border-slate-800">
                        <span class="text-xs text-slate-400 block">IVA a Pagar</span>
                        <span class="text-2xl font-extrabold text-white font-mono mt-1 block" x-text="money(calcular().iva)"></span>
                    </div>
                    <div class="p-5 rounded-2xl bg-emerald-500/10 border border-emerald-500/40">
                        <span class="text-xs text-emerald-300 font-semibold block">Total Contribuciones SAT</span>
                        <span class="text-2xl font-extrabold text-emerald-400 font-mono mt-1 block" x-text="money(calcular().total)"></span>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer CTA -->
    <footer class="border-t border-slate-800/80 py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 flex flex-col sm:flex-row items-center justify-between gap-6">
            <div class="text-center sm:text-left">
                <span class="text-lg font-extrabold text-white">easyTax</span>
                <p class="text-xs text-slate-400 mt-1">Gestión fiscal inteligente para contribuyentes y despachos contables en México.</p>
            </div>

            <div class="flex items-center gap-4">
                @auth
                    <a href="{{ url('/admin') }}"
                       class="px-5 py-2.5 rounded-xl bg-emerald-500 hover:bg-emerald-400 text-slate-950 font-bold text-sm transition-all">
                        Ir al Panel Fiscal
                    </a>
                @else
                    <a href="{{ route('filament.admin.auth.login') }}"
                       class="px-5 py-2.5 rounded-xl border border-slate-700 hover:border-emerald-500 text-slate-200 font-semibold text-sm transition-all">
                        Acceso Usuarios Registrados
                    </a>
                @endauth
            </div>
        </div>
    </footer>
</body>
</html>
