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
            'terms_accepted_at' => 'datetime',
            'is_admin' => 'boolean',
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

    public function subscriptions(): HasMany
    {
        return $this->hasMany(Subscription::class);
    }

    public function activeSubscription(): ?Subscription
    {
        return $this->subscriptions()
            ->with('plan')
            ->where('status', Subscription::STATUS_ACTIVE)
            ->where(function ($query): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>', now());
            })
            ->latest('id')
            ->first();
    }

    public function taxpayers(): HasMany
    {
        return $this->hasMany(Taxpayer::class, 'owner_user_id');
    }

    public function activeTaxpayers(): HasMany
    {
        return $this->taxpayers()->where('is_active', true);
    }

    public function maxAllowedRfcs(): int
    {
        $subscription = $this->activeSubscription();

        return $subscription ? $subscription->maxAllowedRfcs() : 1;
    }

    public function canAddTaxpayer(): bool
    {
        return $this->activeTaxpayers()->count() < $this->maxAllowedRfcs();
    }

    public function isAccountantProfile(): bool
    {
        return in_array($this->profile_type, ['accountant', 'firm'], true);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function billingProfiles(): HasMany
    {
        return $this->hasMany(BillingProfile::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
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
