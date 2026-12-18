<x-filament-panels::page>
    <div class="max-w-5xl mx-auto space-y-6">
        <!-- Encabezado y política de retención de versión única -->
        <div class="p-6 rounded-2xl bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 border border-slate-700/70 shadow-xl text-white">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <div class="flex items-start gap-4">
                    <div class="w-12 h-12 rounded-xl bg-emerald-500/20 border border-emerald-500/40 flex items-center justify-center text-emerald-400 shrink-0">
                        <x-filament::icon icon="heroicon-o-document-check" class="w-7 h-7" />
                    </div>
                    <div class="space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-lg font-bold tracking-tight text-white">Centro de Documentos Oficiales SAT</h2>
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                                RFC: {{ $rfc ?: 'SIN RFC' }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-300">
                            Contribuyente: <strong>{{ $razonSocial }}</strong> · {{ $regimenNombre }}
                        </p>
                        <p class="text-xs text-slate-400">
                            Por seguridad y control de vigencia, el sistema <strong class="text-emerald-300">solo almacena y habilita la descarga de la última versión solicitada</strong> de cada documento, eliminando automáticamente versiones anteriores.
                        </p>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tarjetas de Documentos SAT -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Tarjeta 1: Constancia de Situación Fiscal -->
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between space-y-6">
                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400">
                                <x-filament::icon icon="heroicon-o-identification" class="w-6 h-6" />
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900 dark:text-white">Constancia de Situación Fiscal</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Incluye Cédula de Identificación Fiscal (CIF)</p>
                            </div>
                        </div>

                        @if($constancia)
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 shrink-0">
                                Versión #{{ $constancia['version'] }} lista
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700 shrink-0">
                                No solicitada
                            </span>
                        @endif
                    </div>

                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Documento oficial que acredita tu inscripción en el RFC, domicilio fiscal (código postal), régimen fiscal activo y obligaciones tributarias vigentes para facturación CFDI 4.0.
                    </p>

                    @if($constancia)
                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 space-y-2.5 text-xs">
                            <div class="flex items-center justify-between pb-2 border-b border-slate-200 dark:border-slate-700">
                                <span class="text-slate-500 dark:text-slate-400">Folio última emisión:</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-white">{{ $constancia['folio'] }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400">Fecha de solicitud:</span>
                                <span class="font-mono text-slate-700 dark:text-slate-300">{{ $constancia['solicitado_at'] }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400">Estatus en padrón:</span>
                                <span class="font-bold text-emerald-600 dark:text-emerald-400">ACTIVO</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400">Archivo almacenado:</span>
                                <span class="font-mono text-slate-600 dark:text-slate-400">{{ $constancia['tamano_kb'] }} · SHA-256 {{ $constancia['hash_corto'] }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400">Autenticación:</span>
                                <span class="font-medium text-slate-700 dark:text-slate-300">
                                    {{ $constancia['firmado_con_fiel'] ? 'Firmado con tu e.Firma (FIEL)' : 'Sello Digital SAT' }}
                                </span>
                            </div>
                        </div>
                    @else
                        <div class="p-4 rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/30 text-center space-y-1">
                            <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">Aún no hay una versión almacenada</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                Pulsa el botón inferior para solicitar tu Constancia actualizada y habilitar su descarga.
                            </p>
                        </div>
                    @endif
                </div>

                <div class="space-y-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                    @if($constancia)
                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <a
                                href="{{ route('documentos-fiscales.descargar', ['tipo' => 'constancia_situacion_fiscal', 'folio' => $constancia['folio']]) }}"
                                class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl font-bold text-xs bg-emerald-600 hover:bg-emerald-500 text-white shadow-md shadow-emerald-600/20 transition-all"
                            >
                                <x-filament::icon icon="heroicon-o-arrow-down-tray" class="w-4 h-4" />
                                Descargar Última Versión (PDF)
                            </a>

                            <a
                                href="{{ route('documentos-fiscales.vista', ['tipo' => 'constancia_situacion_fiscal', 'folio' => $constancia['folio']]) }}"
                                target="_blank"
                                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl font-semibold text-xs bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition-colors"
                            >
                                <x-filament::icon icon="heroicon-o-printer" class="w-4 h-4" />
                                Vista Imprimible
                            </a>
                        </div>
                    @endif

                    <button
                        type="button"
                        wire:click="solicitarConstancia"
                        wire:loading.attr="disabled"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl font-bold text-xs transition-all cursor-pointer disabled:opacity-70 {{ $constancia ? 'bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700' : 'bg-emerald-600 hover:bg-emerald-500 text-white shadow-lg shadow-emerald-600/25' }}"
                    >
                        <svg wire:loading wire:target="solicitarConstancia" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <x-filament::icon wire:loading.remove wire:target="solicitarConstancia" icon="heroicon-o-arrow-path" class="w-4 h-4" />
                        <span wire:loading.remove wire:target="solicitarConstancia">
                            {{ $constancia ? 'Solicitar Nueva Versión (Reemplaza la anterior)' : 'Solicitar Constancia de Situación Fiscal' }}
                        </span>
                        <span wire:loading wire:target="solicitarConstancia">Generando Constancia SAT...</span>
                    </button>
                </div>
            </div>

            <!-- Tarjeta 2: Opinión del Cumplimiento de Obligaciones Fiscales (32-D) -->
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between space-y-6">
                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3">
                            <div class="p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400">
                                <x-filament::icon icon="heroicon-o-shield-check" class="w-6 h-6" />
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900 dark:text-white">Opinión de Cumplimiento (32-D)</h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400">Artículo 32-D del Código Fiscal de la Federación</p>
                            </div>
                        </div>

                        @if($opinion)
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 shrink-0">
                                Versión #{{ $opinion['version'] }} lista
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700 shrink-0">
                                No solicitada
                            </span>
                        @endif
                    </div>

                    <p class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed">
                        Reporte oficial sobre el estado de cumplimiento de tus declaraciones provisionales, definitivas y situación en el RFC para contrataciones con clientes, proveedores o dependencias.
                    </p>

                    @if($opinion)
                        <div class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 space-y-2.5 text-xs">
                            <div class="flex items-center justify-between pb-2 border-b border-slate-200 dark:border-slate-700">
                                <span class="text-slate-500 dark:text-slate-400">Folio última emisión:</span>
                                <span class="font-mono font-bold text-slate-900 dark:text-white">{{ $opinion['folio'] }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400">Sentido de la opinión:</span>
                                @if($opinion['sentido'] === 'positiva')
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-bold bg-emerald-100 dark:bg-emerald-950/80 text-emerald-700 dark:text-emerald-300">
                                        POSITIVA
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md font-bold bg-amber-100 dark:bg-amber-950/80 text-amber-700 dark:text-amber-300">
                                        NEGATIVA
                                    </span>
                                @endif
                            </div>
                            @if($opinion['periodos_pendientes'] !== [])
                                <div class="p-2.5 rounded-lg bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-[11px] text-amber-800 dark:text-amber-300">
                                    <strong>Periodos pendientes detectados:</strong> {{ implode(', ', $opinion['periodos_pendientes']) }}
                                </div>
                            @endif
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400">Fecha de solicitud:</span>
                                <span class="font-mono text-slate-700 dark:text-slate-300">{{ $opinion['solicitado_at'] }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400">Vigencia (30 días):</span>
                                <span class="font-mono text-slate-700 dark:text-slate-300">Hasta {{ $opinion['vigente_hasta'] }}</span>
                            </div>
                            <div class="flex items-center justify-between">
                                <span class="text-slate-500 dark:text-slate-400">Archivo almacenado:</span>
                                <span class="font-mono text-slate-600 dark:text-slate-400">{{ $opinion['tamano_kb'] }} · SHA-256 {{ $opinion['hash_corto'] }}</span>
                            </div>
                        </div>
                    @else
                        <div class="p-4 rounded-xl border border-dashed border-slate-300 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800/30 text-center space-y-1">
                            <p class="text-xs font-semibold text-slate-700 dark:text-slate-300">Aún no hay una versión almacenada</p>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">
                                Pulsa el botón inferior para consultar tus obligaciones y generar tu Opinión 32-D más reciente.
                            </p>
                        </div>
                    @endif
                </div>

                <div class="space-y-3 pt-2 border-t border-slate-100 dark:border-slate-800">
                    @if($opinion)
                        <div class="flex flex-col sm:flex-row gap-2.5">
                            <a
                                href="{{ route('documentos-fiscales.descargar', ['tipo' => 'opinion_cumplimiento', 'folio' => $opinion['folio']]) }}"
                                class="flex-1 inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl font-bold text-xs bg-emerald-600 hover:bg-emerald-500 text-white shadow-md shadow-emerald-600/20 transition-all"
                            >
                                <x-filament::icon icon="heroicon-o-arrow-down-tray" class="w-4 h-4" />
                                Descargar Última Versión (PDF)
                            </a>

                            <a
                                href="{{ route('documentos-fiscales.vista', ['tipo' => 'opinion_cumplimiento', 'folio' => $opinion['folio']]) }}"
                                target="_blank"
                                class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl font-semibold text-xs bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 transition-colors"
                            >
                                <x-filament::icon icon="heroicon-o-printer" class="w-4 h-4" />
                                Vista Imprimible
                            </a>
                        </div>
                    @endif

                    <button
                        type="button"
                        wire:click="solicitarOpinion"
                        wire:loading.attr="disabled"
                        class="w-full inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-xl font-bold text-xs transition-all cursor-pointer disabled:opacity-70 {{ $opinion ? 'bg-white dark:bg-slate-800 border border-slate-300 dark:border-slate-700 text-slate-800 dark:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-700' : 'bg-emerald-600 hover:bg-emerald-500 text-white shadow-lg shadow-emerald-600/25' }}"
                    >
                        <svg wire:loading wire:target="solicitarOpinion" class="animate-spin w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                        </svg>
                        <x-filament::icon wire:loading.remove wire:target="solicitarOpinion" icon="heroicon-o-arrow-path" class="w-4 h-4" />
                        <span wire:loading.remove wire:target="solicitarOpinion">
                            {{ $opinion ? 'Solicitar Nueva Versión (Reemplaza la anterior)' : 'Solicitar Opinión de Cumplimiento' }}
                        </span>
                        <span wire:loading wire:target="solicitarOpinion">Consultando Obligaciones SAT...</span>
                    </button>
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::page>
