<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DeclaracionMensual extends Model
{
    use HasFactory;

    protected $table = 'declaraciones_mensuales';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'mes' => 'integer',
            'anio' => 'integer',
            'ingresos_totales' => 'decimal:2',
            'deducciones_totales' => 'decimal:2',
            'retenciones_isr' => 'decimal:2',
            'retenciones_iva' => 'decimal:2',
            'base_gravable_isr' => 'decimal:2',
            'tasa_isr_aplicada' => 'decimal:2',
            'isr_determinado' => 'decimal:2',
            'isr_a_pagar' => 'decimal:2',
            'iva_trasladado' => 'decimal:2',
            'iva_acreditable' => 'decimal:2',
            'iva_a_pagar' => 'decimal:2',
            'total_a_pagar' => 'decimal:2',
            'fecha_presentacion' => 'datetime',
            'fecha_limite_pago' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function calcular(): void
    {
        $regimen = $this->regimen_fiscal ?: ($this->user?->regimen_fiscal ?? 'actividad_empresarial');
        $ingresos = (float) $this->ingresos_totales;
        $deducciones = (float) $this->deducciones_totales;
        $retenciones = (float) $this->retenciones_isr;

        if ($regimen === 'resico') {
            // RESICO: Tasa fija según tabla ingresos (1.0% a 2.5%, default 1.5% para el demo)
            $this->base_gravable_isr = $ingresos;
            $this->tasa_isr_aplicada = 1.50;
            $this->isr_determinado = round($ingresos * 0.015, 2);
            $this->isr_a_pagar = max(0, round($this->isr_determinado - $retenciones, 2));
        } else {
            // Actividad Empresarial: Base gravable = Ingresos - Deducciones
            $base = max(0, $ingresos - $deducciones);
            $this->base_gravable_isr = $base;
            $this->tasa_isr_aplicada = 30.00;
            $this->isr_determinado = round($base * 0.30, 2);
            $this->isr_a_pagar = max(0, round($this->isr_determinado - $retenciones, 2));
        }

        // IVA: 16% Trasladado - 16% Acreditable - Retenciones IVA
        $this->iva_trasladado = round($ingresos * 0.16, 2);
        $this->iva_acreditable = round($deducciones * 0.16, 2);
        $this->iva_a_pagar = max(0, round($this->iva_trasladado - $this->iva_acreditable - (float) $this->retenciones_iva, 2));

        // Total a pagar
        $this->total_a_pagar = round($this->isr_a_pagar + $this->iva_a_pagar, 2);
    }

    public function firmarYPresentar(): void
    {
        if ($this->estado === 'presentada' || $this->estado === 'pagada') {
            return;
        }

        $this->calcular();
        $this->estado = 'presentada';
        $this->folio_recepcion_sat = 'OP-' . mt_rand(10000000, 99999999);
        $this->linea_captura_sat = sprintf(
            '%04d %04d %04d %04d %04d',
            mt_rand(1000, 9999),
            mt_rand(1000, 9999),
            mt_rand(1000, 9999),
            mt_rand(1000, 9999),
            mt_rand(1000, 9999)
        );
        $this->fecha_presentacion = now();
        $this->fecha_limite_pago = now()->addDays(17)->endOfMonth()->isPast() 
            ? now()->addDays(17) 
            : now()->day(17)->addMonth();

        $this->sello_digital_sat = base64_encode(hash('sha256', $this->folio_recepcion_sat . now()->timestamp, true));
        $this->cadena_original = "||2.0|{$this->user?->rfc}|{$this->anio}|{$this->mes}|{$this->total_a_pagar}|{$this->folio_recepcion_sat}||";
        $this->save();
    }

    public static function nombreMes(int $mes): string
    {
        return match ($mes) {
            1 => 'Enero',
            2 => 'Febrero',
            3 => 'Marzo',
            4 => 'Abril',
            5 => 'Mayo',
            6 => 'Junio',
            7 => 'Julio',
            8 => 'Agosto',
            9 => 'Septiembre',
            10 => 'Octubre',
            11 => 'Noviembre',
            12 => 'Diciembre',
            default => 'Mes ' . $mes,
        };
    }

    public function getNombrePeriodoAttribute(): string
    {
        return self::nombreMes($this->mes) . ' ' . $this->anio;
    }
}
