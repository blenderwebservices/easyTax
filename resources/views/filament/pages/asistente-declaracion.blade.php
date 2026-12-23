<x-filament-panels::page>
    <div class="max-w-5xl mx-auto space-y-6">

        <!-- Stepper Tracker -->
        <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm">
            <div class="flex items-center justify-between max-w-2xl mx-auto">
                <!-- Step 1 -->
                <div class="flex flex-col items-center gap-2">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition-all duration-300 {{ $step >= 1 ? 'bg-emerald-500 text-white shadow-lg shadow-emerald-500/30' : 'bg-slate-100 dark:bg-slate-800 text-slate-400' }}">
                        @if($step > 1)
                            <x-filament::icon icon="heroicon-s-check" class="w-5 h-5" />
                        @else
                            1
                        @endif
                    </div>
                    <span class="text-xs font-semibold {{ $step === 1 ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-slate-500' }}">Comprobantes</span>
                </div>

                <div class="flex-1 h-1 mx-3 rounded-full {{ $step >= 2 ? 'bg-emerald-500' : 'bg-slate-200 dark:bg-slate-800' }}"></div>

                <!-- Step 2 -->
                <div class="flex flex-col items-center gap-2">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition-all duration-300 {{ $step >= 2 ? 'bg-emerald-500 text-white shadow-lg shadow-emerald-500/30' : 'bg-slate-100 dark:bg-slate-800 text-slate-400' }}">
                        @if($step > 2)
                            <x-filament::icon icon="heroicon-s-check" class="w-5 h-5" />
                        @else
                            2
                        @endif
                    </div>
                    <span class="text-xs font-semibold {{ $step === 2 ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-slate-500' }}">Borrador e Impuestos</span>
                </div>

                <div class="flex-1 h-1 mx-3 rounded-full {{ $step >= 3 ? 'bg-emerald-500' : 'bg-slate-200 dark:bg-slate-800' }}"></div>

                <!-- Step 3 -->
                <div class="flex flex-col items-center gap-2">
                    <div class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm transition-all duration-300 {{ $step >= 3 ? 'bg-emerald-500 text-white shadow-lg shadow-emerald-500/30' : 'bg-slate-100 dark:bg-slate-800 text-slate-400' }}">
                        3
                    </div>
                    <span class="text-xs font-semibold {{ $step === 3 ? 'text-emerald-600 dark:text-emerald-400 font-bold' : 'text-slate-500' }}">Acuse SAT</span>
                </div>
            </div>
        </div>

        <!-- PASO 1: CLASIFICACIÓN DE COMPROBANTES -->
        @if($step === 1)
            <div class="p-8 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div>
                        <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 tracking-wider uppercase">Paso 1 de 3</span>
                        <h2 class="text-2xl font-bold text-slate-900 dark:text-white mt-1">Clasificación y Validación de CFDI 4.0</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400">Verifica los comprobantes fiscales vigentes para el periodo de <strong class="text-slate-700 dark:text-slate-200">{{ $periodoLabel }}</strong>.</p>
                    </div>

                    <div class="flex items-center gap-2">
                        <select wire:model.live="mes" class="px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-semibold text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 outline-none">
                            @foreach(range(1, 12) as $m)
                                <option value="{{ $m }}">{{ \App\Models\DeclaracionMensual::nombreMes($m) }}</option>
                            @endforeach
                        </select>
                        <select wire:model.live="anio" class="px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-xs font-semibold text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 outline-none">
                            @foreach(range(now()->year - 2, now()->year) as $y)
                                <option value="{{ $y }}">{{ $y }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <!-- Resumen de Comprobantes Descargados -->
                <div class="space-y-4">
                    <!-- CFDI Ingresos -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between p-5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60 gap-4">
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-blue-500/10 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0">
                                <x-filament::icon icon="heroicon-o-arrow-trending-up" class="w-6 h-6" />
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-900 dark:text-white">CFDI de Ingresos (Facturas Emitidas)</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $numFacturasEmitidas }} facturas clasificadas como "Pago en una sola exhibición" (PUE).</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="text-xs text-slate-400 block">Subtotal Acumulado</span>
                            <span class="text-xl font-bold text-slate-900 dark:text-white">${{ number_format($ingresosTotales, 2) }} MXN</span>
                        </div>
                    </div>

                    <!-- CFDI Egresos -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between p-5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60 gap-4">
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-400 flex items-center justify-center shrink-0">
                                <x-filament::icon icon="heroicon-o-receipt-percent" class="w-6 h-6" />
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-900 dark:text-white">CFDI de Egresos (Deducciones Autorizadas)</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">{{ $numFacturasRecibidas }} facturas de "Gastos en General", adquisición de mercancías y servicios operativos.</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="text-xs text-slate-400 block">Total Deducible</span>
                            <span class="text-xl font-bold text-slate-900 dark:text-white">${{ number_format($deduccionesTotales, 2) }} MXN</span>
                        </div>
                    </div>

                    <!-- Retenciones -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between p-5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200/80 dark:border-slate-700/60 gap-4">
                        <div class="flex items-start gap-4">
                            <div class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0">
                                <x-filament::icon icon="heroicon-o-shield-check" class="w-6 h-6" />
                            </div>
                            <div>
                                <h3 class="font-bold text-slate-900 dark:text-white">ISR e IVA Retenido por Clientes</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Impuestos federales retenidos por personas morales e instituciones acreditables.</p>
                            </div>
                        </div>
                        <div class="text-right">
                            <span class="text-xs text-slate-400 block">Acreditable contra ISR</span>
                            <span class="text-xl font-bold text-rose-600 dark:text-rose-400">-${{ number_format($retenciones, 2) }} MXN</span>
                        </div>
                    </div>
                </div>

                <!-- Selección de Régimen para la Declaración -->
                <div class="pt-4 border-t border-slate-200 dark:border-slate-800">
                    <label class="text-sm font-bold text-slate-900 dark:text-white block mb-2">Régimen Fiscal a Aplicar:</label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div 
                            wire:click="cambiarRegimenWizard('actividad_empresarial')" 
                            class="cursor-pointer p-4 rounded-xl border-2 transition-all {{ $regimen === 'actividad_empresarial' ? 'border-emerald-500 bg-emerald-50/50 dark:bg-emerald-950/30' : 'border-slate-200 dark:border-slate-800' }}"
                        >
                            <h4 class="font-bold text-sm text-slate-900 dark:text-white">Actividad Empresarial y Profesional</h4>
                            <p class="text-xs text-slate-500 mt-1">Deduce gastos acumulados. Tarifa progresiva Art. 106 LISR.</p>
                        </div>
                        <div 
                            wire:click="cambiarRegimenWizard('resico')" 
                            class="cursor-pointer p-4 rounded-xl border-2 transition-all {{ $regimen === 'resico' ? 'border-emerald-500 bg-emerald-50/50 dark:bg-emerald-950/30' : 'border-slate-200 dark:border-slate-800' }}"
                        >
                            <h4 class="font-bold text-sm text-slate-900 dark:text-white">Régimen Simplificado (RESICO)</h4>
                            <p class="text-xs text-slate-500 mt-1">Tabla mensual oficial (1.00% a 2.50% directo al ingreso).</p>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end pt-4">
                    <button 
                        wire:click="irPaso2" 
                        type="button"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-xl font-semibold text-sm bg-slate-900 dark:bg-emerald-600 hover:bg-slate-800 dark:hover:bg-emerald-500 text-white shadow-lg transition-all hover:scale-[1.01] cursor-pointer"
                    >
                        Confirmar y Calcular Impuestos
                        <x-filament::icon icon="heroicon-m-arrow-right" class="w-4 h-4" />
                    </button>
                </div>
            </div>
        @endif

        <!-- PASO 2: CÁLCULO Y BORRADOR -->
        @if($step === 2)
            <div class="p-8 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                    <div>
                        <span class="text-xs font-bold text-emerald-600 dark:text-emerald-400 tracking-wider uppercase">Paso 2 de 3</span>
                        <h2 class="text-2xl font-bold text-slate-900 dark:text-white mt-1">Borrador de Declaración y Cálculo de Impuestos</h2>
                        <p class="text-sm text-slate-500 dark:text-slate-400">
                            Cálculo legal bajo el régimen: 
                            <strong class="text-slate-900 dark:text-white">{{ $regimen === 'resico' ? 'RESICO Art. 113-E (Tabla ' . number_format($tasaIsrAplicada, 2) . '%)' : 'Actividad Empresarial Art. 106 LISR (Acumulado Ene-' . \App\Models\DeclaracionMensual::nombreMes($mes) . ')' }}</strong>
                        </p>
                    </div>
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-800">
                        <x-filament::icon icon="heroicon-o-eye" class="w-4 h-4" /> Vista Previa SAT
                    </span>
                </div>

                <!-- Detalle Desglosado en Estilo Hoja de Liquidación SAT -->
                <div class="p-6 rounded-xl bg-slate-900 text-slate-100 font-mono text-sm space-y-3 border border-slate-800 shadow-inner">
                    <div class="text-xs font-sans font-bold text-emerald-400 uppercase tracking-wider mb-2 border-b border-slate-800 pb-2">
                        I. Determinación del Impuesto Sobre la Renta (ISR)
                    </div>

                    @if($regimen === 'actividad_empresarial')
                        <div class="flex justify-between">
                            <span class="text-slate-400">Ingresos Acumulados (Ene - {{ \App\Models\DeclaracionMensual::nombreMes($mes) }}):</span>
                            <span class="font-bold">${{ number_format($ingresosAcumulados, 2) }}</span>
                        </div>

                        <div class="flex justify-between">
                            <span class="text-slate-400">(-) Deducciones Autorizadas Acumuladas:</span>
                            <span class="font-bold text-rose-400">-${{ number_format($deduccionesAcumuladas, 2) }}</span>
                        </div>

                        <div class="flex justify-between pt-2 border-t border-slate-800">
                            <span class="text-slate-300 font-bold">Base Gravable Acumulada (Art. 106 LISR):</span>
                            <span class="font-bold text-emerald-300">${{ number_format($baseGravable, 2) }}</span>
                        </div>

                        <div class="flex justify-between text-xs text-slate-400">
                            <span>(-) Límite Inferior Tarifa Acumulada:</span>
                            <span>${{ number_format($limiteInferior, 2) }}</span>
                        </div>

                        <div class="flex justify-between text-xs text-slate-400">
                            <span>Impuesto Marginal ({{ number_format($tasaIsrAplicada, 2) }}% s/excedente ${{ number_format($excedente, 2) }}):</span>
                            <span>${{ number_format($impuestoMarginal, 2) }}</span>
                        </div>

                        <div class="flex justify-between text-xs text-slate-400">
                            <span>(+) Cuota Fija Acumulada:</span>
                            <span>${{ number_format($cuotaFija, 2) }}</span>
                        </div>

                        <div class="flex justify-between">
                            <span class="text-slate-300">ISR Causado Acumulado:</span>
                            <span class="font-bold">${{ number_format($isrDeterminado, 2) }}</span>
                        </div>

                        <div class="flex justify-between">
                            <span class="text-slate-400">(-) Pagos Provisionales Anteriores del Ejercicio:</span>
                            <span class="font-bold text-rose-400">-${{ number_format($pagosProvisionalesPrevios, 2) }}</span>
                        </div>

                        <div class="flex justify-between">
                            <span class="text-slate-400">(-) ISR Retenido Acumulado:</span>
                            <span class="font-bold text-rose-400">-${{ number_format($retencionesAcumuladas, 2) }}</span>
                        </div>
                    @else
                        <div class="flex justify-between">
                            <span class="text-slate-400">Ingresos Cobrados del Mes (RESICO):</span>
                            <span class="font-bold">${{ number_format($ingresosTotales, 2) }}</span>
                        </div>

                        <div class="flex justify-between pt-2 border-t border-slate-800">
                            <span class="text-slate-300 font-bold">Base Gravable para ISR:</span>
                            <span class="font-bold text-emerald-300">${{ number_format($baseGravable, 2) }}</span>
                        </div>

                        <div class="flex justify-between">
                            <span class="text-slate-400">ISR Causado (Tabla Art. 113-E: {{ number_format($tasaIsrAplicada, 2) }}%):</span>
                            <span class="font-bold">${{ number_format($isrDeterminado, 2) }}</span>
                        </div>

                        <div class="flex justify-between">
                            <span class="text-slate-400">(-) ISR Retenido por Personas Morales:</span>
                            <span class="font-bold text-rose-400">-${{ number_format($retenciones, 2) }}</span>
                        </div>
                    @endif

                    <div class="flex justify-between pt-2 border-t border-slate-800 font-sans">
                        <span class="font-bold text-white text-base">ISR a Pagar al SAT:</span>
                        <span class="font-bold text-emerald-400 text-lg">${{ number_format($isrAPagar, 2) }} MXN</span>
                    </div>

                    <div class="text-xs font-sans font-bold text-emerald-400 uppercase tracking-wider mt-6 pt-4 border-t border-slate-800 pb-2">
                        II. Determinación del Impuesto al Valor Agregado (IVA)
                    </div>

                    <div class="flex justify-between">
                        <span class="text-slate-400">IVA Trasladado (según CFDI 4.0 emitidos):</span>
                        <span class="font-bold">${{ number_format($ivaTrasladado, 2) }}</span>
                    </div>

                    <div class="flex justify-between">
                        <span class="text-slate-400">(-) IVA Acreditable (según gastos deducibles):</span>
                        <span class="font-bold text-rose-400">-${{ number_format($ivaAcreditable, 2) }}</span>
                    </div>

                    @if($retencionesIva > 0)
                        <div class="flex justify-between">
                            <span class="text-slate-400">(-) IVA Retenido por Clientes:</span>
                            <span class="font-bold text-rose-400">-${{ number_format($retencionesIva, 2) }}</span>
                        </div>
                    @endif

                    <div class="flex justify-between pt-2 border-t border-slate-800 font-sans">
                        <span class="font-bold text-white text-base">IVA a Pagar al SAT:</span>
                        <span class="font-bold text-emerald-400 text-lg">${{ number_format($ivaAPagar, 2) }} MXN</span>
                    </div>
                </div>

                <!-- Tarjeta Destacada de Total a Pagar -->
                <div class="p-6 rounded-2xl bg-gradient-to-r from-emerald-950 via-slate-900 to-slate-900 border border-emerald-500/40 text-white flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xl">
                    <div>
                        <span class="text-xs font-bold text-emerald-400 uppercase tracking-wider">Total Consolidado de Contribuciones Federales</span>
                        <h3 class="text-4xl font-extrabold text-white mt-1">${{ number_format($totalAPagar, 2) }} <span class="text-lg font-normal text-slate-400">MXN</span></h3>
                        <p class="text-xs text-slate-400 mt-1">Suma líquida a enterar en el portal bancario mediante Línea de Captura.</p>
                    </div>
                    <div class="w-16 h-16 rounded-2xl bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center text-emerald-400 shrink-0">
                        <x-filament::icon icon="heroicon-o-calculator" class="w-9 h-9" />
                    </div>
                </div>

                <!-- Acciones de Navegación -->
                <div class="flex items-center justify-between pt-4">
                    <button 
                        wire:click="irPaso1" 
                        type="button"
                        class="px-5 py-2.5 rounded-xl font-medium text-sm text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                    >
                        ← Volver al Paso 1
                    </button>

                    <button 
                        wire:click="firmarYEnviarSat" 
                        wire:loading.attr="disabled"
                        type="button"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-xl font-bold text-sm bg-emerald-600 hover:bg-emerald-500 text-white shadow-xl shadow-emerald-600/30 transition-all hover:scale-[1.02] cursor-pointer disabled:opacity-70"
                    >
                        <svg wire:loading wire:target="firmarYEnviarSat" class="animate-spin w-4 h-4 text-white" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <x-filament::icon wire:loading.remove wire:target="firmarYEnviarSat" icon="heroicon-o-shield-check" class="w-5 h-5" />
                        <span wire:loading.remove wire:target="firmarYEnviarSat">Firmar con e.Firma y Enviar al SAT</span>
                        <span wire:loading wire:target="firmarYEnviarSat">Transmitiendo al SAT...</span>
                    </button>
                </div>
            </div>
        @endif

        <!-- PASO 3: ÉXITO Y ACUSE SAT -->
        @if($step === 3)
            <div class="p-10 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm text-center space-y-6">
                <!-- Checkmark animado -->
                <div class="w-20 h-20 rounded-full bg-emerald-100 dark:bg-emerald-950/70 border-4 border-emerald-500/20 text-emerald-500 flex items-center justify-center mx-auto shadow-xl">
                    <x-filament::icon icon="heroicon-o-check" class="w-10 h-10" />
                </div>

                <div class="max-w-md mx-auto space-y-2">
                    <h2 class="text-3xl font-extrabold text-slate-900 dark:text-white">¡Declaración Presentada con Éxito!</h2>
                    <p class="text-sm text-slate-500 dark:text-slate-400">
                        Tu declaración mensual de <strong>{{ $periodoLabel }}</strong> ha sido {{ $firmadaConFielReal ? 'firmada criptográficamente con tu e.Firma (FIEL) real' : 'registrada y generada' }} correctamente.
                    </p>
                </div>

                <!-- Recuadro oficial del acuse -->
                <div class="max-w-lg mx-auto p-6 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 text-left space-y-4 font-mono text-sm">
                    <div class="flex justify-between items-center pb-3 border-b border-slate-200 dark:border-slate-700">
                        <span class="text-xs text-slate-500 font-sans">Folio Oficial de Recepción SAT:</span>
                        <span class="font-bold text-slate-900 dark:text-white text-base">{{ $folioRecepcion }}</span>
                    </div>

                    <div class="flex justify-between items-center">
                        <span class="text-xs text-slate-500 font-sans">Línea de Captura Bancaria:</span>
                        <span class="font-bold text-emerald-600 dark:text-emerald-400 text-sm select-all">{{ $lineaCaptura }}</span>
                    </div>

                    <div class="flex justify-between items-center">
                        <span class="text-xs text-slate-500 font-sans">Fecha y Hora de Presentación:</span>
                        <span class="text-slate-700 dark:text-slate-300">{{ $fechaPresentacion }}</span>
                    </div>

                    <div class="flex justify-between items-center">
                        <span class="text-xs text-slate-500 font-sans">Fecha Límite de Pago:</span>
                        <span class="text-rose-600 dark:text-rose-400 font-bold">{{ $fechaLimitePago }}</span>
                    </div>

                    <div class="flex justify-between items-center pt-3 border-t border-slate-200 dark:border-slate-700 font-sans">
                        <span class="font-bold text-slate-900 dark:text-white">Total a Pagar en Banco:</span>
                        <span class="font-extrabold text-2xl text-emerald-600 dark:text-emerald-400">${{ number_format($totalAPagar, 2) }} MXN</span>
                    </div>
                </div>

                <!-- Botones de Acción -->
                <div class="flex flex-col sm:flex-row items-center justify-center gap-4 pt-4">
                    @if($declaracionGuardadaId)
                        <a 
                            href="{{ route('acuse.sat', ['id' => $declaracionGuardadaId]) }}" 
                            target="_blank"
                            class="inline-flex items-center gap-2 px-6 py-3 rounded-xl font-bold text-sm bg-white dark:bg-slate-800 border-2 border-slate-300 dark:border-slate-700 text-slate-800 dark:text-white hover:bg-slate-50 dark:hover:bg-slate-700 transition-all shadow-sm"
                        >
                            <x-filament::icon icon="heroicon-o-arrow-down-tray" class="w-5 h-5 text-emerald-600" />
                            Descargar Acuse Oficial SAT (PDF / Imprimir)
                        </a>
                    @endif

                    <a 
                        href="{{ url('/admin') }}"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-xl font-bold text-sm bg-slate-900 dark:bg-emerald-600 hover:bg-slate-800 dark:hover:bg-emerald-500 text-white shadow-lg transition-all"
                    >
                        Volver al Panel Principal
                        <x-filament::icon icon="heroicon-m-arrow-right" class="w-4 h-4" />
                    </a>

                    <button 
                        wire:click="reiniciarWizard" 
                        type="button"
                        class="px-4 py-2.5 text-xs text-slate-500 hover:text-slate-700 dark:hover:text-slate-300 cursor-pointer"
                    >
                        Calcular otra declaración
                    </button>
                </div>
            </div>
        @endif

    </div>
</x-filament-panels::page>
