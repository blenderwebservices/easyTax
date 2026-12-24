<?php

namespace App\Providers\Filament;

use App\Filament\Widgets\GraficoFiscalWidget;
use App\Filament\Widgets\RegimenFiscalWidget;
use App\Filament\Widgets\ResumenFiscalWidget;
use App\Filament\Widgets\UltimosCfdisWidget;
use App\Services\TaxpayerContextService;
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
                PanelsRenderHook::USER_MENU_BEFORE,
                function (): HtmlString {
                    $user = Auth::user();
                    if (! $user) {
                        return new HtmlString('');
                    }

                    $context = app(TaxpayerContextService::class);
                    $active = $context->getActiveTaxpayer($user);
                    $taxpayers = $user->activeTaxpayers()->orderBy('rfc')->get();

                    if ($taxpayers->isEmpty()) {
                        return new HtmlString('');
                    }

                    $action = e(route('admin.switch-taxpayer'));
                    $csrf = e(csrf_token());
                    $options = '';
                    foreach ($taxpayers as $tp) {
                        $selected = $active && $active->id === $tp->id ? 'selected' : '';
                        $label = e($tp->rfc.' — '.mb_strimwidth((string) $tp->razon_social, 0, 20, '…'));
                        $options .= "<option value=\"{$tp->id}\" {$selected}>{$label}</option>";
                    }

                    return new HtmlString(<<<HTML
<form method="POST" action="{$action}" class="hidden sm:flex items-center mr-2">
    <input type="hidden" name="_token" value="{$csrf}">
    <select name="taxpayer_id" onchange="this.form.submit()" aria-label="RFC Activo"
        class="text-xs font-mono font-semibold rounded-lg border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-slate-200 px-2.5 py-1.5">
        {$options}
    </select>
</form>
HTML);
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
