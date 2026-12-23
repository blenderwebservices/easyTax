<?php

namespace Tests\Feature;

use App\Filament\Pages\AsistenteDeclaracion;
use App\Models\ComprobanteFiscal;
use App\Models\DeclaracionMensual;
use App\Models\User;
use App\Services\SatCertificateService;
use App\Services\SatTaxTablesService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class AsistenteDeclaracionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_wizard_does_not_show_mock_values_when_user_has_zero_ingresos_or_retenciones(): void
    {
        $user = User::factory()->create([
            'rfc' => 'PEAJ890521XXX',
            'regimen_fiscal' => 'actividad_empresarial',
            'fiel_configurada' => false,
        ]);

        ComprobanteFiscal::create([
            'user_id' => $user->id,
            'uuid' => (string) Str::uuid(),
            'tipo' => 'egreso',
            'emisor_rfc' => 'PROV010101AAA',
            'emisor_nombre' => 'PROVEEDOR',
            'receptor_rfc' => $user->rfc,
            'receptor_nombre' => 'RECEPTOR',
            'fecha_emision' => now(),
            'subtotal' => 11498.96,
            'iva_trasladado' => 1839.83,
            'total' => 13338.79,
            'concepto_principal' => 'Gastos operativos',
            'es_deducible' => true,
            'mes' => now()->month,
            'anio' => now()->year,
            'estado_sat' => 'vigente',
        ]);

        Livewire::actingAs($user)
            ->test(AsistenteDeclaracion::class)
            ->assertSet('ingresosTotales', 0.0)
            ->assertSet('deduccionesTotales', 11498.96)
            ->assertSet('retenciones', 0.0)
            ->assertSet('numFacturasEmitidas', 0)
            ->assertSet('numFacturasRecibidas', 1)
            ->assertDontSee('$150,000.00')
            ->assertDontSee('-$5,000.00');
    }

    public function test_wizard_emits_declaration_with_real_cfdi_totals_and_real_fiel_signature(): void
    {
        $user = $this->createUserWithValidFiel('PEAJ890521XXX');

        ComprobanteFiscal::create([
            'user_id' => $user->id,
            'uuid' => (string) Str::uuid(),
            'tipo' => 'ingreso',
            'emisor_rfc' => $user->rfc,
            'emisor_nombre' => 'EMISOR',
            'receptor_rfc' => 'CLI010101AAA',
            'receptor_nombre' => 'CLIENTE',
            'fecha_emision' => now(),
            'subtotal' => 20000.00,
            'iva_trasladado' => 3200.00,
            'isr_retenido' => 2000.00,
            'iva_retenido' => 0.00,
            'total' => 21200.00,
            'concepto_principal' => 'Consultoría',
            'es_deducible' => false,
            'mes' => now()->month,
            'anio' => now()->year,
            'estado_sat' => 'vigente',
        ]);

        ComprobanteFiscal::create([
            'user_id' => $user->id,
            'uuid' => (string) Str::uuid(),
            'tipo' => 'egreso',
            'emisor_rfc' => 'PROV010101AAA',
            'emisor_nombre' => 'PROVEEDOR',
            'receptor_rfc' => $user->rfc,
            'receptor_nombre' => 'RECEPTOR',
            'fecha_emision' => now(),
            'subtotal' => 5000.00,
            'iva_trasladado' => 800.00,
            'total' => 5800.00,
            'concepto_principal' => 'Renta oficina',
            'es_deducible' => true,
            'mes' => now()->month,
            'anio' => now()->year,
            'estado_sat' => 'vigente',
        ]);

        $expectedArt106 = app(SatTaxTablesService::class)->calculateActividadEmpresarial(15000.00, now()->month);
        $expectedIsrAPagar = max(0.0, round($expectedArt106['isr_determinado'] - 2000.00, 2));
        $expectedTotal = round($expectedIsrAPagar + 2400.00, 2);

        Livewire::actingAs($user)
            ->test(AsistenteDeclaracion::class)
            ->call('irPaso2')
            ->assertSet('step', 2)
            ->assertSet('baseGravable', 15000.0)
            ->assertSet('isrDeterminado', $expectedArt106['isr_determinado'])
            ->assertSet('isrAPagar', $expectedIsrAPagar)
            ->assertSet('ivaTrasladado', 3200.0)
            ->assertSet('ivaAcreditable', 800.0)
            ->assertSet('ivaAPagar', 2400.0)
            ->assertSet('totalAPagar', $expectedTotal)
            ->call('firmarYEnviarSat')
            ->assertSet('step', 3)
            ->assertSet('firmadaConFielReal', true);

        $declaracion = DeclaracionMensual::where('user_id', $user->id)->firstOrFail();
        $this->assertEquals(20000.00, (float) $declaracion->ingresos_totales);
        $this->assertEquals(5000.00, (float) $declaracion->deducciones_totales);
        $this->assertEquals($expectedIsrAPagar, (float) $declaracion->isr_a_pagar);
        $this->assertEquals(2400.00, (float) $declaracion->iva_a_pagar);
        $this->assertEquals($expectedTotal, (float) $declaracion->total_a_pagar);
        $this->assertEquals('presentada', $declaracion->estado);
        $this->assertNotEmpty($declaracion->sello_digital_sat);
    }

    public function test_wizard_blocks_emission_when_user_has_no_fiel(): void
    {
        $user = User::factory()->create([
            'rfc' => 'PEAJ890521XXX',
            'fiel_configurada' => false,
        ]);

        Livewire::actingAs($user)
            ->test(AsistenteDeclaracion::class)
            ->call('irPaso2')
            ->call('firmarYEnviarSat')
            ->assertSet('step', 2);

        $this->assertDatabaseCount('declaraciones_mensuales', 0);
    }

    private function createUserWithValidFiel(string $rfc): User
    {
        $user = User::factory()->create([
            'rfc' => $rfc,
            'regimen_fiscal' => 'actividad_empresarial',
        ]);

        $tmpDir = sys_get_temp_dir().'/easytax_dec_'.uniqid('', true);
        mkdir($tmpDir, 0700, true);

        $rawKey = "{$tmpDir}/raw.key";
        $encKey = "{$tmpDir}/enc.key";
        $csr = "{$tmpDir}/req.csr";
        $cer = "{$tmpDir}/cert.cer";
        $cnf = "{$tmpDir}/openssl.cnf";

        file_put_contents($cnf, "[req]\ndistinguished_name=dn\nprompt=no\n[dn]\ncommonName=CONTRIBUYENTE\nx500UniqueIdentifier={$rfc} / 000000000000000000\n");

        exec(sprintf('openssl genrsa -out %s 2048 2>/dev/null', escapeshellarg($rawKey)));
        exec(sprintf('openssl pkcs8 -topk8 -inform PEM -outform DER -v2 aes-256-cbc -in %s -out %s -passout pass:SatPass2026 2>/dev/null', escapeshellarg($rawKey), escapeshellarg($encKey)));
        exec(sprintf('openssl req -new -key %s -out %s -config %s 2>/dev/null', escapeshellarg($rawKey), escapeshellarg($csr), escapeshellarg($cnf)));
        exec(sprintf('openssl x509 -req -in %s -signkey %s -out %s -outform DER -set_serial 100001 -days 365 2>/dev/null', escapeshellarg($csr), escapeshellarg($rawKey), escapeshellarg($cer)));

        app(SatCertificateService::class)->storeForUser(
            $user,
            SatCertificateService::TYPE_FIEL,
            (string) file_get_contents($cer),
            (string) file_get_contents($encKey),
            'SatPass2026'
        );

        array_map('unlink', glob("{$tmpDir}/*") ?: []);
        rmdir($tmpDir);

        return $user->fresh();
    }
}
