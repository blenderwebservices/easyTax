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
        $response->assertSee('Contribuyente Solitario');
        $response->assertSee('Contadores y Despachos');
        $response->assertSee('Resumen Fiscal');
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
}
