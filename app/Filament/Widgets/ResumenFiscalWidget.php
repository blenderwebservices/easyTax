<?php

namespace App\Filament\Widgets;

use App\Models\ComprobanteFiscal;
use App\Models\User;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class ResumenFiscalWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    protected function getStats(): array
    {
        $user = Auth::user() ?? User::where('email', 'juan.perez@easytax.mx')->first();
        $userId = $user?->id;
        $regimen = $user?->regimen_fiscal ?? 'actividad_empresarial';

        $mes = 10;
        $anio = 2026;

        $ingresos = ComprobanteFiscal::where('user_id', $userId)
            ->where('tipo', 'ingreso')
            ->where('mes', $mes)
            ->where('anio', $anio)
            ->sum('subtotal');

        $deducciones = ComprobanteFiscal::where('user_id', $userId)
            ->where('tipo', 'egreso')
            ->where('es_deducible', true)
            ->where('mes', $mes)
            ->where('anio', $anio)
            ->sum('subtotal');

        $retenciones = ComprobanteFiscal::where('user_id', $userId)
            ->where('tipo', 'ingreso')
            ->where('mes', $mes)
            ->where('anio', $anio)
            ->sum('isr_retenido');

        // Cálculo de impuestos según régimen
        if ($regimen === 'resico') {
            $baseGravable = $ingresos;
            $isrAPagar = max(0, ($baseGravable * 0.015) - $retenciones);
        } else {
            $baseGravable = max(0, $ingresos - $deducciones);
            $isrAPagar = max(0, ($baseGravable * 0.30) - $retenciones);
        }

        $ivaTrasladado = $ingresos * 0.16;
        $ivaAcreditable = $deducciones * 0.16;
        $ivaAPagar = max(0, $ivaTrasladado - $ivaAcreditable);
        $totalImpuestos = $isrAPagar + $ivaAPagar;

        $format = fn ($num) => '$' . number_format($num, 2, '.', ',') . ' MXN';

        return [
            Stat::make('Ingresos Cobrados (Base ISR)', $format($ingresos))
                ->description('42 facturas de ingresos emitidas (PUE)')
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('info')
                ->chart([95000, 110000, 125000, 138000, 142000, $ingresos]),

            Stat::make('Deducciones Autorizadas', $format($deducciones))
                ->description('18 gastos y compras deducibles')
                ->descriptionIcon('heroicon-m-receipt-percent')
                ->color('danger')
                ->chart([50000, 62000, 69000, 75000, 81000, $deducciones]),

            Stat::make('Impuestos Estimados (Mes)', $format($totalImpuestos))
                ->description(sprintf('ISR: %s | IVA: %s', $format($isrAPagar), $format($ivaAPagar)))
                ->descriptionIcon('heroicon-m-calculator')
                ->color('success')
                ->chart([18000, 22000, 25000, 28000, 27500, $totalImpuestos]),

            Stat::make('Retenciones por Clientes (ISR)', '-' . $format($retenciones))
                ->description('Impuestos retenidos acreditables a tu favor')
                ->descriptionIcon('heroicon-m-shield-check')
                ->color('warning'),
        ];
    }
}
