<?php

namespace App\Filament\Widgets;

use Filament\Widgets\ChartWidget;

class GraficoFiscalWidget extends ChartWidget
{
    protected static ?int $sort = 3;

    protected ?string $heading = 'Histórico Fiscal: Ingresos vs Deducciones vs Impuestos SAT';

    protected ?string $maxHeight = '280px';

    protected function getData(): array
    {
        return [
            'datasets' => [
                [
                    'label' => 'Ingresos Cobrados ($)',
                    'data' => [115000, 128000, 134000, 135000, 142000, 150000],
                    'backgroundColor' => '#10b981',
                    'borderColor' => '#059669',
                    'borderWidth' => 1,
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'Deducciones Autorizadas ($)',
                    'data' => [62000, 71000, 75000, 78000, 81000, 85000],
                    'backgroundColor' => '#f43f5e',
                    'borderColor' => '#e11d48',
                    'borderWidth' => 1,
                    'borderRadius' => 6,
                ],
                [
                    'label' => 'Impuesto Pagado SAT ($)',
                    'data' => [21500, 24300, 26100, 25200, 26800, 29900],
                    'backgroundColor' => '#3b82f6',
                    'borderColor' => '#2563eb',
                    'borderWidth' => 1,
                    'borderRadius' => 6,
                ],
            ],
            'labels' => ['Mayo 2026', 'Junio 2026', 'Julio 2026', 'Agosto 2026', 'Septiembre 2026', 'Octubre 2026'],
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }
}
