<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\GraficoFiscalWidget;
use App\Filament\Widgets\RegimenFiscalWidget;
use App\Filament\Widgets\ResumenFiscalWidget;
use App\Filament\Widgets\UltimosCfdisWidget;
use Filament\Enums\ThemeMode;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->viteTheme('resources/css/filament/admin/theme.css')
            ->login()
            ->brandName('easyTax')
            ->defaultThemeMode(ThemeMode::System)
            ->colors([
                'primary' => Color::Emerald,
                'gray' => Color::Slate,
            ])
            ->font('Outfit')
            ->favicon('/favicon.ico')
            ->sidebarCollapsibleOnDesktop()
            ->navigationGroups([
                'Gestión Fiscal',
                'Documentos',
                'Configuración SAT',
            ])
            ->navigationItems([
                NavigationItem::make('Sitio Principal (Frontend)')
                    ->url(fn (): string => url('/'))
                    ->icon('heroicon-o-globe-alt')
                    ->sort(99),
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                RegimenFiscalWidget::class,
                ResumenFiscalWidget::class,
                GraficoFiscalWidget::class,
                UltimosCfdisWidget::class,
            ])
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->renderHook(
                PanelsRenderHook::HEAD_START,
                function (): HtmlString {
                    $user = Auth::user();
                    if (! $user) {
                        return new HtmlString('');
                    }

                    $themeBack = in_array($user->theme_back, ['light', 'dark', 'system'], true)
                        ? $user->theme_back
                        : 'system';

                    return new HtmlString(
                        '<script>localStorage.setItem("theme", '.json_encode($themeBack).');</script>'
                    );
                }
            )
            ->renderHook(
                PanelsRenderHook::BODY_END,
                function (): HtmlString {
                    if (! Auth::check()) {
                        return new HtmlString('');
                    }

                    $endpoint = json_encode(route('theme.back.update'));
                    $csrf = json_encode(csrf_token());

                    return new HtmlString(<<<HTML
<script>
window.addEventListener('theme-changed', function (event) {
    const theme = event.detail;
    if (!['light', 'dark', 'system'].includes(theme)) return;
    fetch({$endpoint}, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': {$csrf},
            'Accept': 'application/json'
        },
        body: JSON.stringify({ theme })
    }).catch(() => {});
});
</script>
HTML);
                }
            );
    }
}
