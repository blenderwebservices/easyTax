<x-layouts.public-legal :title="$title">
    <div class="max-w-3xl mx-auto p-6 sm:p-10 rounded-3xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 shadow-sm space-y-6">
        <div class="border-b border-slate-200 dark:border-slate-800 pb-4">
            <span class="text-xs font-bold uppercase tracking-widest text-emerald-600 dark:text-emerald-400">Documentación Legal · easyTax</span>
            <h1 class="text-3xl font-extrabold text-slate-900 dark:text-white mt-1">{{ $title }}</h1>
            <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">Última actualización: {{ $updatedAt }} · Razón Social: AxiaCore Hub S.A.S. de C.V.</p>
        </div>

        <div class="space-y-4 text-sm text-slate-700 dark:text-slate-300 leading-relaxed">
            @foreach($sections as $section)
                <section class="space-y-1.5">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">{{ $section['heading'] }}</h2>
                    <p>{{ $section['body'] }}</p>
                </section>
            @endforeach
        </div>

        <div class="pt-4 border-t border-slate-200 dark:border-slate-800 flex items-center justify-between text-xs text-slate-500">
            <span>Contacto: soporte@easytax.axiacorehub.com</span>
            <a href="{{ url('/') }}" class="font-bold text-emerald-600 dark:text-emerald-400 hover:underline">← Volver al inicio</a>
        </div>
    </div>
</x-layouts.public-legal>
