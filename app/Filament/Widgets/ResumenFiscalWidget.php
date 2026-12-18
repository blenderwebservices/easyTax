<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Services\FiscalDashboardService;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;
use Illuminate\Support\Facades\Auth;

class ResumenFiscalWidget extends StatsOverviewWidget
{
    protected static ?int $sort = 2;

    /** @var array<string, string> */
    protected $listeners = [
        'regimen-fiscal-actualizado' => '$refresh',
        'sat-sincronizado' => '$refresh',
    ];

    protected function getStats(): array
    {
        $user = Auth::user() ?? User::where('email', 'juan.perez@easytax.mx')->first();
        $service = app(FiscalDashboardService::class);

        $period = $service->resolveTargetPeriod($user?->id);
        $summary = $service->calculateMonthSummary($user, $period['mes'], $period['anio']);
        $history = $service->getHistoricalSeries($user, 6);

        $format = fn (float $num): string => '$'.number_format($num, 2, '.', ',').' MXN';

        return [
            Stat::make('Ingresos Cobrados (Base ISR)', $format($summary['ingresos']))
                ->description("{$summary['conteo_ingresos']} facturas emitidas vigentes ({$summary['periodo_label']})")
                ->descriptionIcon('heroicon-m-arrow-trending-up')
                ->color('info')
                ->chart($history['ingresos']),

            Stat::make('Deducciones Autorizadas', $format($summary['deducciones']))
                ->description("{$summary['conteo_deducciones']} gastos deducibles vigentes ({$summary['periodo_label']})")
                ->descriptionIcon('heroicon-m-receipt-percent')
                ->color('danger')
                ->chart($history['deducciones']),

            Stat::make('Impuestos Estimados (Mes)', $format($summary['total_impuestos']))
                ->description(sprintf('ISR: %s | IVA: %s', $format($summary['isr_a_pagar']), $format($summary['iva_a_pagar'])))
                ->descriptionIcon('heroicon-m-calculator')
                ->color('success')
                ->chart($history['impuestos']),

            Stat::make('Retenciones por Clientes (ISR)', '-'.$format($summary['retenciones_isr']))
                ->description(
                    $summary['retenciones_iva'] > 0
                        ? 'ISR retenido + '.$format($summary['retenciones_iva']).' IVA retenido'
                        : 'Impuestos retenidos acreditables a tu favor'
                )
                ->descriptionIcon('heroicon-m-shield-check')
                ->color('warning'),
        ];
    }
}
