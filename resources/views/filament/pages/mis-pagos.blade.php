<x-filament-panels::page>
    <div class="max-w-5xl mx-auto space-y-6">
        <!-- Suscripción Actual -->
        <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <span class="text-xs font-bold uppercase tracking-wider text-emerald-600 dark:text-emerald-400">Suscripción Actual</span>
                @if($subscription)
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white mt-1">
                        Plan {{ $subscription->plan?->name }} ({{ $user->activeTaxpayers()->count() }} / {{ $subscription->maxAllowedRfcs() }} RFCs)
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Vigente hasta {{ $subscription->ends_at?->format('d/m/Y') ?? 'Sin vencimiento' }}
                    </p>
                @else
                    <h2 class="text-xl font-bold text-slate-900 dark:text-white mt-1">Sin suscripción anual activa</h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Contrata un plan para administrar múltiples RFCs.</p>
                @endif
            </div>

            <a href="{{ route('checkout.index') }}"
               class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold text-center transition-all">
                {{ $subscription ? 'Cambiar / Mejorar Plan' : 'Contratar Plan' }}
            </a>
        </div>

        <!-- Modal / Formulario inline de Solicitud de Factura -->
        @if($requestingPaymentId)
            <div class="p-6 rounded-2xl bg-white dark:bg-slate-900 border-2 border-emerald-500 shadow-lg space-y-4">
                <div class="flex items-center justify-between">
                    <h3 class="text-base font-bold text-slate-900 dark:text-white">Solicitar Factura (CFDI 4.0)</h3>
                    <button type="button" wire:click="$set('requestingPaymentId', null)" class="text-xs text-slate-500 hover:text-slate-800 cursor-pointer">Cancelar</button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-bold mb-1">RFC *</label>
                        <input type="text" wire:model.live="rfc" maxlength="13" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono uppercase" />
                        @error('rfc') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Código Postal fiscal (5 dígitos) *</label>
                        <input type="text" wire:model="postal_code" maxlength="5" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm font-mono" />
                        @error('postal_code') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold mb-1">Nombre o Razón Social *</label>
                    <input type="text" wire:model="legal_name" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm uppercase" />
                    <p class="text-[11px] text-slate-500 mt-1">Ingrésalo exactamente como aparece en tu Constancia de Situación Fiscal, sin régimen societario.</p>
                    @error('legal_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-bold mb-1">Régimen Fiscal *</label>
                        <select wire:model.live="tax_regime_code" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                            @foreach($regimenesOptions as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Uso de CFDI *</label>
                        <select wire:model="cfdi_use_code" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-xs">
                            @foreach($usosCfdiOptions as $code => $label)
                                <option value="{{ $code }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold mb-1">Correo de envío *</label>
                        <input type="email" wire:model="billing_email" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-sm" />
                    </div>
                </div>

                <div class="flex items-center justify-between pt-2">
                    <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400">
                        <input type="checkbox" wire:model="save_profile" class="rounded border-slate-300 text-emerald-600" />
                        <span>Guardar datos para futuras renovaciones</span>
                    </label>
                    <button type="button" wire:click="enviarSolicitudFactura" class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold cursor-pointer">
                        Confirmar Solicitud de Factura
                    </button>
                </div>
            </div>
        @endif

        <!-- Historial de Pagos -->
        <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm overflow-hidden">
            <div class="p-6 border-b border-slate-200 dark:border-slate-800">
                <h3 class="text-base font-bold text-slate-900 dark:text-white">Historial de Pagos y Facturas</h3>
            </div>

            @if($payments->isEmpty())
                <div class="p-8 text-center text-sm text-slate-500">Aún no tienes pagos registrados.</div>
            @else
                <div class="divide-y divide-slate-200 dark:divide-slate-800">
                    @foreach($payments as $payment)
                        <div class="p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                            <div class="space-y-1">
                                <p class="font-bold text-sm text-slate-900 dark:text-white">
                                    Plan {{ $payment->subscription?->plan?->name ?? 'easyTax' }}
                                    <span class="font-mono text-xs text-slate-500">({{ strtoupper($payment->payment_provider) }})</span>
                                </p>
                                <p class="text-xs text-slate-500">
                                    Monto: <strong class="font-mono">${{ number_format((float) $payment->amount_mxn, 2) }} MXN</strong>
                                    · Fecha: {{ ($payment->paid_at ?? $payment->created_at)->format('d/m/Y') }}
                                    · Estado: <span class="uppercase font-semibold">{{ $payment->status }}</span>
                                </p>
                            </div>

                            <div class="flex items-center gap-2">
                                @if($payment->invoice && $payment->invoice->status === 'issued')
                                    <a href="{{ route('invoices.download.xml', ['invoice' => $payment->invoice->id]) }}"
                                       class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-700 text-xs font-bold hover:bg-slate-100 dark:hover:bg-slate-800">
                                        Descargar XML
                                    </a>
                                    <a href="{{ route('invoices.download.pdf', ['invoice' => $payment->invoice->id]) }}"
                                       class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-500">
                                        Descargar PDF
                                    </a>
                                @elseif($payment->invoice)
                                    <span class="px-3 py-1.5 rounded-lg bg-amber-100 dark:bg-amber-950/60 text-amber-800 dark:text-amber-300 text-xs font-semibold">
                                        Factura en emisión ({{ $payment->invoice->status }})
                                    </span>
                                @elseif($payment->canRequestInvoice())
                                    <button type="button" wire:click="abrirSolicitudFactura({{ $payment->id }})"
                                            class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold cursor-pointer">
                                        Solicitar Factura (CFDI 4.0)
                                    </button>
                                @elseif($payment->status === 'approved')
                                    <span class="text-xs text-slate-400 italic">
                                        El periodo para facturar este pago (mes calendario) ha concluido.
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
</x-filament-panels::page>
