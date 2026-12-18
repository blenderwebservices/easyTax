<?php

namespace App\Filament\Widgets;

use App\Models\User;
use App\Services\FiscalDashboardService;
use Filament\Widgets\ChartWidget;
use Illuminate\Support\Facades\Auth;

class GraficoFiscalWidget extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Histórico Fiscal: Ingresos vs Deducciones vs Impuestos SAT';

    protected ?string $maxHeight = '280px';

    /** @var array<string, string> */
    protected $listeners = [
        'regimen-fiscal-actualizado' => '$refresh',
        'sat-sincronizado' => '$refresh',
    ];

    protected function getData(): array
    {
        $user = Auth::user() ?? User::where('email', 'juan.perez@easytax.mx')->first();
        $history = app(FiscalDashboardService::class)->getHistoricalSeries($user, 6);

        return [
            'datasets' => [
                [
                    'label' => 'Ingresos Cobrados ($)',
                    'data' => $history['ingresos'],
                    'backgroundColor' => '#10b981',
                    'borderColor' => '#059669',
                    'borderWidth' => 1,
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'Deducciones Autorizadas ($)',
                    'data' => $history['deducciones'],
                    'backgroundColor' => '#f43f5e',
                    'borderColor' => '#e11d48',
                    'borderWidth' => 1,
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'Impuesto Estimado SAT ($)',
                    'data' => $history['impuestos'],
                    'backgroundColor' => '#3b82f6',
                    'borderColor' => '#2563eb',
                    'borderWidth' => 1,
                    'borderRadius' => 6,
                ],
            ],
            'labels' => $history['labels'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
