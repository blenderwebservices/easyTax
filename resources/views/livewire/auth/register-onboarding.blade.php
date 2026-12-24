<div class="max-w-3xl mx-auto space-y-8">
    <div class="text-center space-y-2">
        <span class="text-xs font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Paso 1 de 2 · Onboarding</span>
        <h1 class="text-3xl font-extrabold">Crea tu cuenta en easyTax</h1>
        @if($selectedPlan)
            <p class="text-sm text-slate-600 dark:text-slate-400">
                Plan seleccionado: <strong class="text-emerald-600 dark:text-emerald-400">{{ $selectedPlan->name }}</strong>
                (Hasta {{ $selectedPlan->max_rfcs }} {{ $selectedPlan->max_rfcs === 1 ? 'RFC' : 'RFCs' }} · ${{ number_format((float) $selectedPlan->price_annual_mxn, 2) }} MXN / año)
            </p>
        @endif
    </div>

    <form wire:submit="register" class="p-6 sm:p-8 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-xl space-y-5">
        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Plan de Suscripción *</label>
            <select wire:model.live="plan" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm">
                @foreach($plans as $item)
                    <option value="{{ $item->slug }}">
                        {{ $item->name }} — {{ $item->max_rfcs }} {{ $item->max_rfcs === 1 ? 'RFC' : 'RFCs' }} (${{ number_format((float) $item->price_annual_mxn, 0) }} MXN/año)
                    </option>
                @endforeach
            </select>
            @error('plan') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Correo electrónico *</label>
                <input type="email" wire:model="email" required placeholder="tu@correo.com" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm" />
                @error('email') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">RFC principal *</label>
                <input type="text" wire:model="rfc" maxlength="13" required placeholder="PEAJ890521XXX" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm font-mono uppercase" />
                @error('rfc') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Nombre completo *</label>
                <input type="text" wire:model="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm" />
                @error('name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Teléfono celular (10 dígitos) *</label>
                <input type="text" wire:model="phone" maxlength="10" required placeholder="5512345678" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm font-mono" />
                @error('phone') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">País *</label>
                <input type="text" wire:model="country" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm" />
                @error('country') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">¿Cuál es tu perfil? *</label>
                <select wire:model="profile_type" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm">
                    <option value="taxpayer">Contribuyente / Empresario (autogestión)</option>
                    <option value="accountant">Contador independiente</option>
                    <option value="firm">Despacho contable</option>
                    <option value="student">Estudiante</option>
                </select>
                @error('profile_type') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Contraseña *</label>
                <input type="password" wire:model="password" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm" />
                @error('password') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Confirmar contraseña *</label>
                <input type="password" wire:model="password_confirmation" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm" />
            </div>
        </div>

        <div>
            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">Código de distribuidor / referido (opcional)</label>
            <input type="text" wire:model="referral_code" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-950 text-sm uppercase" />
        </div>

        <label class="flex items-start gap-2.5 text-xs text-slate-600 dark:text-slate-400 cursor-pointer">
            <input type="checkbox" wire:model="terms" class="mt-0.5 rounded border-slate-300 text-emerald-600 focus:ring-emerald-500" />
            <span>Acepto los <strong>Términos y Condiciones</strong> y el <strong>Aviso de Privacidad</strong> de easyTax.</span>
        </label>
        @error('terms') <p class="text-xs text-red-600">{{ $message }}</p> @enderror

        <button type="submit" class="w-full py-3.5 px-6 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-sm shadow-lg transition-all cursor-pointer">
            Crear cuenta y continuar al pago
        </button>
    </form>
</div>
