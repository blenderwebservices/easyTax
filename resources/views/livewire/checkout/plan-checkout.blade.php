<div class="max-w-4xl mx-auto space-y-8">
    <div class="text-center space-y-2">
        <span class="text-xs font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Paso 2 de 2 · Pago y Facturación</span>
        <h1 class="text-3xl font-extrabold">Finaliza tu suscripción a easyTax</h1>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Resumen del Plan -->
        <div class="p-6 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-4 h-fit">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">Resumen del Plan</h2>
            <select wire:model.live="plan" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-950 text-sm font-bold">
                @foreach($plans as $item)
                    <option value="{{ $item->slug }}">{{ $item->name }} ({{ $item->max_rfcs }} RFCs)</option>
                @endforeach
            </select>

            <div class="pt-3 border-t border-slate-200 dark:border-slate-800 space-y-1">
                <div class="flex justify-between text-sm">
                    <span class="text-slate-500">Capacidad</span>
                    <span class="font-bold">Hasta {{ $selectedPlan->max_rfcs }} RFCs</span>
                </div>
                <div class="flex justify-between text-sm">
                    <span class="text-slate-500">Equivalente mensual</span>
                    <span class="font-mono">${{ number_format((float) $selectedPlan->price_monthly_mxn, 2) }} MXN</span>
                </div>
                <div class="flex justify-between items-baseline pt-2 border-t border-slate-200 dark:border-slate-800">
                    <span class="font-bold">Total Anual</span>
                    <span class="text-2xl font-black text-emerald-600 dark:text-emerald-400 font-mono">
                        ${{ number_format((float) $selectedPlan->price_annual_mxn, 2) }} MXN
                    </span>
                </div>
            </div>
        </div>

        <!-- Pasarelas y Facturación -->
        <div class="lg:col-span-2 p-6 sm:p-8 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xl space-y-6">
            @if($errorMessage)
                <div class="p-4 rounded-xl bg-red-50 dark:bg-red-950/40 border border-red-200 dark:border-red-800 text-xs text-red-700 dark:text-red-300">
                    {{ $errorMessage }}
                </div>
            @endif

            <div class="space-y-3">
                <h2 class="text-base font-bold">1. Selecciona tu método de pago</h2>

                @if(empty($enabledGateways))
                    <p class="text-sm text-amber-600">No hay pasarelas de pago habilitadas en la configuración actual.</p>
                @else
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        @if(isset($enabledGateways['stripe']))
                            <label class="p-4 rounded-2xl border-2 cursor-pointer transition-all {{ $selectedGateway === 'stripe' ? 'border-emerald-500 bg-emerald-50/50 dark:bg-emerald-950/30' : 'border-slate-200 dark:border-slate-800' }}">
                                <div class="flex items-center gap-2.5">
                                    <input type="radio" wire:model.live="selectedGateway" value="stripe" class="text-emerald-600" />
                                    <span class="font-bold text-sm">Tarjeta (Stripe)</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">Crédito / Débito con renovación automática.</p>
                            </label>
                        @endif

                        @if(isset($enabledGateways['mercadopago']))
                            <label class="p-4 rounded-2xl border-2 cursor-pointer transition-all {{ $selectedGateway === 'mercadopago' ? 'border-emerald-500 bg-emerald-50/50 dark:bg-emerald-950/30' : 'border-slate-200 dark:border-slate-800' }}">
                                <div class="flex items-center gap-2.5">
                                    <input type="radio" wire:model.live="selectedGateway" value="mercadopago" class="text-emerald-600" />
                                    <span class="font-bold text-sm">Mercado Pago</span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">Tarjeta, transferencia SPEI, OXXO o Saldo MP.</p>
                            </label>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Facturación CFDI 4.0 -->
            <div class="pt-4 border-t border-slate-200 dark:border-slate-800 space-y-4">
                <label class="flex items-center gap-2.5 cursor-pointer">
                    <input type="checkbox" wire:model.live="requireInvoice" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
                    <span class="font-bold text-sm">Requiero factura (CFDI 4.0)</span>
                </label>

                @if(! $requireInvoice)
                    <p class="text-xs text-slate-500 dark:text-slate-400 bg-slate-50 dark:bg-slate-950 p-3 rounded-xl border border-slate-200 dark:border-slate-800">
                        Podrás solicitar tu factura desde tu panel en <strong>'Mis Pagos'</strong> hasta el último día del mes en curso.
                    </p>
                @else
                    <div class="p-5 rounded-2xl bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800 space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold mb-1">RFC *</label>
                                <input type="text" wire:model.live="billingRfc" maxlength="13" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm font-mono uppercase" />
                                @error('billingRfc') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold mb-1">Código Postal fiscal (5 dígitos) *</label>
                                <input type="text" wire:model="billingPostalCode" maxlength="5" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm font-mono" />
                                @error('billingPostalCode') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold mb-1">Nombre o Razón Social *</label>
                            <input type="text" wire:model="billingLegalName" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm uppercase" />
                            <p class="text-[11px] text-slate-500 mt-1">Ingrésalo exactamente como aparece en tu Constancia de Situación Fiscal, sin régimen societario (ej. sin S.A. de C.V. o S.A.S.).</p>
                            @error('billingLegalName') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-bold mb-1">Régimen Fiscal (SAT) *</label>
                                <select wire:model.live="billingTaxRegime" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                                    @foreach($regimenesOptions as $code => $label)
                                        <option value="{{ $code }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('billingTaxRegime') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label class="block text-xs font-bold mb-1">Uso de CFDI *</label>
                                <select wire:model="billingCfdiUse" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-xs">
                                    @foreach($usosCfdiOptions as $code => $label)
                                        <option value="{{ $code }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('billingCfdiUse') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-bold mb-1">Correo de envío *</label>
                            <input type="email" wire:model="billingEmail" class="w-full px-3 py-2 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-sm" />
                            @error('billingEmail') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                        </div>

                        <label class="flex items-center gap-2 text-xs text-slate-600 dark:text-slate-400 cursor-pointer">
                            <input type="checkbox" wire:model="saveBillingProfile" class="rounded border-slate-300 text-emerald-600" />
                            <span>Guardar estos datos para futuras renovaciones</span>
                        </label>
                    </div>
                @endif
            </div>

            <button type="button" wire:click="proceedToPayment" wire:loading.attr="disabled"
                    class="w-full py-3.5 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm shadow-lg transition-all cursor-pointer disabled:opacity-60">
                Continuar al Pago (${{ number_format((float) $selectedPlan->price_annual_mxn, 2) }} MXN / año)
            </button>
        </div>
    </div>
</div>
