<?php

namespace App\Services;

use App\Exceptions\SatCertificateException;
use App\Models\ComprobanteFiscal;
use App\Models\SincronizacionSat;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use PhpCfdi\Credentials\Credential;
use PhpCfdi\SatWsDescargaMasiva\PackageReader\CfdiPackageReader;
use PhpCfdi\SatWsDescargaMasiva\PackageReader\MetadataItem;
use PhpCfdi\SatWsDescargaMasiva\PackageReader\MetadataPackageReader;
use PhpCfdi\SatWsDescargaMasiva\RequestBuilder\FielRequestBuilder\Fiel;
use PhpCfdi\SatWsDescargaMasiva\RequestBuilder\FielRequestBuilder\FielRequestBuilder;
use PhpCfdi\SatWsDescargaMasiva\Service;
use PhpCfdi\SatWsDescargaMasiva\Services\Query\QueryParameters;
use PhpCfdi\SatWsDescargaMasiva\Shared\DateTimePeriod;
use PhpCfdi\SatWsDescargaMasiva\Shared\DocumentStatus;
use PhpCfdi\SatWsDescargaMasiva\Shared\DownloadType;
use PhpCfdi\SatWsDescargaMasiva\Shared\RequestType;
use PhpCfdi\SatWsDescargaMasiva\WebClient\GuzzleWebClient;
use PhpCfdi\SatWsDescargaMasiva\WebClient\WebClientInterface;
use SimpleXMLElement;
use Throwable;

class SatDescargaMasivaService
{
    public const ALCANCE_AMBOS = 'ambos';

    public const ALCANCE_EMITIDOS = 'emitidos';

    public const ALCANCE_RECIBIDOS = 'recibidos';

    public const SOLICITUD_XML = 'xml';

    public const SOLICITUD_METADATA = 'metadata';

    private const DISK = 'local';

    public function __construct(
        private readonly SatCertificateService $certificateService,
        private readonly ?WebClientInterface $webClient = null,
    ) {}

    /**
     * Request CFDI or Metadata download from SAT for the given user, scope, and period.
     *
     * @return array<int, SincronizacionSat>
     *
     * @throws SatCertificateException
     */
    public function requestDownload(
        User $user,
        string $alcance,
        string $requestType,
        Carbon $start,
        Carbon $end,
        string $documentStatus = 'active',
    ): array {
        $service = $this->makeSatService($user);

        $effectiveEnd = $end->copy();
        if ($effectiveEnd->isFuture()) {
            $effectiveEnd = now();
        }

        if ($start->greaterThanOrEqualTo($effectiveEnd)) {
            throw new SatCertificateException(
                'La fecha inicial debe ser anterior a la fecha final del periodo.'
            );
        }

        $period = DateTimePeriod::createFromValues(
            $start->format('Y-m-d H:i:s'),
            $effectiveEnd->format('Y-m-d H:i:s')
        );

        $targets = match ($alcance) {
            self::ALCANCE_EMITIDOS => ['emitidos'],
            self::ALCANCE_RECIBIDOS => ['recibidos'],
            default => ['emitidos', 'recibidos'],
        };

        $satRequestType = $requestType === self::SOLICITUD_METADATA
            ? RequestType::metadata()
            : RequestType::xml();

        $results = [];

        foreach ($targets as $target) {
            $downloadType = $target === 'emitidos'
                ? DownloadType::issued()
                : DownloadType::received();

            // SAT rejects DocumentStatus != active for received XMLs
            $status = ($target === 'emitidos' && $documentStatus === 'all')
                ? DocumentStatus::undefined()
                : DocumentStatus::active();

            $parameters = QueryParameters::create($period, $downloadType, $satRequestType)
                ->withDocumentStatus($status);

            try {
                $queryResult = $service->query($parameters);
            } catch (Throwable $e) {
                $sync = SincronizacionSat::create([
                    'user_id' => $user->id,
                    'tipo_descarga' => $target,
                    'tipo_solicitud' => $requestType,
                    'fecha_inicio' => $start,
                    'fecha_fin' => $effectiveEnd,
                    'fecha_sincronizacion' => now(),
                    'estado' => 'error',
                    'mensaje' => "Error al conectar con SAT ({$target}): {$e->getMessage()}",
                ]);
                $results[] = $sync;

                continue;
            }

            if (! $queryResult->getStatus()->isAccepted()) {
                $sync = SincronizacionSat::create([
                    'user_id' => $user->id,
                    'tipo_descarga' => $target,
                    'tipo_solicitud' => $requestType,
                    'fecha_inicio' => $start,
                    'fecha_fin' => $effectiveEnd,
                    'fecha_sincronizacion' => now(),
                    'estado' => 'error',
                    'mensaje' => sprintf(
                        'SAT rechazó solicitud (%s): [%s] %s',
                        $target,
                        $queryResult->getStatus()->getCode(),
                        $queryResult->getStatus()->getMessage()
                    ),
                ]);
                $results[] = $sync;

                continue;
            }

            $sync = SincronizacionSat::create([
                'user_id' => $user->id,
                'sat_request_id' => $queryResult->getRequestId(),
                'tipo_descarga' => $target,
                'tipo_solicitud' => $requestType,
                'fecha_inicio' => $start,
                'fecha_fin' => $effectiveEnd,
                'fecha_sincronizacion' => now(),
                'estado' => 'en_progreso',
                'mensaje' => "Solicitud SAT ({$target}) enviada. ID: {$queryResult->getRequestId()}",
            ]);

            $results[] = $this->verifyAndProcess($user, $sync, $service);
        }

        return $results;
    }

    /**
     * Verify and download all pending SAT requests for a user.
     *
     * @return array<int, SincronizacionSat>
     *
     * @throws SatCertificateException
     */
    public function verifyPendingForUser(User $user): array
    {
        $pending = SincronizacionSat::where('user_id', $user->id)
            ->where('estado', 'en_progreso')
            ->whereNotNull('sat_request_id')
            ->latest('id')
            ->get();

        if ($pending->isEmpty()) {
            return [];
        }

        $service = $this->makeSatService($user);
        $updated = [];

        foreach ($pending as $sync) {
            $updated[] = $this->verifyAndProcess($user, $sync, $service);
        }

        return $updated;
    }

    public function verifyAndProcess(User $user, SincronizacionSat $sync, ?Service $service = null): SincronizacionSat
    {
        if (empty($sync->sat_request_id)) {
            return $sync;
        }

        $service ??= $this->makeSatService($user);

        try {
            $verify = $service->verify($sync->sat_request_id);
        } catch (Throwable $e) {
            $sync->update([
                'estado' => 'error',
                'mensaje' => "Error al verificar solicitud {$sync->sat_request_id}: {$e->getMessage()}",
            ]);

            return $sync->fresh();
        }

        $statusRequest = $verify->getStatusRequest();

        if ($statusRequest->isFinished()) {
            $packageIds = $verify->getPackagesIds();
            $ingresos = 0;
            $egresos = 0;

            foreach ($packageIds as $packageId) {
                $download = $service->download($packageId);
                if (! $download->getStatus()->isAccepted() || $download->getPackageContent() === '') {
                    continue;
                }

                $counts = $this->importPackage(
                    $user,
                    $download->getPackageContent(),
                    $sync->tipo_descarga ?? self::ALCANCE_EMITIDOS,
                    $sync->tipo_solicitud ?? self::SOLICITUD_XML
                );

                $ingresos += $counts['ingresos'];
                $egresos += $counts['egresos'];
            }

            $sync->update([
                'estado' => 'completada',
                'fecha_sincronizacion' => now(),
                'facturas_ingreso_descargadas' => $ingresos,
                'facturas_egreso_descargadas' => $egresos,
                'package_ids' => $packageIds,
                'mensaje' => sprintf(
                    'Descarga %s completada (%d emitidos, %d recibidos).',
                    $sync->tipo_descarga ?? 'SAT',
                    $ingresos,
                    $egresos
                ),
            ]);

            $user->update([
                'sat_sync_connected' => true,
                'sat_last_synced_at' => now(),
            ]);

            return $sync->fresh();
        }

        if ($statusRequest->isAccepted() || $statusRequest->isInProgress()) {
            $sync->update([
                'estado' => 'en_progreso',
                'mensaje' => "SAT procesando solicitud ({$sync->tipo_descarga}). ID: {$sync->sat_request_id}. Verifica nuevamente en unos momentos.",
            ]);

            return $sync->fresh();
        }

        $sync->update([
            'estado' => 'error',
            'mensaje' => sprintf(
                'Solicitud SAT (%s) finalizó con estado %d (%s): %s - %s',
                $sync->tipo_descarga ?? 'SAT',
                $statusRequest->getValue(),
                $statusRequest->getMessage(),
                $verify->getCodeRequest()->getMessage(),
                $verify->getStatus()->getMessage()
            ),
        ]);

        return $sync->fresh();
    }

    /**
     * Import a ZIP package downloaded from SAT (XMLs or Metadata).
     *
     * @return array{ingresos: int, egresos: int}
     */
    public function importPackage(
        User $user,
        string $zipContents,
        string $downloadDirection,
        string $requestType,
    ): array {
        $ingresos = 0;
        $egresos = 0;

        if ($requestType === self::SOLICITUD_METADATA) {
            $reader = MetadataPackageReader::createFromContents($zipContents);
            foreach ($reader->metadata() as $item) {
                $cfdi = $this->importMetadataItem($user, $item, $downloadDirection);
                if ($cfdi->tipo === 'ingreso') {
                    $ingresos++;
                } else {
                    $egresos++;
                }
            }

            return ['ingresos' => $ingresos, 'egresos' => $egresos];
        }

        $reader = CfdiPackageReader::createFromContents($zipContents);
        foreach ($reader->cfdis() as $uuid => $xmlContent) {
            if ($uuid === '') {
                continue;
            }
            $cfdi = $this->importCfdiXml($user, $xmlContent, $downloadDirection);
            if ($cfdi->tipo === 'ingreso') {
                $ingresos++;
            } else {
                $egresos++;
            }
        }

        return ['ingresos' => $ingresos, 'egresos' => $egresos];
    }

    public function importCfdiXml(User $user, string $xmlContent, string $downloadDirection): ComprobanteFiscal
    {
        $xml = new SimpleXMLElement($xmlContent, LIBXML_NONET);
        $namespaces = $xml->getNamespaces(true);
        $cfdiNs = $namespaces['cfdi'] ?? 'http://www.sat.gob.mx/cfd/4';
        $tfdNs = $namespaces['tfd'] ?? 'http://www.sat.gob.mx/TimbreFiscalDigital';

        $attrs = $xml->attributes();
        $tipoComprobanteSat = strtoupper((string) ($attrs['TipoDeComprobante'] ?? 'I'));
        if (! in_array($tipoComprobanteSat, ['I', 'E', 'P', 'N', 'T'], true)) {
            $tipoComprobanteSat = 'I';
        }
        $serie = (string) ($attrs['Serie'] ?? '');
        $folio = (string) ($attrs['Folio'] ?? '');
        $fechaStr = (string) ($attrs['Fecha'] ?? now()->toDateTimeString());
        $fecha = Carbon::parse($fechaStr);
        $metodoPago = (string) ($attrs['MetodoPago'] ?? 'PUE');
        $formaPago = (string) ($attrs['FormaPago'] ?? '03');
        $subtotal = (float) ($attrs['SubTotal'] ?? 0);
        $descuento = (float) ($attrs['Descuento'] ?? 0);
        $total = (float) ($attrs['Total'] ?? 0);

        $cfdiChildren = $xml->children($cfdiNs);
        $emisorAttrs = $cfdiChildren->Emisor?->attributes();
        $receptorAttrs = $cfdiChildren->Receptor?->attributes();

        $emisorRfc = strtoupper((string) ($emisorAttrs['Rfc'] ?? ''));
        $emisorNombre = (string) ($emisorAttrs['Nombre'] ?? $emisorRfc);
        $receptorRfc = strtoupper((string) ($receptorAttrs['Rfc'] ?? ''));
        $receptorNombre = (string) ($receptorAttrs['Nombre'] ?? $receptorRfc);
        $usoCfdi = (string) ($receptorAttrs['UsoCFDI'] ?? 'G03');

        $conceptoPrincipal = 'Comprobante CFDI descargado del SAT';
        if (isset($cfdiChildren->Conceptos->Concepto[0])) {
            $conceptoAttrs = $cfdiChildren->Conceptos->Concepto[0]->attributes();
            $desc = trim((string) ($conceptoAttrs['Descripcion'] ?? ''));
            if ($desc !== '') {
                $conceptoPrincipal = mb_substr($desc, 0, 250);
            }
        }

        $ivaTrasladado = 0.0;
        if (isset($cfdiChildren->Impuestos->Traslados->Traslado)) {
            foreach ($cfdiChildren->Impuestos->Traslados->Traslado as $traslado) {
                $tAttrs = $traslado->attributes();
                if ((string) ($tAttrs['Impuesto'] ?? '') === '002') {
                    $ivaTrasladado += (float) ($tAttrs['Importe'] ?? 0);
                }
            }
        }

        $ivaRetenido = 0.0;
        $isrRetenido = 0.0;
        if (isset($cfdiChildren->Impuestos->Retenciones->Retencion)) {
            foreach ($cfdiChildren->Impuestos->Retenciones->Retencion as $retencion) {
                $rAttrs = $retencion->attributes();
                $imp = (string) ($rAttrs['Impuesto'] ?? '');
                $impMonto = (float) ($rAttrs['Importe'] ?? 0);
                if ($imp === '002') {
                    $ivaRetenido += $impMonto;
                } elseif ($imp === '001') {
                    $isrRetenido += $impMonto;
                }
            }
        }

        $uuid = '';
        $complemento = null;
        $montoPagado = null;

        if (isset($cfdiChildren->Complemento)) {
            $tfdChildren = $cfdiChildren->Complemento->children($tfdNs);
            if (isset($tfdChildren->TimbreFiscalDigital)) {
                $uuid = strtolower((string) ($tfdChildren->TimbreFiscalDigital->attributes()['UUID'] ?? ''));
            }

            foreach ($namespaces as $nsUri) {
                $compChildren = $cfdiChildren->Complemento->children($nsUri);

                if (str_contains($nsUri, 'Pagos') && isset($compChildren->Pagos)) {
                    $complemento = 'pagos';
                    if (isset($compChildren->Pagos->Totales)) {
                        $montoPagado = (float) ($compChildren->Pagos->Totales->attributes()['MontoTotalPagos'] ?? 0);
                    } elseif (isset($compChildren->Pagos->Pago)) {
                        $sum = 0.0;
                        foreach ($compChildren->Pagos->Pago as $pago) {
                            $sum += (float) ($pago->attributes()['Monto'] ?? 0);
                        }
                        $montoPagado = round($sum, 2);
                    }
                } elseif (str_contains($nsUri, 'nomina') && isset($compChildren->Nomina)) {
                    $complemento = 'nomina';
                    if ($isrRetenido === 0.0 && isset($compChildren->Nomina->Deducciones)) {
                        $isrRetenido = (float) ($compChildren->Nomina->Deducciones->attributes()['TotalImpuestosRetenidos'] ?? 0);
                    }
                } elseif (str_contains($nsUri, 'CartaPorte') && isset($compChildren->CartaPorte)) {
                    $complemento = 'cartaporte';
                }
            }
        }

        if ($uuid === '') {
            $uuid = CfdiPackageReader::obtainUuidFromXmlCfdi($xmlContent);
        }

        $isIssued = $downloadDirection === self::ALCANCE_EMITIDOS
            || ($emisorRfc !== '' && strtoupper((string) $user->rfc) === $emisorRfc);

        if ($conceptoPrincipal === 'Comprobante CFDI descargado del SAT') {
            $conceptoPrincipal = match ($tipoComprobanteSat) {
                'P' => 'Complemento de Recepción de Pagos (REP)',
                'N' => 'Recibo de Nómina (CFDI)',
                'T' => 'CFDI de Traslado / Carta Porte',
                'E' => 'Nota de Crédito / Egreso',
                default => $conceptoPrincipal,
            };
        }

        $esDeducible = match ($tipoComprobanteSat) {
            'P', 'T' => false,
            'N' => $isIssued,
            default => ! $isIssued,
        };

        $xmlPath = "cfdis/users/{$user->id}/{$uuid}.xml";
        Storage::disk(self::DISK)->put($xmlPath, $xmlContent);

        return ComprobanteFiscal::updateOrCreate(
            ['uuid' => $uuid],
            [
                'user_id' => $user->id,
                'tipo' => $isIssued ? 'ingreso' : 'egreso',
                'tipo_comprobante_sat' => $tipoComprobanteSat,
                'complemento' => $complemento,
                'serie' => $serie !== '' ? $serie : null,
                'folio' => $folio !== '' ? $folio : substr($uuid, 0, 8),
                'emisor_rfc' => $emisorRfc,
                'emisor_nombre' => $emisorNombre,
                'receptor_rfc' => $receptorRfc,
                'receptor_nombre' => $receptorNombre,
                'fecha_emision' => $fecha->toDateString(),
                'metodo_pago' => $metodoPago !== '' ? $metodoPago : 'PUE',
                'forma_pago' => $formaPago !== '' ? $formaPago : '03',
                'uso_cfdi' => $usoCfdi !== '' ? $usoCfdi : 'G03',
                'subtotal' => $subtotal,
                'descuento' => $descuento,
                'iva_trasladado' => round($ivaTrasladado, 2),
                'iva_retenido' => round($ivaRetenido, 2),
                'isr_retenido' => round($isrRetenido, 2),
                'total' => $total,
                'monto_pagado' => $montoPagado,
                'concepto_principal' => $conceptoPrincipal,
                'es_deducible' => $esDeducible,
                'mes' => $fecha->month,
                'anio' => $fecha->year,
                'estado_sat' => 'vigente',
                'archivo_xml' => $xmlPath,
            ]
        );
    }

    public function importMetadataItem(User $user, MetadataItem $item, string $downloadDirection): ComprobanteFiscal
    {
        $uuid = strtolower($item->uuid);
        $fecha = Carbon::parse($item->fechaEmision ?: now()->toDateTimeString());
        $isIssued = $downloadDirection === self::ALCANCE_EMITIDOS
            || strtoupper($item->rfcEmisor) === strtoupper((string) $user->rfc);

        $tipoSat = strtoupper((string) ($item->efectoComprobante ?: 'I'));
        if (! in_array($tipoSat, ['I', 'E', 'P', 'N', 'T'], true)) {
            $tipoSat = 'I';
        }

        $estadoSat = $item->estatus === '1' ? 'vigente' : 'cancelado';

        $existing = ComprobanteFiscal::where('uuid', $uuid)->first();
        if ($existing) {
            $existing->update([
                'estado_sat' => $estadoSat,
                'tipo_comprobante_sat' => $existing->tipo_comprobante_sat ?: $tipoSat,
            ]);

            return $existing->fresh();
        }

        $esDeducible = match ($tipoSat) {
            'P', 'T' => false,
            'N' => $isIssued,
            default => ! $isIssued,
        };

        return ComprobanteFiscal::create([
            'user_id' => $user->id,
            'uuid' => $uuid,
            'tipo' => $isIssued ? 'ingreso' : 'egreso',
            'tipo_comprobante_sat' => $tipoSat,
            'serie' => null,
            'folio' => substr($uuid, 0, 8),
            'emisor_rfc' => strtoupper($item->rfcEmisor),
            'emisor_nombre' => $item->nombreEmisor ?: strtoupper($item->rfcEmisor),
            'receptor_rfc' => strtoupper($item->rfcReceptor),
            'receptor_nombre' => $item->nombreReceptor ?: strtoupper($item->rfcReceptor),
            'fecha_emision' => $fecha->toDateString(),
            'metodo_pago' => 'PUE',
            'forma_pago' => '03',
            'uso_cfdi' => 'G03',
            'subtotal' => (float) $item->monto,
            'descuento' => 0,
            'iva_trasladado' => 0,
            'iva_retenido' => 0,
            'isr_retenido' => 0,
            'total' => (float) $item->monto,
            'concepto_principal' => 'Metadato CFDI descargado del SAT',
            'es_deducible' => $esDeducible,
            'mes' => $fecha->month,
            'anio' => $fecha->year,
            'estado_sat' => $estadoSat,
        ]);
    }

    private function makeSatService(User $user): Service
    {
        $metadata = $this->certificateService->verifyStoredForUser($user, SatCertificateService::TYPE_FIEL);
        /** @var Credential $baseCredential */
        $baseCredential = $metadata['credential'];

        // OpenSSL 3 on Linux (SECLEVEL=2) rejects OPENSSL_ALGO_SHA1 in openssl_sign(),
        // which SAT's WS-Security (xmldsig#rsa-sha1) requires. Fall back to PKCS#1 v1.5
        // DigestInfo encryption when EVP_DigestSign rejects SHA-1.
        $credential = new class($baseCredential->certificate(), $baseCredential->privateKey()) extends Credential
        {
            public function sign(string $data, int $algorithm = OPENSSL_ALGO_SHA256): string
            {
                try {
                    return parent::sign($data, $algorithm);
                } catch (Throwable $e) {
                    if ($algorithm !== OPENSSL_ALGO_SHA1) {
                        throw $e;
                    }

                    while (openssl_error_string() !== false) {
                        // Drain stale OpenSSL errors before fallback signing
                    }

                    $pkey = openssl_pkey_get_private(
                        $this->privateKey()->pem(),
                        $this->privateKey()->passPhrase()
                    );
                    if ($pkey === false) {
                        throw $e;
                    }

                    $digestInfo = hex2bin('3021300906052b0e03021a05000414').sha1($data, true);
                    $signature = '';
                    if (! openssl_private_encrypt($digestInfo, $signature, $pkey, OPENSSL_PKCS1_PADDING)) {
                        throw $e;
                    }

                    return $signature;
                }
            }
        };

        $fiel = new Fiel($credential);
        $requestBuilder = new FielRequestBuilder($fiel);
        $webClient = $this->webClient ?? new GuzzleWebClient;

        return new Service($requestBuilder, $webClient);
    }
}
