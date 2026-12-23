<?php

namespace App\Services;

use App\Models\ComprobanteFiscal;
use App\Models\DeclaracionMensual;
use App\Models\User;
use Carbon\Carbon;

class FiscalDashboardService
{
    public function __construct(
        private readonly ?SatTaxTablesService $taxTables = null,
    ) {}

    /**
     * Determine the target month/year to display on the dashboard:
     * current month if the user has CFDIs in it, otherwise the most recent month with CFDIs,
     * falling back to current month/year if the user has no CFDIs yet.
     *
     * @return array{mes: int, anio: int}
     */
    public function resolveTargetPeriod(?int $userId): array
    {
        $now = now();

        if (! $userId) {
            return ['mes' => $now->month, 'anio' => $now->year];
        }

        $hasCurrentMonth = ComprobanteFiscal::where('user_id', $userId)
            ->where('estado_sat', 'vigente')
            ->where('mes', $now->month)
            ->where('anio', $now->year)
            ->exists();

        if ($hasCurrentMonth) {
            return ['mes' => $now->month, 'anio' => $now->year];
        }

        $latest = ComprobanteFiscal::where('user_id', $userId)
            ->where('estado_sat', 'vigente')
            ->orderByDesc('anio')
            ->orderByDesc('mes')
            ->first(['mes', 'anio']);

        if ($latest) {
            return ['mes' => (int) $latest->mes, 'anio' => (int) $latest->anio];
        }

        return ['mes' => $now->month, 'anio' => $now->year];
    }

    /**
     * Calculate real income, deductions, withholdings, cumulative provisional ISR (Art. 106 LISR),
     * RESICO monthly ISR (Art. 113-E LISR), and monthly definitive IVA.
     *
     * @return array{
     *     mes: int,
     *     anio: int,
     *     periodo_label: string,
     *     ingresos: float,
     *     deducciones: float,
     *     conteo_ingresos: int,
     *     conteo_deducciones: int,
     *     retenciones_isr: float,
     *     retenciones_iva: float,
     *     iva_trasladado: float,
     *     iva_acreditable: float,
     *     ingresos_acumulados: float,
     *     deducciones_acumuladas: float,
     *     retenciones_isr_acumuladas: float,
     *     pagos_provisionales_previos: float,
     *     base_gravable: float,
     *     tasa_isr_aplicada: float,
     *     limite_inferior: float,
     *     cuota_fija: float,
     *     excedente: float,
     *     impuesto_marginal: float,
     *     isr_determinado: float,
     *     isr_a_pagar: float,
     *     iva_a_pagar: float,
     *     total_impuestos: float,
     *     es_acumulativo: bool
     * }
     */
    public function calculateMonthSummary(?User $user, int $mes, int $anio): array
    {
        if (! $user) {
            return [
                'mes' => $mes,
                'anio' => $anio,
                'periodo_label' => DeclaracionMensual::nombreMes($mes).' '.$anio,
                'ingresos' => 0.0,
                'deducciones' => 0.0,
                'conteo_ingresos' => 0,
                'conteo_deducciones' => 0,
                'retenciones_isr' => 0.0,
                'retenciones_iva' => 0.0,
                'iva_trasladado' => 0.0,
                'iva_acreditable' => 0.0,
                'ingresos_acumulados' => 0.0,
                'deducciones_acumuladas' => 0.0,
                'retenciones_isr_acumuladas' => 0.0,
                'pagos_provisionales_previos' => 0.0,
                'base_gravable' => 0.0,
                'tasa_isr_aplicada' => 0.0,
                'limite_inferior' => 0.0,
                'cuota_fija' => 0.0,
                'excedente' => 0.0,
                'impuesto_marginal' => 0.0,
                'isr_determinado' => 0.0,
                'isr_a_pagar' => 0.0,
                'iva_a_pagar' => 0.0,
                'total_impuestos' => 0.0,
                'es_acumulativo' => false,
            ];
        }

        $tables = $this->taxTables ?? app(SatTaxTablesService::class);

        $ingresosQuery = ComprobanteFiscal::where('user_id', $user->id)
            ->where('estado_sat', 'vigente')
            ->where('tipo', 'ingreso')
            ->where('mes', $mes)
            ->where('anio', $anio);

        $ingresos = round((float) (clone $ingresosQuery)->sum('subtotal'), 2);
        $conteoIngresos = (clone $ingresosQuery)->count();
        $ivaTrasladado = round((float) (clone $ingresosQuery)->sum('iva_trasladado'), 2);
        $retencionesIsr = round((float) (clone $ingresosQuery)->sum('isr_retenido'), 2);
        $retencionesIva = round((float) (clone $ingresosQuery)->sum('iva_retenido'), 2);

        $deduccionesQuery = ComprobanteFiscal::where('user_id', $user->id)
            ->where('estado_sat', 'vigente')
            ->where('tipo', 'egreso')
            ->where('es_deducible', true)
            ->where('mes', $mes)
            ->where('anio', $anio);

        $deducciones = round((float) (clone $deduccionesQuery)->sum('subtotal'), 2);
        $conteoDeducciones = (clone $deduccionesQuery)->count();
        $ivaAcreditable = round((float) (clone $deduccionesQuery)->sum('iva_trasladado'), 2);

        $regimen = $user->regimen_fiscal ?? 'actividad_empresarial';

        if ($regimen === 'resico') {
            $resico = $tables->calculateResico($ingresos);
            $ingresosAcumulados = $ingresos;
            $deduccionesAcumuladas = 0.0;
            $retencionesAcumuladas = $retencionesIsr;
            $pagosPrevios = 0.0;
            $baseGravable = $resico['base_gravable'];
            $tasaAplicada = $resico['tasa_aplicable'];
            $limiteInferior = 0.0;
            $cuotaFija = 0.0;
            $excedente = 0.0;
            $impuestoMarginal = 0.0;
            $isrDeterminado = $resico['isr_determinado'];
            $isrAPagar = max(0.0, round($isrDeterminado - $retencionesIsr, 2));
            $esAcumulativo = false;
        } else {
            // Actividad Empresarial / Arrendamiento: Acumulado Ene..Mes + Tarifa Art. 106 LISR
            $ingresosAcumulados = round((float) ComprobanteFiscal::where('user_id', $user->id)
                ->where('estado_sat', 'vigente')
                ->where('tipo', 'ingreso')
                ->where('anio', $anio)
                ->whereBetween('mes', [1, $mes])
                ->sum('subtotal'), 2);

            $deduccionesAcumuladas = round((float) ComprobanteFiscal::where('user_id', $user->id)
                ->where('estado_sat', 'vigente')
                ->where('tipo', 'egreso')
                ->where('es_deducible', true)
                ->where('anio', $anio)
                ->whereBetween('mes', [1, $mes])
                ->sum('subtotal'), 2);

            $retencionesAcumuladas = round((float) ComprobanteFiscal::where('user_id', $user->id)
                ->where('estado_sat', 'vigente')
                ->where('tipo', 'ingreso')
                ->where('anio', $anio)
                ->whereBetween('mes', [1, $mes])
                ->sum('isr_retenido'), 2);

            $pagosPrevios = round((float) DeclaracionMensual::where('user_id', $user->id)
                ->where('anio', $anio)
                ->where('mes', '<', $mes)
                ->whereIn('estado', ['presentada', 'pagada'])
                ->sum('isr_a_pagar'), 2);

            $baseAcumulada = max(0.0, round($ingresosAcumulados - $deduccionesAcumuladas, 2));
            $art106 = $tables->calculateActividadEmpresarial($baseAcumulada, $mes);

            $baseGravable = $art106['base_gravable'];
            $tasaAplicada = $art106['porcentaje_excedente'];
            $limiteInferior = $art106['limite_inferior'];
            $cuotaFija = $art106['cuota_fija'];
            $excedente = $art106['excedente'];
            $impuestoMarginal = $art106['impuesto_marginal'];
            $isrDeterminado = $art106['isr_determinado'];
            $isrAPagar = max(0.0, round($isrDeterminado - $pagosPrevios - $retencionesAcumuladas, 2));
            $esAcumulativo = true;
        }

        $ivaAPagar = max(0.0, round($ivaTrasladado - $ivaAcreditable - $retencionesIva, 2));
        $totalImpuestos = round($isrAPagar + $ivaAPagar, 2);

        return [
            'mes' => $mes,
            'anio' => $anio,
            'periodo_label' => DeclaracionMensual::nombreMes($mes).' '.$anio,
            'ingresos' => $ingresos,
            'deducciones' => $deducciones,
            'conteo_ingresos' => $conteoIngresos,
            'conteo_deducciones' => $conteoDeducciones,
            'retenciones_isr' => $retencionesIsr,
            'retenciones_iva' => $retencionesIva,
            'iva_trasladado' => $ivaTrasladado,
            'iva_acreditable' => $ivaAcreditable,
            'ingresos_acumulados' => $ingresosAcumulados,
            'deducciones_acumuladas' => $deduccionesAcumuladas,
            'retenciones_isr_acumuladas' => $retencionesAcumuladas,
            'pagos_provisionales_previos' => $pagosPrevios,
            'base_gravable' => $baseGravable,
            'tasa_isr_aplicada' => $tasaAplicada,
            'limite_inferior' => $limiteInferior,
            'cuota_fija' => $cuotaFija,
            'excedente' => $excedente,
            'impuesto_marginal' => $impuestoMarginal,
            'isr_determinado' => $isrDeterminado,
            'isr_a_pagar' => $isrAPagar,
            'iva_a_pagar' => $ivaAPagar,
            'total_impuestos' => $totalImpuestos,
            'es_acumulativo' => $esAcumulativo,
        ];
    }

    /**
     * Build a chronological 6-month series ending at the target period.
     *
     * @return array{
     *     labels: array<int, string>,
     *     ingresos: array<int, float>,
     *     deducciones: array<int, float>,
     *     impuestos: array<int, float>
     * }
     */
    public function getHistoricalSeries(?User $user, int $months = 6): array
    {
        $target = $this->resolveTargetPeriod($user?->id);
        $end = Carbon::create($target['anio'], $target['mes'], 1);

        $labels = [];
        $ingresos = [];
        $deducciones = [];
        $impuestos = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $cursor = $end->copy()->subMonthsNoOverflow($i);
            $summary = $this->calculateMonthSummary($user, $cursor->month, $cursor->year);

            $labels[] = $summary['periodo_label'];
            $ingresos[] = $summary['ingresos'];
            $deducciones[] = $summary['deducciones'];
            $impuestos[] = $summary['total_impuestos'];
        }

        return [
            'labels' => $labels,
            'ingresos' => $ingresos,
            'deducciones' => $deducciones,
            'impuestos' => $impuestos,
        ];
    }
}
