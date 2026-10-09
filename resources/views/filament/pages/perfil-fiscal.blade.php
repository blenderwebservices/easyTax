<x-filament-panels::page>
    <div class="max-w-5xl mx-auto space-y-8">
        <!-- Tarjeta de Datos Generales del Contribuyente -->
        <div class="p-8 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-slate-100 dark:border-slate-800 pb-5">
                <div>
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white flex items-center gap-2">
                        <x-filament::icon icon="heroicon-o-user-circle" class="w-6 h-6 text-emerald-500" />
                        Identidad Fiscal del Contribuyente
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Información registrada ante el Servicio de Administración Tributaria (SAT).
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        RFC Activo y Verificado
                    </span>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nombre Completo</label>
                    <input type="text" wire:model="name" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 outline-none" required />
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Correo Electrónico (Buzón Tributario)</label>
                    <input type="email" wire:model="email" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 outline-none" required />
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">RFC con Homoclave (13 dígitos)</label>
                    <input type="text" wire:model="rfc" maxlength="13" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-mono uppercase font-bold text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 outline-none" required />
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">CURP (18 dígitos)</label>
                    <input type="text" wire:model="curp" maxlength="18" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-mono uppercase text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 outline-none" />
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Razón Social o Nombre Comercial</label>
                    <input type="text" wire:model="razon_social" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm uppercase text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 outline-none" />
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Código Postal Domicilio Fiscal</label>
                    <input type="text" wire:model="codigo_postal" maxlength="5" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-mono text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 outline-none" />
                </div>
            </div>

            <!-- Selección de Régimen -->
            <div class="pt-4 border-t border-slate-200 dark:border-slate-800">
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-2">Régimen Fiscal Principal Inscrito en SAT</label>
                <select wire:model="regimen_fiscal" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-medium text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 outline-none">
                    <option value="actividad_empresarial">612 - Personas Físicas con Actividades Empresariales y Profesionales (Honorarios)</option>
                    <option value="resico">626 - Régimen Simplificado de Confianza (RESICO)</option>
                    <option value="arrendamiento">606 - Arrendamiento de Inmuebles</option>
                    <option value="sueldos">605 - Sueldos y Salarios e Ingresos Asimilados</option>
                </select>
            </div>
        </div>

        <!-- Módulo de Certificados y Firmas Digitales (FIEL vs CSD) -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Tarjeta 1: FIEL / e.Firma -->
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between space-y-5">
                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400">
                                <x-filament::icon icon="heroicon-o-identification" class="w-6 h-6" />
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900 dark:text-white">FIEL (e.Firma Portable)</h3>
                                <p class="text-xs text-slate-500">Firma Electrónica Avanzada</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">
                            Vigente ({{ $fiel_vigencia ?? '2028' }})
                        </span>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/60 text-xs text-slate-600 dark:text-slate-300 space-y-1">
                        <p class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                            <x-filament::icon icon="heroicon-o-check-circle" class="w-4 h-4 text-emerald-500" />
                            Uso exclusivo en easyTax:
                        </p>
                        <ul class="list-disc list-inside space-y-0.5 text-slate-500 dark:text-slate-400 text-[11px]">
                            <li>Descarga masiva de XMLs vía WebService Oficial del SAT.</li>
                            <li>Autenticación y sellado de declaraciones mensuales.</li>
                            <li>Consulta de opinión de cumplimiento (32-D).</li>
                        </ul>
                    </div>

                    <div class="space-y-3 pt-1">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Certificado (.cer)</label>
                            <div class="flex items-center justify-between px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 text-xs">
                                <span class="font-mono text-slate-700 dark:text-slate-300">fiel_{{ strtolower($rfc) }}.cer</span>
                                <span class="text-emerald-600 font-bold text-[11px]">✓ Cargado</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Llave Privada (.key)</label>
                            <div class="flex items-center justify-between px-3 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 text-xs">
                                <span class="font-mono text-slate-700 dark:text-slate-300">fiel_{{ strtolower($rfc) }}.key</span>
                                <span class="text-emerald-600 font-bold text-[11px]">✓ Cifrado AES-256</span>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Contraseña de Clave Privada</label>
                            <input type="password" wire:model="fiel_password" placeholder="••••••••••" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-emerald-500" />
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" wire:click="probarConexionFiel" class="w-full py-2.5 px-4 rounded-xl border border-emerald-300 dark:border-emerald-700/60 bg-emerald-50/80 dark:bg-emerald-950/40 hover:bg-emerald-100 dark:hover:bg-emerald-900/40 text-emerald-700 dark:text-emerald-300 text-xs font-bold flex items-center justify-center gap-2 transition-all cursor-pointer">
                        <x-filament::icon icon="heroicon-o-signal" class="w-4 h-4" />
                        Probar Conexión WebService SAT
                    </button>
                </div>
            </div>

            <!-- Tarjeta 2: CSD (Certificado de Sello Digital) -->
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col justify-between space-y-5">
                <div class="space-y-4">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-2.5">
                            <div class="p-2.5 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400">
                                <x-filament::icon icon="heroicon-o-shield-check" class="w-6 h-6" />
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900 dark:text-white">CSD (Sello Digital)</h3>
                                <p class="text-xs text-slate-500">Emisión y Timbrado CFDI 4.0</p>
                            </div>
                        </div>
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-semibold bg-blue-100 dark:bg-blue-950/70 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                            Activo ({{ $csd_vigencia ?? '2027' }})
                        </span>
                    </div>

                    <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/50 border border-slate-200/80 dark:border-slate-700/60 text-xs text-slate-600 dark:text-slate-300 space-y-1">
                        <p class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                            <x-filament::icon icon="heroicon-o-document-check" class="w-4 h-4 text-blue-500" />
                            Operaciones habilitadas con CSD:
                        </p>
                        <ul class="list-disc list-inside space-y-0.5 text-slate-500 dark:text-slate-400 text-[11px]">
                            <li>Emisión y timbrado de facturas de ingresos (CFDI 4.0).</li>
                            <li><strong>Factura Global mensual</strong> (ventas al público en general).</li>
                            <li>Complementos de Pago (REP) y Solicitudes de Cancelación.</li>
                        </ul>
                    </div>

                    <div class="space-y-3 pt-1">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">No. de Serie del Certificado</label>
                            <input type="text" wire:model="csd_numero_serie" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-800 text-xs font-mono font-bold text-slate-800 dark:text-slate-200 outline-none focus:ring-2 focus:ring-blue-500" />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Certificado (.cer)</label>
                                <div class="px-2.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 text-[11px] truncate font-mono text-slate-700 dark:text-slate-300">
                                    csd_{{ strtolower($rfc) }}.cer
                                </div>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Llave (.key)</label>
                                <div class="px-2.5 py-2 rounded-lg border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 text-[11px] truncate font-mono text-slate-700 dark:text-slate-300">
                                    csd_{{ strtolower($rfc) }}.key
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-slate-600 dark:text-slate-400 mb-1">Contraseña de Clave CSD</label>
                            <input type="password" wire:model="csd_password" placeholder="••••••••••" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white outline-none focus:ring-2 focus:ring-blue-500" />
                        </div>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 dark:border-slate-800">
                    <button type="button" wire:click="probarSelladoCsd" class="w-full py-2.5 px-4 rounded-xl border border-blue-300 dark:border-blue-700/60 bg-blue-50/80 dark:bg-blue-950/40 hover:bg-blue-100 dark:hover:bg-blue-900/40 text-blue-700 dark:text-blue-300 text-xs font-bold flex items-center justify-center gap-2 transition-all cursor-pointer">
                        <x-filament::icon icon="heroicon-o-lock-closed" class="w-4 h-4" />
                        Verificar Par de Llaves CSD
                    </button>
                </div>
            </div>
        </div>

        <!-- Botón General Guardar Perfil -->
        <div class="flex justify-end pt-2">
            <button type="button" wire:click="guardar" class="px-8 py-3 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm shadow-md transition-all cursor-pointer flex items-center gap-2">
                <x-filament::icon icon="heroicon-o-check" class="w-5 h-5" />
                Guardar Configuración Fiscal Completa
            </button>
        </div>
    </div>
</x-filament-panels::page>
