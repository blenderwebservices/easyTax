<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ComprobanteFiscal extends Model
{
    use HasFactory;

    protected $table = 'comprobantes_fiscales';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'fecha_emision' => 'date',
            'subtotal' => 'decimal:2',
            'descuento' => 'decimal:2',
            'iva_trasladado' => 'decimal:2',
            'iva_retenido' => 'decimal:2',
            'isr_retenido' => 'decimal:2',
            'total' => 'decimal:2',
            'monto_pagado' => 'decimal:2',
            'es_deducible' => 'boolean',
            'mes' => 'integer',
            'anio' => 'integer',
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

    public function getTipoBadgeColorAttribute(): string
    {
        return match ($this->tipo) {
            'ingreso' => 'success',
            'egreso' => 'danger',
            'retencion' => 'warning',
            default => 'info',
        };
    }

    public function getTipoSatLabelAttribute(): string
    {
        return match ($this->tipo_comprobante_sat) {
            'I' => 'Factura (I)',
            'E' => 'Nota de Crédito (E)',
            'P' => 'Comp. de Pago (P)',
            'N' => 'Nómina (N)',
            'T' => 'Traslado (T)',
            default => 'Factura (I)',
        };
    }

    public function getTipoSatColorAttribute(): string
    {
        return match ($this->tipo_comprobante_sat) {
            'I' => 'success',
            'E' => 'warning',
            'P' => 'info',
            'N' => 'primary',
            'T' => 'gray',
            default => 'success',
        };
    }

    public function getComplementoLabelAttribute(): ?string
    {
        return match ($this->complemento) {
            'pagos' => 'Pagos 2.0',
            'nomina' => 'Nómina 1.2',
            'cartaporte' => 'Carta Porte',
            default => null,
        };
    }
}
