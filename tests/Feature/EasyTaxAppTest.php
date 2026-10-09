<?php

namespace Tests\Feature;

use App\Models\ComprobanteFiscal;
use App\Models\DeclaracionMensual;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EasyTaxAppTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_landing_page_loads_successfully(): void
    {
        $response = $this->get('/');
        $response->assertStatus(200);
        $response->assertSee('easyTax');
        $response->assertSee('Resumen Fiscal');
    }

    public function test_demo_login_redirects_to_admin(): void
    {
        $user = User::where('email', 'juan.perez@easytax.mx')->first();
        $this->assertNotNull($user);

        $response = $this->get('/demo-login');
        $response->assertRedirect('/admin');
        $this->assertAuthenticatedAs($user);
    }

    public function test_filament_admin_dashboard_accessible(): void
    {
        $user = User::where('email', 'juan.perez@easytax.mx')->first();

        $response = $this->actingAs($user)->get('/admin');
        $response->assertStatus(200);
    }

    public function test_asistente_declaracion_page_accessible(): void
    {
        $user = User::where('email', 'juan.perez@easytax.mx')->first();

        $response = $this->actingAs($user)->get('/admin/asistente-declaracion');
        $response->assertStatus(200);
    }

    public function test_declaraciones_mensuales_table_accessible(): void
    {
        $user = User::where('email', 'juan.perez@easytax.mx')->first();

        $response = $this->actingAs($user)->get('/admin/declaracion-mensuals');
        $response->assertStatus(200);
    }

    public function test_comprobantes_fiscals_table_accessible(): void
    {
        $user = User::where('email', 'juan.perez@easytax.mx')->first();

        $response = $this->actingAs($user)->get('/admin/comprobante-fiscals');
        $response->assertStatus(200);
    }

    public function test_perfil_fiscal_page_accessible(): void
    {
        $user = User::where('email', 'juan.perez@easytax.mx')->first();

        $response = $this->actingAs($user)->get('/admin/perfil-fiscal');
        $response->assertStatus(200);
    }

    public function test_acuse_sat_official_view_accessible(): void
    {
        $declaracion = DeclaracionMensual::first();
        $this->assertNotNull($declaracion);

        $response = $this->get(route('acuse.sat', ['id' => $declaracion->id]));
        $response->assertStatus(200);
        $response->assertSee('Acuse de Recibo');
        $response->assertSee('Declaración Provisional o Definitiva');
    }

    public function test_cfdi_xml_download(): void
    {
        $cfdi = ComprobanteFiscal::first();
        $this->assertNotNull($cfdi);

        $response = $this->get(route('cfdi.xml', ['id' => $cfdi->id]));
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml');
    }

    public function test_cfdi_pdf_printable_view_accessible(): void
    {
        $cfdi = ComprobanteFiscal::first();
        $this->assertNotNull($cfdi);

        $response = $this->get(route('cfdi.pdf', ['id' => $cfdi->id]));
        $response->assertStatus(200);
        $response->assertSee('CFDI 4.0');
        $response->assertSee('Folio Fiscal (UUID SAT)');
        $response->assertSee('Cadena Original del Timbre Fiscal Digital del SAT');
    }

    public function test_user_has_fiel_and_csd_configured(): void
    {
        $user = User::where('email', 'juan.perez@easytax.mx')->first();
        $this->assertTrue($user->fiel_configurada);
        $this->assertTrue($user->csd_configurado);
        $this->assertEquals('30001000000500003412', $user->csd_numero_serie);
        $this->assertNotNull($user->fiel_password);
        $this->assertNotNull($user->csd_password);
    }
}
