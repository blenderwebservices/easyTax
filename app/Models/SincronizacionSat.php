<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SincronizacionSat extends Model
{
    use HasFactory;

    protected $table = 'sincronizaciones_sat';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'fecha_sincronizacion' => 'datetime',
            'fecha_inicio' => 'datetime',
            'fecha_fin' => 'datetime',
            'facturas_ingreso_descargadas' => 'integer',
            'facturas_egreso_descargadas' => 'integer',
            'package_ids' => 'array',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function taxpayer(): BelongsTo
    {
        return $this->belongsTo(Taxpayer::class);
    }
}
