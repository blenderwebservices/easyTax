<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FrontendNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_frontend_highlights_solo_taxpayers_and_accounting_firms(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Contribuyente Independiente');
        $response->assertSee('Contadores y Despachos');
        $response->assertSee('Resumen Fiscal');
        $response->assertSee('Elegir mi plan');
        $response->assertSee('Preguntas Frecuentes');
        $response->assertSee('FAQPage');
    }

    public function test_frontend_shows_login_link_for_guests_and_panel_link_for_registered_users(): void
    {
        $guestResponse = $this->get('/');
        $guestResponse->assertStatus(200);
        $guestResponse->assertSee(route('filament.admin.auth.login'), false);
        $guestResponse->assertDontSee('/demo-login', false);

        $user = User::factory()->create();
        $authResponse = $this->actingAs($user)->get('/');
        $authResponse->assertStatus(200);
        $authResponse->assertSee('Ir al Panel Fiscal');
        $authResponse->assertSee(url('/admin'), false);
    }

    public function test_backend_navigation_includes_link_to_frontend(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/admin');

        $response->assertStatus(200);
        $response->assertSee('Sitio Principal (Frontend)');
    }

    public function test_admin_loads_cleanly_even_with_stale_encrypted_csd_or_fiel_password(): void
    {
        $user = User::factory()->create([
            'rfc' => 'PEAJ890521XXX',
            'csd_configurado' => true,
        ]);

        User::whereKey($user->id)->update([
            'csd_password' => 'eyJpdiI6ImZha2UiLCJ2YWx1ZSI6ImZha2UiLCJtYWMiOiJpbnZhbGlkIn0=',
        ]);

        $this->actingAs($user->fresh())
            ->get('/admin')
            ->assertOk();
    }

    public function test_landing_displays_bank_security_payment_logos_and_legal_footer_links(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Ver Planes y Empezar');
        $response->assertSee('Probar Simulador Fiscal');
        $response->assertSee('Seguridad Bancaria para tu e.Firma');
        $response->assertSee('Cifrado AES-256');
        $response->assertSee('Stripe');
        $response->assertSee('Mercado Pago');
        $response->assertSee(route('legal.privacy'), false);
        $response->assertSee(route('legal.terms'), false);
        $response->assertSee(route('legal.security'), false);
        $response->assertSee('soporte@easytax.axiacorehub.com');
        $response->assertSee('AxiaCore Hub S.A.S. de C.V.');

        $this->get(route('legal.privacy'))->assertOk()->assertSee('Aviso de Privacidad');
        $this->get(route('legal.terms'))->assertOk()->assertSee('Términos de Servicio');
        $this->get(route('legal.security'))->assertOk()->assertSee('Política de Seguridad');
    }
}
