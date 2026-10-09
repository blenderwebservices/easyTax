<!DOCTYPE html>
<html lang="es" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>easyTax - Asistente y Gestor de Declaraciones Fiscales SAT</title>
    <!-- Tailwind CSS CDN for instant gorgeous styling -->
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
                    },
                    colors: {
                        brand: {
                            50: '#ecfdf5',
                            100: '#d1fae5',
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                            900: '#064e3b',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        [x-cloak] { display: none !important; }
    </style>
    <!-- Alpine.js for full reactivity matching docs/landing.html -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>
<body class="h-full bg-slate-50 text-slate-800 antialiased font-sans selection:bg-emerald-100 selection:text-emerald-900"
      x-data="{
          activeTab: 'dashboard',
          regimen: 'actividad_empresarial',
          isSyncing: false,
          syncComplete: true,
          ingresosTotales: 150000,
          deduccionesTotales: 85000,
          retenciones: 5000,
          step: 1,
          folioGenerado: 'OP-83921048',

          calcular() {
              let base = 0;
              let isr = 0;
              if (this.regimen === 'actividad_empresarial') {
                  base = Math.max(0, this.ingresosTotales - this.deduccionesTotales);
                  isr = Math.max(0, (base * 0.30) - this.retenciones);
              } else {
                  base = this.ingresosTotales;
                  isr = Math.max(0, (base * 0.015) - this.retenciones);
              }
              let ivaT = this.ingresosTotales * 0.16;
              let ivaA = this.deduccionesTotales * 0.16;
              let iva = Math.max(0, ivaT - ivaA);
              return {
                  base: base,
                  isr: isr,
                  iva: iva,
                  total: isr + iva
              };
          },

          formatMoney(val) {
              return new Intl.NumberFormat('es-MX', { style: 'currency', currency: 'MXN' }).format(val);
          },

          syncSAT() {
              this.isSyncing = true;
              this.syncComplete = false;
              setTimeout(() => {
                  this.isSyncing = false;
                  this.syncComplete = true;
                  this.ingresosTotales = 158400;
                  this.deduccionesTotales = 92300;
              }, 1800);
          }
      }">

    <div class="flex min-h-screen">

        <!-- Sidebar -->
        <aside class="w-64 bg-slate-900 min-h-screen text-slate-300 flex-col hidden md:flex shrink-0">
            <!-- Logo y Marca -->
            <div class="p-6 flex items-center justify-between border-b border-slate-800">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 bg-emerald-500 rounded-xl flex items-center justify-center shadow-lg shadow-emerald-500/20">
                        <svg class="text-white w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <div>
                        <span class="text-xl font-bold text-white tracking-tight block leading-none">easyTax</span>
                        <span class="text-[10px] text-emerald-400 font-medium">DeclaraFácil SAT</span>
                    </div>
                </div>
            </div>

            <!-- Menú de Navegación -->
            <div class="p-4 flex flex-col gap-1.5 flex-grow">
                <button 
                    @click="activeTab = 'dashboard'"
                    :class="activeTab === 'dashboard' ? 'bg-emerald-500/10 text-emerald-400 font-semibold' : 'text-slate-400 hover:bg-slate-800/60 hover:text-white'"
                    class="flex items-center gap-3 px-4 py-3 rounded-xl transition-colors text-sm text-left"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z" />
                    </svg>
                    Resumen Fiscal
                </button>

                <button 
                    @click="activeTab = 'declarar'"
                    :class="activeTab === 'declarar' ? 'bg-emerald-500/10 text-emerald-400 font-semibold' : 'text-slate-400 hover:bg-slate-800/60 hover:text-white'"
                    class="flex items-center gap-3 px-4 py-3 rounded-xl transition-colors text-sm text-left"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                    </svg>
                    Nueva Declaración
                </button>

                <a 
                    href="{{ route('demo.login') }}"
                    class="flex items-center justify-between px-4 py-3 rounded-xl bg-emerald-500/20 text-emerald-300 hover:bg-emerald-500/30 transition-colors text-sm font-semibold border border-emerald-500/30 mt-4"
                >
                    <span class="flex items-center gap-2">
                        <svg class="w-4 h-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" />
                        </svg>
                        Abrir Panel Filament
                    </span>
                    <span class="text-[10px] bg-emerald-500 text-slate-900 font-extrabold px-1.5 py-0.5 rounded">PRO</span>
                </a>

                <div class="mt-6 px-3 text-[11px] font-bold text-slate-500 uppercase tracking-wider">Módulos del Sistema</div>

                <a href="/admin/comprobante-fiscals" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-slate-400 hover:bg-slate-800 hover:text-white transition-colors text-xs">
                    <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                    Facturas (CFDI 4.0)
                </a>

                <a href="/admin/declaracion-mensuals" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-slate-400 hover:bg-slate-800 hover:text-white transition-colors text-xs">
                    <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                    </svg>
                    Historial de Acuses
                </a>

                <a href="/admin/perfil-fiscal" class="flex items-center gap-3 px-4 py-2.5 rounded-xl text-slate-400 hover:bg-slate-800 hover:text-white transition-colors text-xs">
                    <svg class="w-4 h-4 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
                    </svg>
                    Perfil y e.Firma
                </a>
            </div>

            <!-- Contribuyente Logueado -->
            <div class="p-5 border-t border-slate-800 bg-slate-950/40">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 rounded-xl flex items-center justify-center font-bold">
                        JP
                    </div>
                    <div>
                        <p class="text-sm font-bold text-white">Juan Pérez</p>
                        <p class="text-xs text-slate-400 font-mono">PEAJ890521XXX</p>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content -->
        <main class="flex-grow flex flex-col min-w-0 pb-16 md:pb-8">

            <!-- Mobile Top Header -->
            <header class="md:hidden bg-slate-900 text-white p-4 flex items-center justify-between border-b border-slate-800 sticky top-0 z-40">
                <div class="flex items-center gap-2">
                    <div class="w-7 h-7 bg-emerald-500 rounded-lg flex items-center justify-center">
                        <svg class="text-white w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4" />
                        </svg>
                    </div>
                    <span class="font-bold text-lg">easyTax</span>
                </div>
                <a href="{{ route('demo.login') }}" class="text-xs bg-emerald-500 text-slate-900 font-bold px-3 py-1.5 rounded-lg">
                    Panel Filament
                </a>
            </header>

            <!-- TAB 1: RESUMEN FISCAL (DASHBOARD) -->
            <div x-show="activeTab === 'dashboard'" x-cloak class="p-6 md:p-10 max-w-6xl w-full mx-auto space-y-8">
                <!-- Header y Sync -->
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 mb-1">
                            <span class="px-2 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                Ejercicio Fiscal 2026
                            </span>
                        </div>
                        <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Resumen Fiscal de Octubre</h1>
                        <p class="text-sm text-slate-500 mt-1">Monitorea tus ingresos, egresos e impuestos federales en tiempo real.</p>
                    </div>

                    <div class="flex items-center gap-3">
                        <button 
                            @click="syncSAT()" 
                            :disabled="isSyncing"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-sm font-semibold shadow-sm transition-all cursor-pointer disabled:opacity-60"
                        >
                            <svg :class="isSyncing ? 'animate-spin text-emerald-500' : 'text-slate-500'" class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span x-text="isSyncing ? 'Conectando con el SAT...' : 'Sincronizar CFDI'"></span>
                        </button>

                        <a 
                            href="{{ route('demo.login') }}" 
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-bold shadow-md transition-all"
                        >
                            Ir a Filament
                            <svg class="w-4 h-4 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                            </svg>
                        </a>
                    </div>
                </div>

                <!-- Sync Alert Banner -->
                <div x-show="syncComplete" class="p-4 bg-emerald-50 border border-emerald-200 rounded-2xl flex items-center gap-3 text-emerald-800 text-sm shadow-sm">
                    <div class="w-8 h-8 rounded-full bg-emerald-100 flex items-center justify-center text-emerald-600 shrink-0">
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>
                    <div>
                        <p class="font-bold">Sincronización SAT exitosa</p>
                        <p class="text-xs text-emerald-700">Se descargaron 42 facturas emitidas y 18 facturas recibidas validadas ante el portal del SAT.</p>
                    </div>
                </div>

                <!-- Tarjetas de Métricas -->
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <!-- Ingresos -->
                    <div class="bg-white p-7 rounded-3xl shadow-sm border border-slate-100 relative overflow-hidden">
                        <div class="w-12 h-12 bg-blue-50 text-blue-600 rounded-2xl flex items-center justify-center mb-4">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <p class="text-xs text-slate-500 font-bold uppercase tracking-wider mb-1">Ingresos Cobrados (Base ISR)</p>
                        <h3 class="text-3xl font-extrabold text-slate-900" x-text="formatMoney(ingresosTotales)"></h3>
                        <p class="text-xs text-slate-400 mt-2">42 comprobantes tipo ingreso emitidos</p>
                    </div>

                    <!-- Deducciones -->
                    <div class="bg-white p-7 rounded-3xl shadow-sm border border-slate-100 relative overflow-hidden">
                        <div class="w-12 h-12 bg-rose-50 text-rose-600 rounded-2xl flex items-center justify-center mb-4">
                            <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                            </svg>
                        </div>
                        <p class="text-xs text-slate-500 font-bold uppercase tracking-wider mb-1">Deducciones Autorizadas</p>
                        <h3 class="text-3xl font-extrabold text-slate-900" x-text="formatMoney(deduccionesTotales)"></h3>
                        <p class="text-xs text-slate-400 mt-2">18 comprobantes deducibles procesados</p>
                    </div>

                    <!-- Impuestos Estimados -->
                    <div class="bg-slate-900 p-7 rounded-3xl shadow-xl relative overflow-hidden text-white border border-slate-800">
                        <div class="absolute -right-6 -bottom-6 opacity-10">
                            <svg class="w-40 h-40 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                        </div>
                        <p class="text-xs text-slate-400 font-bold uppercase tracking-wider mb-1">Impuestos Estimados (Mes)</p>
                        <h3 class="text-3xl font-extrabold text-white mb-2" x-text="formatMoney(calcular().total)"></h3>
                        <p class="text-xs text-emerald-400 font-semibold">
                            ISR: <span x-text="formatMoney(calcular().isr)"></span> | IVA: <span x-text="formatMoney(calcular().iva)"></span>
                        </p>
                        <div class="mt-4 pt-3 border-t border-slate-800 flex justify-between items-center text-[11px] text-slate-400">
                            <span>Retención aplicada:</span>
                            <span class="text-rose-400 font-bold" x-text="'-' + formatMoney(retenciones)"></span>
                        </div>
                    </div>
                </div>

                <!-- Configuración de Régimen Fiscal -->
                <div class="bg-white rounded-3xl shadow-sm border border-slate-100 p-8 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Motor de Cálculo: Régimen Fiscal Activo</h3>
                            <p class="text-xs text-slate-500">El cálculo de tus impuestos varía drásticamente según el régimen en el que estés inscrito en el RFC.</p>
                        </div>
                        <span class="text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 self-start">Interactúa haciendo clic</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 pt-2">
                        <!-- Actividad Empresarial -->
                        <div 
                            @click="regimen = 'actividad_empresarial'"
                            :class="regimen === 'actividad_empresarial' ? 'border-emerald-500 bg-emerald-50/60 ring-2 ring-emerald-500/20' : 'border-slate-200 hover:border-emerald-300'"
                            class="cursor-pointer border-2 rounded-2xl p-5 transition-all"
                        >
                            <div class="flex justify-between items-start mb-2">
                                <h4 class="font-bold text-slate-900 text-base">Actividad Empresarial y Profesional</h4>
                                <template x-if="regimen === 'actividad_empresarial'">
                                    <span class="text-emerald-500">
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                    </span>
                                </template>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Calcula el ISR sobre la <strong>utilidad real</strong> (Ingresos acumulables - Deducciones autorizadas). Permite deducir gastos operativos al 100%.
                            </p>
                            <div class="mt-4 pt-3 border-t border-slate-200/60 flex items-center justify-between text-xs text-slate-500 font-mono">
                                <span>Base ISR: <strong x-text="formatMoney(calcular().base)"></strong></span>
                                <span class="text-emerald-600 font-bold">Tasa ~30%</span>
                            </div>
                        </div>

                        <!-- RESICO -->
                        <div 
                            @click="regimen = 'resico'"
                            :class="regimen === 'resico' ? 'border-emerald-500 bg-emerald-50/60 ring-2 ring-emerald-500/20' : 'border-slate-200 hover:border-emerald-300'"
                            class="cursor-pointer border-2 rounded-2xl p-5 transition-all"
                        >
                            <div class="flex justify-between items-start mb-2">
                                <h4 class="font-bold text-slate-900 text-base">Régimen Simplificado de Confianza (RESICO)</h4>
                                <template x-if="regimen === 'resico'">
                                    <span class="text-emerald-500">
                                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" /></svg>
                                    </span>
                                </template>
                            </div>
                            <p class="text-xs text-slate-600 leading-relaxed">
                                Calcula el ISR directamente sobre <strong>ingresos brutos</strong> con tasa preferencial del 1.0% al 2.5%. <strong>NO</strong> considera deducciones para ISR.
                            </p>
                            <div class="mt-4 pt-3 border-t border-slate-200/60 flex items-center justify-between text-xs text-slate-500 font-mono">
                                <span>Base ISR: <strong x-text="formatMoney(ingresosTotales)"></strong></span>
                                <span class="text-emerald-600 font-bold">Tasa 1.50%</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Botón hacia el Asistente -->
                <div class="text-center pt-4">
                    <button 
                        @click="activeTab = 'declarar'; step = 1;"
                        class="inline-flex items-center gap-3 px-8 py-4 rounded-2xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-base shadow-xl shadow-emerald-600/30 transition-all hover:scale-[1.02] cursor-pointer"
                    >
                        Iniciar Declaración Mensual con el Asistente
                        <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                </div>
            </div>

            <!-- TAB 2: WIZARD DE DECLARACIÓN -->
            <div x-show="activeTab === 'declarar'" x-cloak class="p-6 md:p-10 max-w-4xl w-full mx-auto space-y-8">
                <div>
                    <h1 class="text-3xl font-extrabold text-slate-900 tracking-tight">Asistente de Declaración Mensual</h1>
                    <p class="text-sm text-slate-500 mt-1">Revisa los datos consolidados y envía tu declaración al SAT en un clic.</p>
                </div>

                <!-- Steps Tracker -->
                <div class="flex items-center max-w-md mx-auto">
                    <div :class="step >= 1 ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-500'" class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-sm">1</div>
                    <div :class="step >= 2 ? 'bg-emerald-500' : 'bg-slate-200'" class="flex-grow h-1 mx-2 rounded"></div>
                    <div :class="step >= 2 ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-500'" class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-sm">2</div>
                    <div :class="step >= 3 ? 'bg-emerald-500' : 'bg-slate-200'" class="flex-grow h-1 mx-2 rounded"></div>
                    <div :class="step >= 3 ? 'bg-emerald-500 text-white' : 'bg-slate-200 text-slate-500'" class="w-9 h-9 rounded-full flex items-center justify-center font-bold text-sm">3</div>
                </div>

                <!-- PASO 1 -->
                <div x-show="step === 1" class="bg-white p-8 rounded-3xl shadow-sm border border-slate-100 space-y-6">
                    <h3 class="text-xl font-bold text-slate-900">Paso 1: Clasificación de Comprobantes</h3>

                    <div class="space-y-4">
                        <div class="flex justify-between items-center p-5 bg-slate-50 rounded-2xl border border-slate-100">
                            <div>
                                <h4 class="font-bold text-slate-800">CFDI de Ingresos (Facturas Emitidas)</h4>
                                <p class="text-xs text-slate-500">42 facturas identificadas como "Pago en una sola exhibición" (PUE).</p>
                            </div>
                            <span class="font-extrabold text-lg text-slate-900" x-text="formatMoney(ingresosTotales)"></span>
                        </div>

                        <div class="flex justify-between items-center p-5 bg-slate-50 rounded-2xl border border-slate-100">
                            <div>
                                <h4 class="font-bold text-slate-800">CFDI de Egresos (Deducciones Autorizadas)</h4>
                                <p class="text-xs text-slate-500">18 facturas catalogadas como "Gastos en General" y "Adquisición de mercancías".</p>
                            </div>
                            <span class="font-extrabold text-lg text-slate-900" x-text="formatMoney(deduccionesTotales)"></span>
                        </div>

                        <div class="flex justify-between items-center p-5 bg-slate-50 rounded-2xl border border-slate-100">
                            <div>
                                <h4 class="font-bold text-slate-800">ISR e IVA Retenido</h4>
                                <p class="text-xs text-slate-500">Impuestos retenidos por clientes institucionales o plataformas.</p>
                            </div>
                            <span class="font-extrabold text-lg text-rose-600" x-text="'-' + formatMoney(retenciones)"></span>
                        </div>
                    </div>

                    <div class="flex justify-between items-center pt-4">
                        <button @click="activeTab = 'dashboard'" class="text-sm font-semibold text-slate-500 hover:text-slate-800 cursor-pointer">
                            ← Volver al Resumen
                        </button>
                        <button @click="step = 2" class="inline-flex items-center gap-2 bg-slate-900 hover:bg-slate-800 text-white px-6 py-3 rounded-xl font-bold text-sm transition-all cursor-pointer">
                            Confirmar y Calcular
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" /></svg>
                        </button>
                    </div>
                </div>

                <!-- PASO 2 -->
                <div x-show="step === 2" class="bg-white p-8 rounded-3xl shadow-sm border border-slate-100 space-y-6">
                    <div class="flex justify-between items-start">
                        <div>
                            <h3 class="text-xl font-bold text-slate-900">Paso 2: Borrador de Declaración</h3>
                            <p class="text-xs text-slate-500 mt-0.5">
                                Cálculo basado en el régimen: <strong class="text-slate-900" x-text="regimen === 'resico' ? 'RESICO (1.5%)' : 'Actividad Empresarial (30%)'"></strong>
                            </p>
                        </div>
                        <span class="bg-amber-100 text-amber-800 px-3 py-1 rounded-full text-xs font-bold flex items-center gap-1">
                            Vista Previa
                        </span>
                    </div>

                    <!-- Desglose Monospace -->
                    <div class="bg-slate-50 rounded-2xl p-6 border border-slate-200 font-mono text-sm space-y-3">
                        <div class="flex justify-between">
                            <span class="text-slate-600">Base Gravable (ISR):</span>
                            <span class="font-bold text-slate-900" x-text="formatMoney(calcular().base)"></span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-slate-600">Impuesto Sobre la Renta (ISR) Determinado:</span>
                            <span class="font-bold text-slate-900" x-text="formatMoney(calcular().isr + retenciones)"></span>
                        </div>
                        <div class="flex justify-between pb-3 border-b border-slate-200">
                            <span class="text-slate-600">(-) ISR Retenido:</span>
                            <span class="font-bold text-rose-600" x-text="'-' + formatMoney(retenciones)"></span>
                        </div>
                        <div class="flex justify-between pt-1">
                            <span class="text-slate-900 font-bold font-sans">ISR a Pagar:</span>
                            <span class="font-extrabold text-emerald-600 text-base" x-text="formatMoney(calcular().isr)"></span>
                        </div>

                        <div class="flex justify-between pt-4 mt-2 border-t border-slate-200">
                            <span class="text-slate-600">IVA Trasladado (Cobrado 16%):</span>
                            <span class="font-bold text-slate-900" x-text="formatMoney(ingresosTotales * 0.16)"></span>
                        </div>
                        <div class="flex justify-between pb-3 border-b border-slate-200">
                            <span class="text-slate-600">(-) IVA Acreditable (Gastos 16%):</span>
                            <span class="font-bold text-rose-600" x-text="'-' + formatMoney(deduccionesTotales * 0.16)"></span>
                        </div>
                        <div class="flex justify-between pt-1">
                            <span class="text-slate-900 font-bold font-sans">IVA a Pagar:</span>
                            <span class="font-extrabold text-emerald-600 text-base" x-text="formatMoney(calcular().iva)"></span>
                        </div>
                    </div>

                    <!-- Total a Pagar -->
                    <div class="bg-slate-900 text-white p-7 rounded-2xl flex items-center justify-between">
                        <div>
                            <p class="text-xs text-slate-400 font-bold uppercase tracking-wider">Total de Contribuciones a Pagar</p>
                            <h2 class="text-4xl font-extrabold mt-1" x-text="formatMoney(calcular().total)"></h2>
                        </div>
                        <div class="w-12 h-12 bg-white/10 rounded-xl flex items-center justify-center">
                            <svg class="w-7 h-7 text-emerald-400" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" />
                            </svg>
                        </div>
                    </div>

                    <div class="flex justify-between items-center pt-2">
                        <button @click="step = 1" class="px-5 py-2.5 font-semibold text-slate-600 hover:bg-slate-100 rounded-xl transition-colors cursor-pointer text-sm">
                            ← Atrás
                        </button>
                        <button @click="step = 3" class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-500 text-white px-7 py-3 rounded-xl font-bold text-sm transition-all shadow-lg shadow-emerald-600/30 cursor-pointer">
                            Firmar y Enviar al SAT
                            <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4" /></svg>
                        </button>
                    </div>
                </div>

                <!-- PASO 3 -->
                <div x-show="step === 3" class="bg-white p-10 rounded-3xl shadow-sm border border-slate-100 text-center space-y-6">
                    <div class="w-20 h-20 bg-emerald-100 rounded-full flex items-center justify-center mx-auto text-emerald-600">
                        <svg class="w-10 h-10" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                        </svg>
                    </div>

                    <div>
                        <h2 class="text-3xl font-extrabold text-slate-900">¡Declaración Presentada con Éxito!</h2>
                        <p class="text-sm text-slate-500 max-w-md mx-auto mt-2">
                            Tu declaración mensual ha sido firmada con tu e.firma y recibida por el SAT. Se ha generado tu línea de captura para el pago bancario.
                        </p>
                    </div>

                    <div class="bg-slate-50 p-6 rounded-2xl border border-slate-200 inline-block text-left w-full max-w-md space-y-3 font-mono text-sm">
                        <div class="flex justify-between pb-2 border-b border-slate-200">
                            <span class="text-xs text-slate-500 font-sans">Folio Recepción SAT:</span>
                            <span class="font-bold text-slate-900" x-text="folioGenerado"></span>
                        </div>
                        <div class="flex justify-between pb-2 border-b border-slate-200">
                            <span class="text-xs text-slate-500 font-sans">Línea de Captura:</span>
                            <span class="font-bold text-emerald-600">0226 8923 1184 7291 9302</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-xs text-slate-500 font-sans">Total a Pagar:</span>
                            <span class="font-bold text-lg text-emerald-600" x-text="formatMoney(calcular().total)"></span>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row items-center justify-center gap-4 pt-4">
                        <a href="/acuse-sat/1" target="_blank" class="inline-flex items-center gap-2 bg-white border-2 border-slate-200 text-slate-700 px-6 py-3 rounded-xl font-bold text-sm hover:bg-slate-50 transition-colors shadow-sm">
                            <svg class="w-4 h-4 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4" /></svg>
                            Descargar Acuse Oficial SAT (PDF)
                        </a>
                        <button @click="step = 1; activeTab = 'dashboard';" class="inline-flex items-center gap-2 bg-slate-900 hover:bg-slate-800 text-white px-6 py-3 rounded-xl font-bold text-sm transition-all cursor-pointer">
                            Volver al Resumen
                        </button>
                    </div>
                </div>
            </div>

            <!-- Mobile Bottom Bar -->
            <nav class="md:hidden fixed bottom-0 left-0 right-0 bg-white border-t border-slate-200 flex justify-around p-3 z-50">
                <button @click="activeTab = 'dashboard'" :class="activeTab === 'dashboard' ? 'text-emerald-600 font-bold' : 'text-slate-400'" class="flex flex-col items-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z" /></svg>
                    <span class="text-[10px] mt-1">Resumen</span>
                </button>
                <button @click="activeTab = 'declarar'" :class="activeTab === 'declarar' ? 'text-emerald-600 font-bold' : 'text-slate-400'" class="flex flex-col items-center">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                    <span class="text-[10px] mt-1">Declarar</span>
                </button>
                <a href="{{ route('demo.login') }}" class="flex flex-col items-center text-emerald-600">
                    <svg class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1" /></svg>
                    <span class="text-[10px] mt-1">Panel</span>
                </a>
            </nav>
        </main>
    </div>
</body>
</html>
