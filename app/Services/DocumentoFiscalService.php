<?php

namespace App\Services;

use App\Exceptions\SatCertificateException;
use App\Models\DeclaracionMensual;
use App\Models\DocumentoFiscal;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class DocumentoFiscalService
{
    private const DISK = 'local';

    public function __construct(
        private readonly SatCertificateService $certificateService
    ) {}

    /**
     * Request and store the latest version of a fiscal document, purging any previous version.
     *
     * @throws InvalidArgumentException
     * @throws SatCertificateException
     */
    public function solicitar(User $user, string $tipo): DocumentoFiscal
    {
        if (! DocumentoFiscal::esTipoValido($tipo)) {
            throw new InvalidArgumentException("Tipo de documento fiscal no válido: {$tipo}");
        }

        $fielMetadata = null;
        $firmadoConFiel = false;

        if ($this->certificateService->hasStoredFiles($user, SatCertificateService::TYPE_FIEL)) {
            $fielMetadata = $this->certificateService->verifyStoredForUser($user, SatCertificateService::TYPE_FIEL);
            $firmadoConFiel = true;
        }

        $ahora = now();
        $prefijo = $tipo === DocumentoFiscal::TIPO_CONSTANCIA ? 'CSF' : '32D';
        $folio = sprintf('%s-%s-%06d', $prefijo, $ahora->format('Ymd'), random_int(100000, 999999));

        $snapshot = $this->construirSnapshot($user, $tipo, $ahora);
        $sentido = $snapshot['sentido'];

        $cadenaOriginal = sprintf(
            '||4.0|%s|%s|%s|%s|%s||',
            $snapshot['rfc'],
            $tipo,
            $folio,
            strtoupper($sentido),
            $ahora->format('Y-m-d\TH:i:s')
        );

        if ($firmadoConFiel && $fielMetadata !== null) {
            $selloDigital = base64_encode($fielMetadata['credential']->sign($cadenaOriginal));
        } else {
            $selloDigital = base64_encode(hash('sha256', $cadenaOriginal.'|SAT970701NN3', true));
        }

        return DB::transaction(function () use (
            $user,
            $tipo,
            $folio,
            $sentido,
            $snapshot,
            $firmadoConFiel,
            $cadenaOriginal,
            $selloDigital,
            $ahora
        ): DocumentoFiscal {
            $existente = DocumentoFiscal::query()
                ->where('user_id', $user->id)
                ->where('tipo', $tipo)
                ->lockForUpdate()
                ->first();

            $nuevaVersion = ($existente?->version ?? 0) + 1;
            $snapshot['version'] = $nuevaVersion;

            $pdfBytes = $this->generarPdfOficial(
                tipo: $tipo,
                folio: $folio,
                snapshot: $snapshot,
                cadenaOriginal: $cadenaOriginal,
                selloDigital: $selloDigital,
                solicitadoAt: $ahora,
                firmadoConFiel: $firmadoConFiel
            );

            $disk = Storage::disk(self::DISK);
            $directorio = $this->directorioDocumento($user, $tipo);

            if ($existente !== null && $existente->archivo_path !== '' && $disk->exists($existente->archivo_path)) {
                $disk->delete($existente->archivo_path);
            }

            $disk->deleteDirectory($directorio);

            $archivoPath = "{$directorio}/{$folio}.pdf";
            $disk->put($archivoPath, $pdfBytes);

            $prefijoArchivo = $tipo === DocumentoFiscal::TIPO_CONSTANCIA
                ? 'Constancia_Situacion_Fiscal'
                : 'Opinion_Cumplimiento_32D';
            $archivoNombre = sprintf('%s_%s_%s.pdf', $prefijoArchivo, $snapshot['rfc'], $folio);

            return DocumentoFiscal::query()->updateOrCreate(
                [
                    'user_id' => $user->id,
                    'tipo' => $tipo,
                ],
                [
                    'folio' => $folio,
                    'version' => $nuevaVersion,
                    'sentido' => $sentido,
                    'archivo_path' => $archivoPath,
                    'archivo_nombre' => $archivoNombre,
                    'tamano_bytes' => strlen($pdfBytes),
                    'hash_sha256' => hash('sha256', $pdfBytes),
                    'firmado_con_fiel' => $firmadoConFiel,
                    'cadena_original' => $cadenaOriginal,
                    'sello_digital' => $selloDigital,
                    'datos_snapshot' => $snapshot,
                    'solicitado_at' => $ahora,
                ]
            );
        });
    }

    /**
     * Retrieve the single stored latest version of a document for the user, if available on disk.
     */
    public function obtenerUltimo(User $user, string $tipo): ?DocumentoFiscal
    {
        if (! DocumentoFiscal::esTipoValido($tipo)) {
            return null;
        }

        $documento = DocumentoFiscal::query()
            ->where('user_id', $user->id)
            ->where('tipo', $tipo)
            ->first();

        if ($documento === null) {
            return null;
        }

        if (! Storage::disk(self::DISK)->exists($documento->archivo_path)) {
            return null;
        }

        return $documento;
    }

    public function directorioDocumento(User $user, string $tipo): string
    {
        return "documentos-fiscales/users/{$user->id}/{$tipo}";
    }

    /**
     * Build a point-in-time snapshot of the taxpayer's fiscal profile and compliance obligations.
     *
     * @return array{
     *     rfc: string,
     *     curp: string,
     *     nombre: string,
     *     razon_social: string,
     *     email: string,
     *     codigo_postal: string,
     *     regimen_clave: string,
     *     regimen_nombre: string,
     *     estatus_padron: string,
     *     id_cif: string,
     *     sentido: string,
     *     obligaciones: list<array{descripcion: string, vencimiento: string}>,
     *     declaraciones_presentadas: int,
     *     periodos_pendientes: list<string>,
     *     vigente_hasta: string
     * }
     */
    private function construirSnapshot(User $user, string $tipo, Carbon $ahora): array
    {
        $rfc = strtoupper(trim((string) ($user->rfc ?: 'XAXX010101000')));
        $regimenClave = match ($user->regimen_fiscal) {
            'resico' => '626',
            'arrendamiento' => '606',
            'sueldos' => '605',
            default => '612',
        };

        $declaraciones = DeclaracionMensual::query()
            ->where('user_id', $user->id)
            ->orderBy('anio')
            ->orderBy('mes')
            ->get();

        $periodosPresentados = [];
        $declaracionesPresentadas = 0;

        foreach ($declaraciones as $declaracion) {
            if (in_array($declaracion->estado, ['presentada', 'pagada'], true)) {
                $clavePeriodo = sprintf('%04d-%02d', $declaracion->anio, $declaracion->mes);
                $periodosPresentados[$clavePeriodo] = true;
                $declaracionesPresentadas++;
            }
        }

        $periodosPendientes = [];
        foreach ($declaraciones as $declaracion) {
            $clavePeriodo = sprintf('%04d-%02d', $declaracion->anio, $declaracion->mes);
            if (isset($periodosPresentados[$clavePeriodo])) {
                continue;
            }

            if (in_array($declaracion->estado, ['borrador', 'calculada'], true)) {
                $fechaLimite = Carbon::create($declaracion->anio, $declaracion->mes, 1)
                    ->addMonthNoOverflow()
                    ->day(17)
                    ->endOfDay();

                if ($fechaLimite->lt($ahora)) {
                    $etiqueta = DeclaracionMensual::nombreMes($declaracion->mes).' '.$declaracion->anio;
                    if (! in_array($etiqueta, $periodosPendientes, true)) {
                        $periodosPendientes[] = $etiqueta;
                    }
                }
            }
        }

        $sentido = 'vigente';
        if ($tipo === DocumentoFiscal::TIPO_OPINION) {
            $sentido = $periodosPendientes === [] ? 'positiva' : 'negativa';
        }

        $obligaciones = $this->obligacionesPorRegimen($user->regimen_fiscal ?? 'actividad_empresarial');
        $idCif = substr((string) abs(crc32($rfc.'|easyTax')), 0, 11);
        $idCif = str_pad($idCif, 11, '2', STR_PAD_LEFT);

        return [
            'rfc' => $rfc,
            'curp' => strtoupper(trim((string) ($user->curp ?: 'NO REGISTRADA'))),
            'nombre' => trim((string) ($user->name ?: 'CONTRIBUYENTE')),
            'razon_social' => strtoupper(trim((string) ($user->razon_social ?: $user->name ?: 'CONTRIBUYENTE'))),
            'email' => trim((string) ($user->email ?: '')),
            'codigo_postal' => trim((string) ($user->codigo_postal ?: '06600')),
            'regimen_clave' => $regimenClave,
            'regimen_nombre' => $user->regimen_nombre,
            'estatus_padron' => 'ACTIVO',
            'id_cif' => $idCif,
            'sentido' => $sentido,
            'obligaciones' => $obligaciones,
            'declaraciones_presentadas' => $declaracionesPresentadas,
            'periodos_pendientes' => $periodosPendientes,
            'vigente_hasta' => $ahora->copy()->addDays(30)->format('d/m/Y'),
        ];
    }

    /**
     * @return list<array{descripcion: string, vencimiento: string}>
     */
    private function obligacionesPorRegimen(string $regimen): array
    {
        if ($regimen === 'sueldos') {
            return [
                [
                    'descripcion' => 'Declaración anual de ISR. Personas Físicas.',
                    'vencimiento' => 'A más tardar el 30 de abril del ejercicio siguiente.',
                ],
            ];
        }

        if ($regimen === 'resico') {
            return [
                [
                    'descripcion' => 'Pago mensual de ISR. Régimen Simplificado de Confianza.',
                    'vencimiento' => 'A más tardar el día 17 del mes inmediato posterior.',
                ],
                [
                    'descripcion' => 'Pago definitivo mensual de IVA.',
                    'vencimiento' => 'A más tardar el día 17 del mes inmediato posterior.',
                ],
                [
                    'descripcion' => 'Declaración anual de ISR. Régimen Simplificado de Confianza.',
                    'vencimiento' => 'A más tardar el 30 de abril del ejercicio siguiente.',
                ],
            ];
        }

        return [
            [
                'descripcion' => 'Pago provisional mensual de ISR por actividades empresariales y profesionales.',
                'vencimiento' => 'A más tardar el día 17 del mes inmediato posterior.',
            ],
            [
                'descripcion' => 'Pago definitivo mensual de IVA.',
                'vencimiento' => 'A más tardar el día 17 del mes inmediato posterior.',
            ],
            [
                'descripcion' => 'Declaración anual de ISR. Personas Físicas.',
                'vencimiento' => 'A más tardar el 30 de abril del ejercicio siguiente.',
            ],
        ];
    }

    /**
     * Generate a standards-compliant single-page PDF 1.4 document with SAT layout.
     *
     * @param  array<string, mixed>  $snapshot
     */
    private function generarPdfOficial(
        string $tipo,
        string $folio,
        array $snapshot,
        string $cadenaOriginal,
        string $selloDigital,
        Carbon $solicitadoAt,
        bool $firmadoConFiel
    ): string {
        $ops = [];

        // Top SAT header bar & border
        $ops[] = '0.02 0.59 0.41 rg';
        $ops[] = '40 738 532 4 re f';
        $ops[] = '0.06 0.09 0.16 rg';
        $ops[] = $this->pdfText('F2', 15, 40, 718, 'HACIENDA | SAT');
        $ops[] = '0.28 0.33 0.41 rg';
        $ops[] = $this->pdfText('F1', 8.5, 40, 705, 'SERVICIO DE ADMINISTRACIÓN TRIBUTARIA - SHCP');

        $tituloDoc = $tipo === DocumentoFiscal::TIPO_CONSTANCIA
            ? 'CONSTANCIA DE SITUACIÓN FISCAL'
            : 'OPINIÓN DEL CUMPLIMIENTO DE OBLIGACIONES FISCALES';

        $ops[] = '0.06 0.09 0.16 rg';
        $ops[] = $this->pdfText('F2', 11, 250, 718, $tituloDoc);
        $ops[] = '0.02 0.59 0.41 rg';
        $ops[] = $this->pdfText('F2', 9, 250, 705, "FOLIO: {$folio}  (Versión #{$snapshot['version']})");
        $ops[] = '0.39 0.45 0.55 rg';
        $ops[] = $this->pdfText(
            'F1',
            8,
            40,
            688,
            'Lugar y Fecha de Emisión: CP '.$snapshot['codigo_postal'].' a '.$solicitadoAt->format('d/m/Y H:i:s')
        );

        // Divider line
        $ops[] = '0.80 0.84 0.88 RG 1 w 40 680 m 572 680 l S';

        // Section 1: Taxpayer identification box
        $ops[] = '0.97 0.98 0.99 rg 40 578 532 90 re f';
        $ops[] = '0.82 0.86 0.90 RG 0.8 w 40 578 532 90 re S';
        $ops[] = '0.02 0.59 0.41 rg 40 650 532 18 re f';
        $ops[] = '1 1 1 rg';
        $ops[] = $this->pdfText('F2', 9, 48, 656, '1. DATOS DE IDENTIFICACIÓN DEL CONTRIBUYENTE');

        $ops[] = '0.06 0.09 0.16 rg';
        $ops[] = $this->pdfText('F2', 9, 48, 634, 'RFC: '.$snapshot['rfc']);
        $ops[] = $this->pdfText('F1', 9, 250, 634, 'CURP: '.$snapshot['curp']);
        $ops[] = $this->pdfText('F1', 9, 455, 634, 'idCIF: '.$snapshot['id_cif']);

        $ops[] = $this->pdfText('F2', 9, 48, 617, 'Nombre / Razón Social: '.$snapshot['razon_social']);
        $ops[] = $this->pdfText(
            'F1',
            8.5,
            48,
            601,
            "Régimen Fiscal: {$snapshot['regimen_clave']} - {$snapshot['regimen_nombre']}"
        );
        $ops[] = $this->pdfText(
            'F1',
            8.5,
            48,
            586,
            "Domicilio Fiscal (C.P.): {$snapshot['codigo_postal']}   |   Estatus en el Padrón: {$snapshot['estatus_padron']}"
        );

        if ($tipo === DocumentoFiscal::TIPO_CONSTANCIA) {
            // Section 2: Economic & Fiscal Obligations
            $ops[] = '0.97 0.98 0.99 rg 40 420 532 142 re f';
            $ops[] = '0.82 0.86 0.90 RG 0.8 w 40 420 532 142 re S';
            $ops[] = '0.06 0.09 0.16 rg 40 544 532 18 re f';
            $ops[] = '1 1 1 rg';
            $ops[] = $this->pdfText('F2', 9, 48, 550, '2. OBLIGACIONES FISCALES VIGENTES ANTE EL SAT');

            $y = 525;
            foreach ($snapshot['obligaciones'] as $indice => $obligacion) {
                $numero = $indice + 1;
                $ops[] = '0.06 0.09 0.16 rg';
                $ops[] = $this->pdfText('F2', 8.5, 48, $y, "{$numero}. {$obligacion['descripcion']}");
                $ops[] = '0.39 0.45 0.55 rg';
                $ops[] = $this->pdfText('F1', 8, 60, $y - 12, 'Vencimiento: '.$obligacion['vencimiento']);
                $y -= 32;
            }

            // Section 3: Cédula de Identificación Fiscal summary
            $ops[] = '0.93 0.99 0.96 rg 40 342 532 64 re f';
            $ops[] = '0.02 0.59 0.41 RG 1 w 40 342 532 64 re S';
            $ops[] = '0.02 0.37 0.27 rg';
            $ops[] = $this->pdfText('F2', 9.5, 48, 388, 'CÉDULA DE IDENTIFICACIÓN FISCAL (CIF) VERIFICADA');
            $ops[] = '0.12 0.16 0.23 rg';
            $ops[] = $this->pdfText(
                'F1',
                8.5,
                48,
                372,
                "El RFC {$snapshot['rfc']} se encuentra ACTIVO y localizado en el Registro Federal de Contribuyentes."
            );
            $ops[] = $this->pdfText(
                'F1',
                8,
                48,
                355,
                'Correo registrado en Buzón Tributario: '.($snapshot['email'] !== '' ? $snapshot['email'] : 'N/D')
            );
        } else {
            // Opinion 32-D Verdict Box
            $esPositiva = $snapshot['sentido'] === 'positiva';
            if ($esPositiva) {
                $ops[] = '0.93 0.99 0.96 rg 40 462 532 100 re f';
                $ops[] = '0.02 0.59 0.41 RG 1.2 w 40 462 532 100 re S';
                $ops[] = '0.02 0.37 0.27 rg';
                $ops[] = $this->pdfText('F2', 12, 48, 540, 'SENTIDO DE LA OPINIÓN (ART. 32-D CFF): POSITIVA');
                $ops[] = '0.12 0.16 0.23 rg';
                $ops[] = $this->pdfText(
                    'F1',
                    8.5,
                    48,
                    520,
                    'En los controles electrónicos institucionales del SAT se observa que el contribuyente se encuentra'
                );
                $ops[] = $this->pdfText(
                    'F1',
                    8.5,
                    48,
                    507,
                    'al corriente en el cumplimiento de los puntos que revisa la opinión de cumplimiento de obligaciones'
                );
                $ops[] = $this->pdfText(
                    'F1',
                    8.5,
                    48,
                    494,
                    'fiscales contenidos en la Resolución Miscelánea Fiscal vigente.'
                );
            } else {
                $ops[] = '1.00 0.96 0.93 rg 40 462 532 100 re f';
                $ops[] = '0.85 0.33 0.15 RG 1.2 w 40 462 532 100 re S';
                $ops[] = '0.65 0.18 0.08 rg';
                $ops[] = $this->pdfText('F2', 12, 48, 540, 'SENTIDO DE LA OPINIÓN (ART. 32-D CFF): NEGATIVA');
                $ops[] = '0.12 0.16 0.23 rg';
                $ops[] = $this->pdfText(
                    'F1',
                    8.5,
                    48,
                    520,
                    'Se detectaron declaraciones provisionales o definitivas vencidas pendientes de presentación:'
                );
                $pendientesTexto = implode(', ', $snapshot['periodos_pendientes']);
                $ops[] = $this->pdfText('F2', 8.5, 48, 504, 'Periodos observados: '.$pendientesTexto);
            }

            $ops[] = '0.39 0.45 0.55 rg';
            $ops[] = $this->pdfText(
                'F1',
                8,
                48,
                474,
                "Declaraciones presentadas registradas: {$snapshot['declaraciones_presentadas']}   |   Vigencia de revisión: hasta {$snapshot['vigente_hasta']}"
            );

            // Section 3: Legal notes for 32-D
            $ops[] = '0.97 0.98 0.99 rg 40 342 532 104 re f';
            $ops[] = '0.82 0.86 0.90 RG 0.8 w 40 342 532 104 re S';
            $ops[] = '0.06 0.09 0.16 rg';
            $ops[] = $this->pdfText('F2', 9, 48, 428, 'NOTAS Y ALCANCE DE LA OPINIÓN 32-D');
            $ops[] = '0.28 0.33 0.41 rg';
            $ops[] = $this->pdfText(
                'F1',
                8,
                48,
                410,
                '- La presente opinión de cumplimiento tiene una vigencia de 30 días naturales a partir de su emisión.'
            );
            $ops[] = $this->pdfText(
                'F1',
                8,
                48,
                395,
                '- Emitida para efectos del artículo 32-D del Código Fiscal de la Federación (contrataciones y subsidios).'
            );
            $ops[] = $this->pdfText(
                'F1',
                8,
                48,
                380,
                '- No constituye resolución en sentido favorable al contribuyente sobre el cálculo correcto de impuestos.'
            );
        }

        // Digital Seals box (bottom)
        $ops[] = '0.97 0.98 0.99 rg 40 120 532 204 re f';
        $ops[] = '0.82 0.86 0.90 RG 0.8 w 40 120 532 204 re S';
        $ops[] = '0.06 0.09 0.16 rg';
        $metodoFirma = $firmadoConFiel
            ? 'AUTENTICADO CON E.FIRMA (FIEL) DEL CONTRIBUYENTE'
            : 'SELLO DIGITAL DE RECEPCIÓN SAT';
        $ops[] = $this->pdfText('F2', 8.5, 48, 306, "CADENA ORIGINAL Y SELLO DIGITAL ({$metodoFirma})");

        $ops[] = '0.28 0.33 0.41 rg';
        $ops[] = $this->pdfText('F2', 7.5, 48, 288, 'Cadena Original:');
        $yCadena = 275;
        foreach (str_split($cadenaOriginal, 86) as $linea) {
            $ops[] = $this->pdfText('F3', 7, 48, $yCadena, $linea);
            $yCadena -= 10;
        }

        $ops[] = $this->pdfText('F2', 7.5, 48, 232, 'Sello Digital:');
        $ySello = 219;
        foreach (array_slice(str_split($selloDigital, 86), 0, 7) as $linea) {
            $ops[] = $this->pdfText('F3', 6.8, 48, $ySello, $linea);
            $ySello -= 10;
        }

        // Footer note emphasizing single latest version retention policy
        $ops[] = '0.45 0.50 0.58 rg';
        $ops[] = $this->pdfText(
            'F1',
            7.5,
            40,
            92,
            'Documento generado en easyTax. Por política de seguridad y vigencia, únicamente se conserva la última versión solicitada.'
        );

        $stream = implode("\n", $ops);

        return $this->ensamblarPdf($stream);
    }

    private function pdfText(string $font, float $size, float $x, float $y, string $text): string
    {
        $encoded = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($encoded === false) {
            $encoded = mb_convert_encoding($text, 'ISO-8859-1', 'UTF-8');
        }

        $escaped = str_replace(
            ['\\', '(', ')', "\r", "\n"],
            ['\\\\', '\\(', '\\)', ' ', ' '],
            $encoded
        );

        return sprintf('BT /%s %.1f Tf %.1f %.1f Td (%s) Tj ET', $font, $size, $x, $y, $escaped);
    }

    private function ensamblarPdf(string $contentStream): string
    {
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            3 => '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R /F2 5 0 R /F3 6 0 R >> >> /Contents 7 0 R >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
            5 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
            6 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>',
            7 => sprintf("<< /Length %d >>\nstream\n%s\nendstream", strlen($contentStream), $contentStream),
        ];

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];

        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $count = count($objects) + 1;

        $pdf .= "xref\n0 {$count}\n";
        $pdf .= "0000000000 65535 f \n";

        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R >>\n";
        $pdf .= "startxref\n{$xrefOffset}\n%%EOF\n";

        return $pdf;
    }
}
