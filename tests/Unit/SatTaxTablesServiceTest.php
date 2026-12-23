<?php

namespace Tests\Unit;

use App\Services\SatTaxTablesService;
use PHPUnit\Framework\TestCase;

class SatTaxTablesServiceTest extends TestCase
{
    public function test_resico_brackets_apply_official_monthly_rates(): void
    {
        $service = new SatTaxTablesService;

        $t1 = $service->calculateResico(20000.00);
        $this->assertEquals(1.00, $t1['tasa_aplicable']);
        $this->assertEquals(200.00, $t1['isr_determinado']);

        $t2 = $service->calculateResico(40000.00);
        $this->assertEquals(1.10, $t2['tasa_aplicable']);
        $this->assertEquals(440.00, $t2['isr_determinado']);

        $t3 = $service->calculateResico(60000.00);
        $this->assertEquals(1.50, $t3['tasa_aplicable']);
        $this->assertEquals(900.00, $t3['isr_determinado']);

        $t4 = $service->calculateResico(150000.00);
        $this->assertEquals(2.00, $t4['tasa_aplicable']);
        $this->assertEquals(3000.00, $t4['isr_determinado']);

        $t5 = $service->calculateResico(500000.00);
        $this->assertEquals(2.50, $t5['tasa_aplicable']);
        $this->assertEquals(12500.00, $t5['isr_determinado']);
    }

    public function test_art_106_lisr_calculates_single_month_and_cumulative_brackets(): void
    {
        $service = new SatTaxTablesService;

        // Month 1, base 15,000 -> bracket [12935.83 .. 15487.71], cuota_fija 1182.88, 17.92%
        // excedente = 15000 - 12935.83 = 2064.17; marginal = 369.90; total = 1552.78
        $m1 = $service->calculateActividadEmpresarial(15000.00, 1);
        $this->assertEquals(12935.83, $m1['limite_inferior']);
        $this->assertEquals(1182.88, $m1['cuota_fija']);
        $this->assertEquals(17.92, $m1['porcentaje_excedente']);
        $this->assertEquals(1552.78, $m1['isr_determinado']);

        // Month 3, base 45,000 -> same bracket scaled x3: [38807.49 .. 46463.13], cuota_fija 3548.64, 17.92%
        // excedente = 45000 - 38807.49 = 6192.51; marginal = 1109.70; total = 4658.34
        $m3 = $service->calculateActividadEmpresarial(45000.00, 3);
        $this->assertEquals(38807.49, $m3['limite_inferior']);
        $this->assertEquals(3548.64, $m3['cuota_fija']);
        $this->assertEquals(4658.34, $m3['isr_determinado']);
    }
}
