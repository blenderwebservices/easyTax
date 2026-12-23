<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ThemePreferencesTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_saves_front_and_back_themes_independently(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('theme.front.update'), ['theme' => 'light'])
            ->assertOk()
            ->assertJson(['theme_front' => 'light']);

        $this->actingAs($user)
            ->postJson(route('theme.back.update'), ['theme' => 'dark'])
            ->assertOk()
            ->assertJson(['theme_back' => 'dark']);

        $user->refresh();
        $this->assertEquals('light', $user->theme_front);
        $this->assertEquals('dark', $user->theme_back);

        // Front renders saved front theme ('light'), Back renders saved back theme ('dark')
        $this->actingAs($user)->get('/')
            ->assertSee('const serverTheme = "light";', false)
            ->assertSee('x-data="easyTaxLandingData()"', false);
        $this->actingAs($user)->get('/admin')->assertSee('localStorage.setItem("theme", "dark");', false);
    }

    public function test_guests_default_to_system_on_front_and_cannot_persist_to_db(): void
    {
        $response = $this->get('/');
        $response->assertOk();
        $response->assertSee("localStorage.getItem('easytax_front_theme') || 'system'", false);
        $response->assertSee('aria-label="Tema claro"', false);
        $response->assertSee('aria-label="Tema oscuro"', false);
        $response->assertSee('aria-label="Tema del sistema"', false);

        $this->postJson(route('theme.front.update'), ['theme' => 'dark'])->assertUnauthorized();
        $this->postJson(route('theme.back.update'), ['theme' => 'light'])->assertUnauthorized();
    }

    public function test_rejects_invalid_theme_values(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson(route('theme.front.update'), ['theme' => 'neon'])
            ->assertUnprocessable();

        $this->actingAs($user)
            ->postJson(route('theme.back.update'), ['theme' => 'invalid'])
            ->assertUnprocessable();
    }
}
