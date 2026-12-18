<?php

namespace Database\Factories;

use App\Models\DocumentoFiscal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentoFiscal>
 */
class DocumentoFiscalFactory extends Factory
{
    protected $model = DocumentoFiscal::class;

    public function definition(): array
    {
        $folio = 'CSF-'.now()->format('Ymd').'-'.$this->faker->unique()->numerify('####');

        return [
            'user_id' => User::factory(),
            'tipo' => DocumentoFiscal::TIPO_CONSTANCIA,
            'folio' => $folio,
            'version' => 1,
            'sentido' => 'vigente',
            'archivo_path' => "documentos-fiscales/test/{$folio}.pdf",
            'archivo_nombre' => "Constancia_Situacion_Fiscal_{$folio}.pdf",
            'tamano_bytes' => 2048,
            'hash_sha256' => hash('sha256', $folio),
            'firmado_con_fiel' => false,
            'cadena_original' => "||2.0|PEAJ890521XXX|{$folio}||",
            'sello_digital' => base64_encode(hash('sha256', $folio, true)),
            'datos_snapshot' => [
                'rfc' => 'PEAJ890521XXX',
                'curp' => 'PEAJ890521HDFRRN09',
                'nombre' => 'Juan Pérez',
                'razon_social' => 'JUAN PEREZ ASOCIADOS',
                'email' => 'juan.perez@easytax.mx',
                'codigo_postal' => '06600',
                'regimen_clave' => '612',
                'regimen_nombre' => 'Actividad Empresarial y Profesional',
                'estatus_padron' => 'ACTIVO',
                'id_cif' => '26100948219',
            ],
            'solicitado_at' => now(),
        ];
    }

    public function opinionCumplimiento(string $sentido = 'positiva'): static
    {
        return $this->state(function () use ($sentido): array {
            $folio = '32D-'.now()->format('Ymd').'-'.$this->faker->unique()->numerify('####');

            return [
                'tipo' => DocumentoFiscal::TIPO_OPINION,
                'folio' => $folio,
                'sentido' => $sentido,
                'archivo_path' => "documentos-fiscales/test/{$folio}.pdf",
                'archivo_nombre' => "Opinion_Cumplimiento_32D_{$folio}.pdf",
            ];
        });
    }
}
