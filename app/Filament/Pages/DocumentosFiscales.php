<?php

namespace App\Filament\Pages;

use App\Exceptions\SatCertificateException;
use App\Models\DocumentoFiscal;
use App\Models\User;
use App\Services\DocumentoFiscalService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class DocumentosFiscales extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-document-check';

    protected static ?string $navigationLabel = 'Constancia y Opinión 32-D';

    protected static ?string $title = 'Documentos Oficiales SAT';

    protected static string|UnitEnum|null $navigationGroup = 'Documentos';

    protected static ?int $navigationSort = 1;

    protected string $view = 'filament.pages.documentos-fiscales';

    public string $rfc = '';

    public string $razonSocial = '';

    public string $regimenNombre = '';

    /**
     * @var array{
     *     folio: string,
     *     version: int,
     *     sentido: string,
     *     archivo_nombre: string,
     *     tamano_kb: string,
     *     hash_corto: string,
     *     firmado_con_fiel: bool,
     *     solicitado_at: string,
     *     vigente_hasta: string,
     *     periodos_pendientes: list<string>
     * }|null
     */
    public ?array $constancia = null;

    /**
     * @var array{
     *     folio: string,
     *     version: int,
     *     sentido: string,
     *     archivo_nombre: string,
     *     tamano_kb: string,
     *     hash_corto: string,
     *     firmado_con_fiel: bool,
     *     solicitado_at: string,
     *     vigente_hasta: string,
     *     periodos_pendientes: list<string>
     * }|null
     */
    public ?array $opinion = null;

    public function mount(DocumentoFiscalService $documentoService): void
    {
        $this->cargarEstadoDocumentos($documentoService);
    }

    public function solicitarConstancia(DocumentoFiscalService $documentoService): void
    {
        $this->procesarSolicitud(DocumentoFiscal::TIPO_CONSTANCIA, $documentoService);
    }

    public function solicitarOpinion(DocumentoFiscalService $documentoService): void
    {
        $this->procesarSolicitud(DocumentoFiscal::TIPO_OPINION, $documentoService);
    }

    private function procesarSolicitud(string $tipo, DocumentoFiscalService $documentoService): void
    {
        $user = $this->resolveUser();
        if (! $user) {
            return;
        }

        try {
            $documento = $documentoService->solicitar($user, $tipo);
            $this->cargarEstadoDocumentos($documentoService);

            $titulo = DocumentoFiscal::tituloTipo($tipo);
            $reemplazoTexto = $documento->version > 1
                ? "Versión #{$documento->version} generada (la versión anterior fue eliminada)."
                : 'Primera versión generada y lista para descarga.';

            Notification::make()
                ->title("{$titulo} Disponible")
                ->body("Folio {$documento->folio}. {$reemplazoTexto}")
                ->success()
                ->send();
        } catch (SatCertificateException $e) {
            Notification::make()
                ->title('e.Firma (FIEL) inválida o vencida')
                ->body($e->getMessage())
                ->actions([
                    Action::make('ir_perfil')
                        ->label('Revisar e.Firma')
                        ->url(PerfilFiscal::getUrl()),
                ])
                ->danger()
                ->send();
        }
    }

    private function cargarEstadoDocumentos(DocumentoFiscalService $documentoService): void
    {
        $user = $this->resolveUser();
        if (! $user) {
            return;
        }

        $this->rfc = $user->rfc ?? '';
        $this->razonSocial = $user->razon_social ?: ($user->name ?? '');
        $this->regimenNombre = $user->regimen_nombre;

        $ultimoConstancia = $documentoService->obtenerUltimo($user, DocumentoFiscal::TIPO_CONSTANCIA);
        $ultimoOpinion = $documentoService->obtenerUltimo($user, DocumentoFiscal::TIPO_OPINION);

        $this->constancia = $ultimoConstancia ? $this->formatearDocumento($ultimoConstancia) : null;
        $this->opinion = $ultimoOpinion ? $this->formatearDocumento($ultimoOpinion) : null;
    }

    /**
     * @return array{
     *     folio: string,
     *     version: int,
     *     sentido: string,
     *     archivo_nombre: string,
     *     tamano_kb: string,
     *     hash_corto: string,
     *     firmado_con_fiel: bool,
     *     solicitado_at: string,
     *     vigente_hasta: string,
     *     periodos_pendientes: list<string>
     * }
     */
    private function formatearDocumento(DocumentoFiscal $documento): array
    {
        $snapshot = $documento->datos_snapshot ?? [];

        return [
            'folio' => $documento->folio,
            'version' => $documento->version,
            'sentido' => $documento->sentido,
            'archivo_nombre' => $documento->archivo_nombre,
            'tamano_kb' => number_format(max(0.1, $documento->tamano_bytes / 1024), 1).' KB',
            'hash_corto' => substr($documento->hash_sha256, 0, 16).'…',
            'firmado_con_fiel' => $documento->firmado_con_fiel,
            'solicitado_at' => $documento->solicitado_at?->format('d/m/Y H:i:s') ?? '',
            'vigente_hasta' => (string) ($snapshot['vigente_hasta'] ?? ''),
            'periodos_pendientes' => array_values($snapshot['periodos_pendientes'] ?? []),
        ];
    }

    private function resolveUser(): ?User
    {
        return Auth::user() ?? User::where('email', 'juan.perez@easytax.mx')->first();
    }
}
