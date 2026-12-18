<?php

namespace App\Models;

use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements FilamentUser
{
    use HasFactory, Notifiable;

    protected $guarded = ['id'];

    protected $hidden = [
        'password',
        'remember_token',
        'fiel_password',
        'csd_password',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'sat_sync_connected' => 'boolean',
            'sat_last_synced_at' => 'datetime',
            'fiel_password' => 'encrypted',
            'csd_password' => 'encrypted',
            'fiel_configurada' => 'boolean',
            'csd_configurado' => 'boolean',
            'fiel_vigencia' => 'datetime',
            'csd_vigencia' => 'datetime',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    public function comprobantesFiscales(): HasMany
    {
        return $this->hasMany(ComprobanteFiscal::class);
    }

    public function declaracionesMensuales(): HasMany
    {
        return $this->hasMany(DeclaracionMensual::class);
    }

    public function sincronizacionesSat(): HasMany
    {
        return $this->hasMany(SincronizacionSat::class);
    }

    public function documentosFiscales(): HasMany
    {
        return $this->hasMany(DocumentoFiscal::class);
    }

    public function getRegimenNombreAttribute(): string
    {
        return match ($this->regimen_fiscal) {
            'actividad_empresarial' => 'Actividad Empresarial y Profesional',
            'resico' => 'Régimen Simplificado de Confianza (RESICO)',
            'arrendamiento' => 'Arrendamiento de Bienes Inmuebles',
            'sueldos' => 'Sueldos y Salarios',
            default => 'Actividad Empresarial y Profesional',
        };
    }
}
