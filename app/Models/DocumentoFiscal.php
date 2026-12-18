<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DocumentoFiscal extends Model
{
    use HasFactory;

    public const TIPO_CONSTANCIA = 'constancia_situacion_fiscal';

    public const TIPO_OPINION = 'opinion_cumplimiento';

    /** @var list<string> */
    public const TIPOS = [
        self::TIPO_CONSTANCIA,
        self::TIPO_OPINION,
    ];

    protected $table = 'documentos_fiscales';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'tamano_bytes' => 'integer',
            'firmado_con_fiel' => 'boolean',
            'datos_snapshot' => 'array',
            'solicitado_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public static function esTipoValido(string $tipo): bool
    {
        return in_array($tipo, self::TIPOS, true);
    }

    public static function tituloTipo(string $tipo): string
    {
        return match ($tipo) {
            self::TIPO_CONSTANCIA => 'Constancia de Situación Fiscal',
            self::TIPO_OPINION => 'Opinión del Cumplimiento de Obligaciones Fiscales (32-D)',
            default => 'Documento Fiscal SAT',
        };
    }

    public function getTituloAttribute(): string
    {
        return self::tituloTipo($this->tipo);
    }
}
