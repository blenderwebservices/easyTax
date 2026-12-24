<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Taxpayer extends Model
{
    use HasFactory;

    protected $guarded = ['id'];

    protected $hidden = [
        'fiel_password',
        'csd_password',
    ];

    protected function casts(): array
    {
        return [
            'sat_sync_connected' => 'boolean',
            'sat_last_synced_at' => 'datetime',
            'fiel_password' => 'encrypted',
            'csd_password' => 'encrypted',
            'fiel_configurada' => 'boolean',
            'csd_configurado' => 'boolean',
            'fiel_vigencia' => 'datetime',
            'csd_vigencia' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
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
}
