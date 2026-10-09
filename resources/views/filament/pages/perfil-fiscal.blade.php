<x-filament-panels::page>
    <div class="max-w-4xl mx-auto space-y-6">
        <div class="p-8 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-6">
            <div>
                <h2 class="text-xl font-bold text-slate-900 dark:text-white">Datos del Contribuyente Persona Física</h2>
                <p class="text-xs text-slate-500 dark:text-slate-400">Esta información se utiliza para la firma electrónica y expedición de tus declaraciones provisionales ante el SAT.</p>
            </div>

            <form wire:submit="guardar" class="space-y-6">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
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
                        <input type="text" wire:model="rfc" maxlength="13" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm font-mono uppercase text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 outline-none" required />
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
                    <select wire:model="regimen_fiscal" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-sm text-slate-900 dark:text-white focus:ring-2 focus:ring-emerald-500 outline-none">
                        <option value="actividad_empresarial">Actividad Empresarial y Servicios Profesionales (Honorarios)</option>
                        <option value="resico">Régimen Simplificado de Confianza (RESICO)</option>
                        <option value="arrendamiento">Arrendamiento de Inmuebles</option>
                        <option value="sueldos">Sueldos y Salarios (Asimilados)</option>
                    </select>
                </div>

                <!-- Credenciales SAT e.Firma -->
                <div class="p-5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/60 space-y-3">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <x-filament::icon icon="heroicon-o-key" class="w-5 h-5 text-emerald-500" />
                            <h3 class="text-sm font-bold text-slate-900 dark:text-white">Conexión con Servicios Web del SAT (CIEC / e.Firma)</h3>
                        </div>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300">
                            Certificados Válidos
                        </span>
                    </div>
                    <p class="text-xs text-slate-500">Tus certificados .cer y .key están vinculados de forma segura con cifrado AES-256 para la descarga automatizada de CFDIs y sellado de declaraciones.</p>
                </div>

                <div class="flex justify-end pt-2">
                    <button type="submit" class="px-6 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm shadow-md transition-all cursor-pointer">
                        Guardar Perfil Fiscal
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-filament-panels::page>
