<?php

namespace Tests\Feature;

use App\Filament\Widgets\GraficoFiscalWidget;
use App\Filament\Widgets\RegimenFiscalWidget;
use App\Filament\Widgets\ResumenFiscalWidget;
use App\Models\ComprobanteFiscal;
use App\Models\DeclaracionMensual;
use App\Models\User;
use App\Services\FiscalDashboardService;
use App\Services\SatTaxTablesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardWidgetsTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_service_calculates_real_totals_and_ignores_cancelled_and_non_deductible(): void
    {
        $user = User::factory()->create([
            'rfc' => 'PEAJ890521XXX',
            'regimen_fiscal' => 'actividad_empresarial',
        ]);

        $mes = now()->month;
        $anio = now()->year;

        // Vigente ingreso: subtotal 10,000, IVA 1,600, ISR ret 1,000, IVA ret 500
        ComprobanteFiscal::create([
            'user_id' => $user->id,
            'uuid' => (string) Str::uuid(),
            'tipo' => 'ingreso',
            'emisor_rfc' => $user->rfc,
            'emisor_nombre' => 'EMISOR',
            'receptor_rfc' => 'CLI010101AAA',
            'receptor_nombre' => 'CLIENTE',
            'fecha_emision' => now(),
            'subtotal' => 10000.00,
            'iva_trasladado' => 1600.00,
            'iva_retenido' => 500.00,
            'isr_retenido' => 1000.00,
            'total' => 10100.00,
            'concepto_principal' => 'Servicio vigente',
            'es_deducible' => false,
            'mes' => $mes,
            'anio' => $anio,
            'estado_sat' => 'vigente',
        ]);

        // Cancelado ingreso: must be ignored
        ComprobanteFiscal::create([
            'user_id' => $user->id,
            'uuid' => (string) Str::uuid(),
            'tipo' => 'ingreso',
            'emisor_rfc' => $user->rfc,
            'emisor_nombre' => 'EMISOR',
            'receptor_rfc' => 'CLI010101AAA',
            'receptor_nombre' => 'CLIENTE',
            'fecha_emision' => now(),
            'subtotal' => 50000.00,
            'iva_trasladado' => 8000.00,
            'total' => 58000.00,
            'concepto_principal' => 'Factura cancelada',
            'es_deducible' => false,
            'mes' => $mes,
            'anio' => $anio,
            'estado_sat' => 'cancelado',
        ]);

        // Vigente deducible egreso: subtotal 4,000, IVA 640
        ComprobanteFiscal::create([
            'user_id' => $user->id,
            'uuid' => (string) Str::uuid(),
            'tipo' => 'egreso',
            'emisor_rfc' => 'PROV010101BBB',
            'emisor_nombre' => 'PROVEEDOR',
            'receptor_rfc' => $user->rfc,
            'receptor_nombre' => 'RECEPTOR',
            'fecha_emision' => now(),
            'subtotal' => 4000.00,
            'iva_trasladado' => 640.00,
            'total' => 4640.00,
            'concepto_principal' => 'Gasto deducible',
            'es_deducible' => true,
            'mes' => $mes,
            'anio' => $anio,
            'estado_sat' => 'vigente',
        ]);

        // Vigente non-deducible egreso: must NOT count in deducciones
        ComprobanteFiscal::create([
            'user_id' => $user->id,
            'uuid' => (string) Str::uuid(),
            'tipo' => 'egreso',
            'emisor_rfc' => 'PROV010101BBB',
            'emisor_nombre' => 'PROVEEDOR',
            'receptor_rfc' => $user->rfc,
            'receptor_nombre' => 'RECEPTOR',
            'fecha_emision' => now(),
            'subtotal' => 3000.00,
            'iva_trasladado' => 480.00,
            'total' => 3480.00,
            'concepto_principal' => 'Gasto no deducible',
            'es_deducible' => false,
            'mes' => $mes,
            'anio' => $anio,
            'estado_sat' => 'vigente',
        ]);

        $service = app(FiscalDashboardService::class);
        $summary = $service->calculateMonthSummary($user, $mes, $anio);

        // Actividad Empresarial (Art. 106 LISR): Base = 10000 - 4000 = 6000
        $expectedArt106 = app(SatTaxTablesService::class)->calculateActividadEmpresarial(6000.00, $mes);
        $expectedIsrAPagar = max(0.0, round($expectedArt106['isr_determinado'] - 1000.00, 2));
        // IVA: 1600 - 640 - 500 = 460
        $this->assertEquals(10000.00, $summary['ingresos']);
        $this->assertEquals(4000.00, $summary['deducciones']);
        $this->assertEquals(1, $summary['conteo_ingresos']);
        $this->assertEquals(1, $summary['conteo_deducciones']);
        $this->assertEquals($expectedIsrAPagar, $summary['isr_a_pagar']);
        $this->assertEquals(460.00, $summary['iva_a_pagar']);
        $this->assertEquals(round($expectedIsrAPagar + 460.00, 2), $summary['total_impuestos']);

        // Switch to RESICO (10,000 <= 25,000 -> 1.00% = 100; max(0, 100 - 1000) = 0; IVA = 460)
        $user->update(['regimen_fiscal' => 'resico']);
        $resicoSummary = $service->calculateMonthSummary($user->fresh(), $mes, $anio);
        $this->assertEquals(1.00, $resicoSummary['tasa_isr_aplicada']);
        $this->assertEquals(0.00, $resicoSummary['isr_a_pagar']);
        $this->assertEquals(460.00, $resicoSummary['iva_a_pagar']);
        $this->assertEquals(460.00, $resicoSummary['total_impuestos']);
    }

    public function test_actividad_empresarial_accumulates_year_to_date_and_subtracts_prior_provisional_payments(): void
    {
        $user = User::factory()->create([
            'rfc' => 'PEAJ890521XXX',
            'regimen_fiscal' => 'actividad_empresarial',
        ]);

        // Enero: ingreso 15,000 -> ISR Art. 106 mes 1 = 1,552.78
        ComprobanteFiscal::create([
            'user_id' => $user->id,
            'uuid' => (string) Str::uuid(),
            'tipo' => 'ingreso',
            'emisor_rfc' => $user->rfc,
            'emisor_nombre' => 'EMISOR',
            'receptor_rfc' => 'CLI010101AAA',
            'receptor_nombre' => 'CLIENTE',
            'fecha_emision' => '2026-01-15',
            'subtotal' => 15000.00,
            'iva_trasladado' => 2400.00,
            'total' => 17400.00,
            'concepto_principal' => 'Servicio Enero',
            'es_deducible' => false,
            'mes' => 1,
            'anio' => 2026,
            'estado_sat' => 'vigente',
        ]);

        DeclaracionMensual::create([
            'user_id' => $user->id,
            'folio_declaracion' => 'DEC-202601-0001',
            'mes' => 1,
            'anio' => 2026,
            'regimen_fiscal' => 'actividad_empresarial',
            'tipo_declaracion' => 'normal',
            'ingresos_totales' => 15000.00,
            'deducciones_totales' => 0.00,
            'isr_a_pagar' => 1552.78,
            'estado' => 'presentada',
        ]);

        // Febrero: ingreso 15,000 -> Acumulado Ene-Feb = 30,000 -> ISR Art. 106 mes 2 = 3,105.56
        // Menos pago provisional de Enero (1,552.78) = 1,552.78
        ComprobanteFiscal::create([
            'user_id' => $user->id,
            'uuid' => (string) Str::uuid(),
            'tipo' => 'ingreso',
            'emisor_rfc' => $user->rfc,
            'emisor_nombre' => 'EMISOR',
            'receptor_rfc' => 'CLI010101AAA',
            'receptor_nombre' => 'CLIENTE',
            'fecha_emision' => '2026-02-15',
            'subtotal' => 15000.00,
            'iva_trasladado' => 2400.00,
            'total' => 17400.00,
            'concepto_principal' => 'Servicio Febrero',
            'es_deducible' => false,
            'mes' => 2,
            'anio' => 2026,
            'estado_sat' => 'vigente',
        ]);

        $summaryFeb = app(FiscalDashboardService::class)->calculateMonthSummary($user, 2, 2026);
        $this->assertEquals(15000.00, $summaryFeb['ingresos']);
        $this->assertEquals(30000.00, $summaryFeb['ingresos_acumulados']);
        $this->assertEquals(1552.78, $summaryFeb['pagos_provisionales_previos']);
        $this->assertEquals(3105.56, $summaryFeb['isr_determinado']);
        $this->assertEquals(1552.78, $summaryFeb['isr_a_pagar']);
    }

    public function test_widgets_display_real_data_and_zero_when_user_has_no_cfdis(): void
    {
        $emptyUser = User::factory()->create(['rfc' => 'EMPT900101XXX']);

        Livewire::actingAs($emptyUser)
            ->test(RegimenFiscalWidget::class)
            ->assertSet('totalEmitidas', 0)
            ->assertSet('totalRecibidas', 0);

        Livewire::actingAs($emptyUser)
            ->test(ResumenFiscalWidget::class)
            ->assertSee('$0.00 MXN')
            ->assertSee('0 facturas emitidas vigentes')
            ->assertSee('0 gastos deducibles vigentes');

        Livewire::actingAs($emptyUser)
            ->test(GraficoFiscalWidget::class)
            ->assertStatus(200);
    }
}
