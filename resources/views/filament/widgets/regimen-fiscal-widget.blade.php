<x-filament-widgets::widget>
    <div class="space-y-4">
        <!-- Header con acción SAT -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 p-5 rounded-2xl bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 border border-slate-700/60 shadow-xl text-white">
            <div class="flex items-center gap-4">
                <div class="w-12 h-12 rounded-xl bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center text-emerald-400 shadow-inner">
                    <x-filament::icon icon="heroicon-o-shield-check" class="w-7 h-7" />
                </div>
                <div>
                    <div class="flex items-center gap-2">
                        <h2 class="text-xl font-bold tracking-tight text-white">Resumen Fiscal de Octubre 2026</h2>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span> Conectado al SAT
                        </span>
                    </div>
                    <p class="text-sm text-slate-400">Monitoreo en tiempo real de comprobantes fiscales CFDI 4.0 y cálculo provisional.</p>
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button 
                    wire:click="sincronizarSat" 
                    wire:loading.attr="disabled"
                    type="button"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl font-medium text-sm bg-emerald-600 hover:bg-emerald-500 text-white shadow-lg shadow-emerald-600/30 transition-all hover:scale-[1.02] active:scale-[0.98] disabled:opacity-75 cursor-pointer"
                >
                    <svg wire:loading.class="animate-spin" wire:target="sincronizarSat" class="w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                    </svg>
                    <span wire:loading.remove wire:target="sincronizarSat">Sincronizar CFDI con el SAT</span>
                    <span wire:loading wire:target="sincronizarSat">Descargando XMLs del SAT...</span>
                </button>
            </div>
        </div>

        <!-- Banner de estado de sincronización -->
        @if($syncComplete)
            <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60 flex items-center justify-between text-emerald-800 dark:text-emerald-300 text-sm">
                <div class="flex items-center gap-2.5">
                    <x-filament::icon icon="heroicon-o-check-circle" class="w-5 h-5 text-emerald-600 dark:text-emerald-400 shrink-0" />
                    <span><strong>Sincronización SAT exitosa:</strong> Se descargaron <strong>{{ $totalEmitidas }} facturas emitidas</strong> y <strong>{{ $totalRecibidas }} facturas recibidas</strong> del periodo.</span>
                </div>
                <span class="text-xs text-emerald-600 dark:text-emerald-400 hidden sm:inline">Última sync: {{ $ultimaSincronizacion }}</span>
            </div>
        @endif

        <!-- Selector de Régimen Fiscal Activo -->
        <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 mb-4">
                <div>
                    <h3 class="text-base font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <x-filament::icon icon="heroicon-o-cpu-chip" class="w-5 h-5 text-emerald-500" />
                        Motor de Cálculo: Régimen Fiscal Activo en el SAT
                    </h3>
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        Selecciona tu régimen para adaptar las reglas de cálculo de ISR y deducciones autorizadas en tiempo real.
                    </p>
                </div>
                <a 
                    href="{{ url('/admin/asistente-declaracion') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-emerald-600 dark:text-emerald-400 hover:text-emerald-700 hover:underline"
                >
                    Ir al Asistente de Declaración
                    <x-filament::icon icon="heroicon-m-arrow-right" class="w-4 h-4" />
                </a>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Actividad Empresarial -->
                <div 
                    wire:click="cambiarRegimen('actividad_empresarial')"
                    class="cursor-pointer border-2 rounded-xl p-4 transition-all duration-200 {{ $regimen === 'actividad_empresarial' ? 'border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/30 shadow-md ring-2 ring-emerald-500/20' : 'border-slate-200 dark:border-slate-800 hover:border-emerald-300 dark:hover:border-emerald-800 bg-slate-50/50 dark:bg-slate-900/50' }}"
                >
                    <div class="flex justify-between items-start mb-2">
                        <div class="flex items-center gap-2">
                            <span class="p-1.5 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                <x-filament::icon icon="heroicon-o-briefcase" class="w-4 h-4" />
                            </span>
                            <h4 class="font-bold text-sm text-slate-900 dark:text-white">Actividad Empresarial y Profesional</h4>
                        </div>
                        @if($regimen === 'actividad_empresarial')
                            <span class="inline-flex items-center gap-1 text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-900/60 px-2 py-0.5 rounded-full">
                                <x-filament::icon icon="heroicon-s-check" class="w-3.5 h-3.5" /> Activo
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Calcula el ISR sobre la <strong>utilidad gravable</strong> (Ingresos acumulables - Deducciones autorizadas). Permite deducir gastos operativos al 100%.
                    </p>
                    <div class="mt-3 pt-2.5 border-t border-slate-200/60 dark:border-slate-800/80 flex items-center justify-between text-[11px] text-slate-500">
                        <span>Tasa estimada ISR: ~30% s/utilidad</span>
                        <span class="font-medium text-emerald-600 dark:text-emerald-400">Acredita gastos: SÍ</span>
                    </div>
                </div>

                <!-- RESICO -->
                <div 
                    wire:click="cambiarRegimen('resico')"
                    class="cursor-pointer border-2 rounded-xl p-4 transition-all duration-200 {{ $regimen === 'resico' ? 'border-emerald-500 bg-emerald-50/70 dark:bg-emerald-950/30 shadow-md ring-2 ring-emerald-500/20' : 'border-slate-200 dark:border-slate-800 hover:border-emerald-300 dark:hover:border-emerald-800 bg-slate-50/50 dark:bg-slate-900/50' }}"
                >
                    <div class="flex justify-between items-start mb-2">
                        <div class="flex items-center gap-2">
                            <span class="p-1.5 rounded-lg bg-emerald-500/10 text-emerald-600 dark:text-emerald-400">
                                <x-filament::icon icon="heroicon-o-sparkles" class="w-4 h-4" />
                            </span>
                            <h4 class="font-bold text-sm text-slate-900 dark:text-white">Régimen Simplificado de Confianza (RESICO)</h4>
                        </div>
                        @if($regimen === 'resico')
                            <span class="inline-flex items-center gap-1 text-xs font-bold text-emerald-600 dark:text-emerald-400 bg-emerald-100 dark:bg-emerald-900/60 px-2 py-0.5 rounded-full">
                                <x-filament::icon icon="heroicon-s-check" class="w-3.5 h-3.5" /> Activo
                            </span>
                        @endif
                    </div>
                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Calcula el ISR <strong>directamente sobre ingresos brutos</strong> con tasas mínimas preferenciales (1.0% a 2.5%). <strong>NO</strong> deduce gastos para ISR (solo para IVA).
                    </p>
                    <div class="mt-3 pt-2.5 border-t border-slate-200/60 dark:border-slate-800/80 flex items-center justify-between text-[11px] text-slate-500">
                        <span>Tasa fija ISR: 1.5% s/ingreso</span>
                        <span class="font-medium text-amber-600 dark:text-amber-400">Acredita gastos: Solo IVA</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
