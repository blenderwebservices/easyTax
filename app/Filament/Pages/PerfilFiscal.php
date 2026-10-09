<?php

namespace App\Filament\Pages;

use App\Models\User;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class PerfilFiscal extends Page
{
    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-user-circle';

    protected static ?string $navigationLabel = 'Perfil y Régimen Fiscal';

    protected static ?string $title = 'Perfil y Configuración SAT';

    protected static string | UnitEnum | null $navigationGroup = 'Configuración SAT';

    protected static ?int $navigationSort = 10;

    protected string $view = 'filament.pages.perfil-fiscal';

    public string $name = '';
    public string $email = '';
    public string $rfc = '';
    public string $razon_social = '';
    public string $regimen_fiscal = 'actividad_empresarial';
    public string $curp = '';
    public string $codigo_postal = '';
    public bool $sat_sync_connected = true;

    public function mount(): void
    {
        $user = Auth::user() ?? User::where('email', 'juan.perez@easytax.mx')->first();
        if ($user) {
            $this->name = $user->name ?? '';
            $this->email = $user->email ?? '';
            $this->rfc = $user->rfc ?? '';
            $this->razon_social = $user->razon_social ?? '';
            $this->regimen_fiscal = $user->regimen_fiscal ?? 'actividad_empresarial';
            $this->curp = $user->curp ?? '';
            $this->codigo_postal = $user->codigo_postal ?? '';
            $this->sat_sync_connected = $user->sat_sync_connected ?? true;
        }
    }

    public function guardar(): void
    {
        $user = Auth::user() ?? User::where('email', 'juan.perez@easytax.mx')->first();
        if ($user) {
            $user->update([
                'name' => $this->name,
                'email' => $this->email,
                'rfc' => strtoupper($this->rfc),
                'razon_social' => strtoupper($this->razon_social),
                'regimen_fiscal' => $this->regimen_fiscal,
                'curp' => strtoupper($this->curp),
                'codigo_postal' => $this->codigo_postal,
                'sat_sync_connected' => $this->sat_sync_connected,
            ]);

            Notification::make()
                ->title('Perfil Fiscal Actualizado')
                ->body('Tus datos y régimen tributario ante el SAT fueron guardados correctamente.')
                ->success()
                ->send();
        }
    }
}
