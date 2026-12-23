<?php

namespace App\Services;

class SatTaxTablesService
{
    /**
     * Tabla mensual oficial RESICO Personas Físicas (Art. 113-E LISR).
     * [limite_superior, tasa_porcentaje]
     *
     * @var array<int, array{0: float, 1: float}>
     */
    private const RESICO_MONTHLY_TABLE = [
        [25000.00, 1.00],
        [50000.00, 1.10],
        [83333.33, 1.50],
        [208333.33, 2.00],
        [3500000.00, 2.50],
    ];

    /**
     * Tarifa mensual Art. 96 / Art. 106 LISR (Anexo 8 RMF).
     * [limite_inferior, limite_superior, cuota_fija, porcentaje_excedente]
     *
     * @var array<int, array{0: float, 1: float, 2: float, 3: float}>
     */
    private const LISR_MONTHLY_TABLE = [
        [0.01, 746.04, 0.00, 1.92],
        [746.05, 6332.05, 14.32, 6.40],
        [6332.06, 11128.01, 371.83, 10.88],
        [11128.02, 12935.82, 893.63, 16.00],
        [12935.83, 15487.71, 1182.88, 17.92],
        [15487.72, 31236.49, 1640.18, 21.36],
        [31236.50, 49233.00, 5004.12, 23.52],
        [49233.01, 93993.90, 9236.89, 30.00],
        [93993.91, 125325.20, 22665.17, 32.00],
        [125325.21, 375975.61, 32691.18, 34.00],
        [375975.62, INF, 117912.32, 35.00],
    ];

    /**
     * Calculate monthly ISR for RESICO (Art. 113-E LISR).
     *
     * @return array{
     *     base_gravable: float,
     *     tasa_aplicable: float,
     *     isr_determinado: float
     * }
     */
    public function calculateResico(float $ingresosCobrados): array
    {
        $base = max(0.0, round($ingresosCobrados, 2));

        if ($base <= 0.0) {
            return [
                'base_gravable' => 0.0,
                'tasa_aplicable' => 1.00,
                'isr_determinado' => 0.0,
            ];
        }

        $tasa = 2.50;
        foreach (self::RESICO_MONTHLY_TABLE as [$limiteSuperior, $tasaTramo]) {
            if ($base <= $limiteSuperior) {
                $tasa = $tasaTramo;
                break;
            }
        }

        return [
            'base_gravable' => $base,
            'tasa_aplicable' => $tasa,
            'isr_determinado' => round($base * ($tasa / 100), 2),
        ];
    }

    /**
     * Calculate cumulative provisional ISR for Actividad Empresarial y Profesional (Art. 106 LISR).
     * Multiplies the monthly Art. 96/106 table by the number of elapsed months (1..12).
     *
     * @return array{
     *     base_gravable: float,
     *     limite_inferior: float,
     *     cuota_fija: float,
     *     porcentaje_excedente: float,
     *     excedente: float,
     *     impuesto_marginal: float,
     *     isr_determinado: float
     * }
     */
    public function calculateActividadEmpresarial(float $baseAcumulada, int $mes): array
    {
        $mes = max(1, min(12, $mes));
        $base = max(0.0, round($baseAcumulada, 2));

        if ($base <= 0.0) {
            return [
                'base_gravable' => 0.0,
                'limite_inferior' => 0.0,
                'cuota_fija' => 0.0,
                'porcentaje_excedente' => 1.92,
                'excedente' => 0.0,
                'impuesto_marginal' => 0.0,
                'isr_determinado' => 0.0,
            ];
        }

        $selectedBracket = self::LISR_MONTHLY_TABLE[0];

        foreach (self::LISR_MONTHLY_TABLE as $index => $bracket) {
            $limInf = $index === 0 ? 0.01 : round($bracket[0] * $mes, 2);
            $limSup = $bracket[1] === INF ? INF : round($bracket[1] * $mes, 2);
            $cuotaFija = round($bracket[2] * $mes, 2);
            $porcentaje = $bracket[3];

            if ($base >= $limInf && $base <= $limSup) {
                $selectedBracket = [$limInf, $limSup, $cuotaFija, $porcentaje];
                break;
            }
        }

        [$limInf, , $cuotaFija, $porcentaje] = $selectedBracket;
        $excedente = max(0.0, round($base - $limInf, 2));
        $impuestoMarginal = round($excedente * ($porcentaje / 100), 2);
        $isrDeterminado = round($cuotaFija + $impuestoMarginal, 2);

        return [
            'base_gravable' => $base,
            'limite_inferior' => $limInf,
            'cuota_fija' => $cuotaFija,
            'porcentaje_excedente' => $porcentaje,
            'excedente' => $excedente,
            'impuesto_marginal' => $impuestoMarginal,
            'isr_determinado' => $isrDeterminado,
        ];
    }
}
