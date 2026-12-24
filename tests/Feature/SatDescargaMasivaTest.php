<?php

namespace Tests\Feature;

use App\Exceptions\SatCertificateException;
use App\Filament\Resources\ComprobanteFiscals\Pages\ListComprobanteFiscals;
use App\Models\ComprobanteFiscal;
use App\Models\User;
use App\Services\SatCertificateService;
use App\Services\SatDescargaMasivaService;
use App\Services\SatStatusService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use PhpCfdi\SatWsDescargaMasiva\PackageReader\MetadataItem;
use PhpCfdi\SatWsDescargaMasiva\WebClient\Request;
use PhpCfdi\SatWsDescargaMasiva\WebClient\Response;
use PhpCfdi\SatWsDescargaMasiva\WebClient\WebClientInterface;
use Tests\TestCase;
use ZipArchive;

class SatDescargaMasivaTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_imports_real_cfdi_xml_zip_and_serves_real_xml_route(): void
    {
        $user = User::factory()->create(['rfc' => 'PEAJ890521XXX']);
        $uuidEmitido = '11111111-1111-4111-8111-111111111111';
        $uuidRecibido = '22222222-2222-4222-8222-222222222222';

        $xmlEmitido = $this->buildCfdiXml($uuidEmitido, 'PEAJ890521XXX', 'BBV931201991', 10000.00, 1600.00, 1000.00, 10600.00, 'Servicios profesionales');
        $xmlRecibido = $this->buildCfdiXml($uuidRecibido, 'CFE370814QI0', 'PEAJ890521XXX', 2000.00, 320.00, 0.00, 2320.00, 'Energía eléctrica');

        $zipEmitidos = $this->buildZip([$uuidEmitido.'.xml' => $xmlEmitido]);
        $zipRecibidos = $this->buildZip([$uuidRecibido.'.xml' => $xmlRecibido]);

        $service = app(SatDescargaMasivaService::class);

        $resEmitidos = $service->importPackage($user, $zipEmitidos, SatDescargaMasivaService::ALCANCE_EMITIDOS, SatDescargaMasivaService::SOLICITUD_XML);
        $resRecibidos = $service->importPackage($user, $zipRecibidos, SatDescargaMasivaService::ALCANCE_RECIBIDOS, SatDescargaMasivaService::SOLICITUD_XML);

        $this->assertEquals(['ingresos' => 1, 'egresos' => 0], $resEmitidos);
        $this->assertEquals(['ingresos' => 0, 'egresos' => 1], $resRecibidos);

        $cfdiIngreso = ComprobanteFiscal::where('uuid', $uuidEmitido)->firstOrFail();
        $this->assertEquals('ingreso', $cfdiIngreso->tipo);
        $this->assertFalse($cfdiIngreso->es_deducible);
        $this->assertEquals(10000.00, (float) $cfdiIngreso->subtotal);
        $this->assertEquals(1600.00, (float) $cfdiIngreso->iva_trasladado);
        $this->assertEquals(1000.00, (float) $cfdiIngreso->isr_retenido);
        $this->assertEquals("cfdis/users/{$user->id}/{$uuidEmitido}.xml", $cfdiIngreso->archivo_xml);
        Storage::disk('local')->assertExists($cfdiIngreso->archivo_xml);

        $cfdiEgreso = ComprobanteFiscal::where('uuid', $uuidRecibido)->firstOrFail();
        $this->assertEquals('egreso', $cfdiEgreso->tipo);
        $this->assertTrue($cfdiEgreso->es_deducible);

        // Real XML route returns the exact downloaded XML
        $response = $this->get(route('cfdi.xml', ['id' => $cfdiIngreso->id]));
        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'application/xml');
        $this->assertStringContainsString($uuidEmitido, $response->getContent());
        $this->assertStringContainsString('Servicios profesionales', $response->getContent());
    }

    public function test_connects_to_sat_webservice_for_both_issued_and_received_cfdis(): void
    {
        $user = $this->createUserWithValidFiel('PEAJ890521XXX');
        $uuidEmitido = '33333333-3333-4333-8333-333333333333';
        $uuidRecibido = '44444444-4444-4444-8444-444444444444';

        $zipEmitido = $this->buildZip([$uuidEmitido.'.xml' => $this->buildCfdiXml($uuidEmitido, 'PEAJ890521XXX', 'AME980512KL9', 5000, 800, 0, 5800, 'Consultoría cloud')]);
        $zipRecibido = $this->buildZip([$uuidRecibido.'.xml' => $this->buildCfdiXml($uuidRecibido, 'AWS140510US1', 'PEAJ890521XXX', 1500, 240, 0, 1740, 'Servidores AWS')]);

        $fakeWebClient = $this->makeFakeSatWebClient([
            'REQ-EMITIDOS-1' => $zipEmitido,
            'REQ-RECIBIDOS-1' => $zipRecibido,
        ]);

        $service = new SatDescargaMasivaService(app(SatCertificateService::class), $fakeWebClient);

        $syncs = $service->requestDownload(
            $user,
            SatDescargaMasivaService::ALCANCE_AMBOS,
            SatDescargaMasivaService::SOLICITUD_XML,
            now()->startOfMonth(),
            now()
        );

        $this->assertCount(2, $syncs);
        $this->assertEquals('completada', $syncs[0]->estado);
        $this->assertEquals('emitidos', $syncs[0]->tipo_descarga);
        $this->assertEquals(1, $syncs[0]->facturas_ingreso_descargadas);

        $this->assertEquals('completada', $syncs[1]->estado);
        $this->assertEquals('recibidos', $syncs[1]->tipo_descarga);
        $this->assertEquals(1, $syncs[1]->facturas_egreso_descargadas);

        $this->assertDatabaseHas('comprobantes_fiscales', ['uuid' => $uuidEmitido, 'tipo' => 'ingreso']);
        $this->assertDatabaseHas('comprobantes_fiscales', ['uuid' => $uuidRecibido, 'tipo' => 'egreso']);
    }

    public function test_fails_when_user_has_no_valid_fiel(): void
    {
        $user = User::factory()->create(['rfc' => 'PEAJ890521XXX']);

        $this->expectException(SatCertificateException::class);
        $this->expectExceptionMessage('FIEL');

        app(SatDescargaMasivaService::class)->requestDownload(
            $user,
            SatDescargaMasivaService::ALCANCE_RECIBIDOS,
            SatDescargaMasivaService::SOLICITUD_XML,
            now()->startOfMonth(),
            now()
        );
    }

    public function test_list_comprobante_fiscals_modal_with_selectors_connects_and_downloads(): void
    {
        $user = $this->createUserWithValidFiel('PEAJ890521XXX');
        $uuidRecibido = '55555555-5555-4555-8555-555555555555';
        $zipRecibido = $this->buildZip([
            $uuidRecibido.'.xml' => $this->buildCfdiXml($uuidRecibido, 'TME840315KT6', 'PEAJ890521XXX', 800, 128, 0, 928, 'Internet empresarial'),
        ]);

        $fakeWebClient = $this->makeFakeSatWebClient([
            'REQ-RECIBIDOS-1' => $zipRecibido,
        ]);

        $this->app->instance(
            SatDescargaMasivaService::class,
            new SatDescargaMasivaService(app(SatCertificateService::class), $fakeWebClient)
        );

        Livewire::actingAs($user)
            ->test(ListComprobanteFiscals::class)
            ->callAction('sincronizar_fiel', data: [
                'alcance' => SatDescargaMasivaService::ALCANCE_RECIBIDOS,
                'tipo_solicitud' => SatDescargaMasivaService::SOLICITUD_XML,
                'estado_comprobante' => 'active',
                'periodo_preset' => 'mes_actual',
                'fecha_inicio' => now()->startOfMonth()->toDateString(),
                'fecha_fin' => now()->toDateString(),
            ])
            ->assertHasNoActionErrors();

        $this->assertDatabaseHas('comprobantes_fiscales', [
            'user_id' => $user->id,
            'uuid' => $uuidRecibido,
            'tipo' => 'egreso',
            'es_deducible' => true,
        ]);

        $this->assertDatabaseHas('sincronizaciones_sat', [
            'user_id' => $user->id,
            'tipo_descarga' => 'recibidos',
            'estado' => 'completada',
            'facturas_egreso_descargadas' => 1,
        ]);
    }

    public function test_handles_rejected_verify_status_without_crashing(): void
    {
        $user = $this->createUserWithValidFiel('PEAJ890521XXX');

        $fakeWebClient = new class implements WebClientInterface
        {
            public function fireRequest(Request $request): void {}

            public function fireResponse(Response $response): void {}

            public function call(Request $request): Response
            {
                $action = $request->getHeaders()['SOAPAction'] ?? '';

                if (str_contains($action, 'Autentica')) {
                    $expires = gmdate('Y-m-d\TH:i:s\Z', time() + 300);
                    $created = gmdate('Y-m-d\TH:i:s\Z');

                    return new Response(200, <<<XML
<s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/" xmlns:u="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-utility-1.0.xsd">
    <s:Header><o:Security xmlns:o="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-secext-1.0.xsd"><u:Timestamp><u:Created>{$created}</u:Created><u:Expires>{$expires}</u:Expires></u:Timestamp></o:Security></s:Header>
    <s:Body><AutenticaResponse xmlns="http://DescargaMasivaTerceros.gob.mx"><AutenticaResult>fake-sat-token</AutenticaResult></AutenticaResponse></s:Body>
</s:Envelope>
XML);
                }

                if (str_contains($action, 'SolicitaDescargaEmitidos')) {
                    return new Response(200, <<<'XML'
<s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/">
    <s:Body><SolicitaDescargaEmitidosResponse xmlns="http://DescargaMasivaTerceros.sat.gob.mx"><SolicitaDescargaEmitidosResult IdSolicitud="REQ-REJECTED-1" CodEstatus="5000" Mensaje="Solicitud Aceptada"/></SolicitaDescargaEmitidosResponse></s:Body>
</s:Envelope>
XML);
                }

                if (str_contains($action, 'VerificaSolicitudDescarga')) {
                    return new Response(200, <<<'XML'
<s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/">
    <s:Body><VerificaSolicitudDescargaResponse xmlns="http://DescargaMasivaTerceros.sat.gob.mx">
        <VerificaSolicitudDescargaResult CodEstatus="5000" EstadoSolicitud="5" CodigoEstadoSolicitud="5004" NumeroCFDIs="0" Mensaje="Solicitud Aceptada"/>
    </VerificaSolicitudDescargaResponse></s:Body>
</s:Envelope>
XML);
                }

                return new Response(500, '');
            }
        };

        $service = new SatDescargaMasivaService(app(SatCertificateService::class), $fakeWebClient);

        $syncs = $service->requestDownload(
            $user,
            SatDescargaMasivaService::ALCANCE_EMITIDOS,
            SatDescargaMasivaService::SOLICITUD_XML,
            now()->startOfMonth(),
            now()
        );

        $this->assertCount(1, $syncs);
        $this->assertEquals('error', $syncs[0]->estado);
        $this->assertStringContainsString('5', $syncs[0]->mensaje);
        $this->assertStringContainsString('Rechazada', $syncs[0]->mensaje);
    }

    public function test_imports_pagos_nomina_cartaporte_egreso_and_metadata_cancellations(): void
    {
        $user = User::factory()->create(['rfc' => 'PEAJ890521XXX']);
        $service = app(SatDescargaMasivaService::class);

        $uuidPago = '66666666-6666-4666-8666-666666666666';
        $xmlPago = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<cfdi:Comprobante xmlns:cfdi="http://www.sat.gob.mx/cfd/4" xmlns:tfd="http://www.sat.gob.mx/TimbreFiscalDigital" xmlns:pago20="http://www.sat.gob.mx/Pagos20"
    Version="4.0" Serie="P" Folio="10" Fecha="2026-12-10T12:00:00" SubTotal="0" Moneda="XXX" Total="0" TipoDeComprobante="P">
    <cfdi:Emisor Rfc="PEAJ890521XXX" Nombre="EMISOR" RegimenFiscal="612"/>
    <cfdi:Receptor Rfc="CLI010101AAA" Nombre="CLIENTE" UsoCFDI="CP01"/>
    <cfdi:Conceptos><cfdi:Concepto ClaveProdServ="84111506" Cantidad="1" ClaveUnidad="ACT" Descripcion="Pago" ValorUnitario="0" Importe="0"/></cfdi:Conceptos>
    <cfdi:Complemento>
        <pago20:Pagos Version="2.0"><pago20:Totales MontoTotalPagos="11600.00"/></pago20:Pagos>
        <tfd:TimbreFiscalDigital UUID="{$uuidPago}" FechaTimbrado="2026-12-10T12:00:05" RfcProvCertif="SAT970701NN3"/>
    </cfdi:Complemento>
</cfdi:Comprobante>
XML;

        $uuidNomina = '77777777-7777-4777-8777-777777777777';
        $xmlNominaRecibida = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<cfdi:Comprobante xmlns:cfdi="http://www.sat.gob.mx/cfd/4" xmlns:tfd="http://www.sat.gob.mx/TimbreFiscalDigital" xmlns:nomina12="http://www.sat.gob.mx/nomina12"
    Version="4.0" Serie="NOM" Folio="55" Fecha="2026-12-15T12:00:00" SubTotal="15000" Moneda="MXN" Total="13200" TipoDeComprobante="N" MetodoPago="PUE">
    <cfdi:Emisor Rfc="EMP010101AAA" Nombre="PATRON SA" RegimenFiscal="601"/>
    <cfdi:Receptor Rfc="PEAJ890521XXX" Nombre="JUAN PEREZ" UsoCFDI="CN01"/>
    <cfdi:Conceptos><cfdi:Concepto ClaveProdServ="84111505" Cantidad="1" ClaveUnidad="ACT" Descripcion="Pago de nómina" ValorUnitario="15000" Importe="15000"/></cfdi:Conceptos>
    <cfdi:Complemento>
        <nomina12:Nomina Version="1.2" TipoNomina="O"><nomina12:Deducciones TotalImpuestosRetenidos="1800.00"/></nomina12:Nomina>
        <tfd:TimbreFiscalDigital UUID="{$uuidNomina}" FechaTimbrado="2026-12-15T12:00:05" RfcProvCertif="SAT970701NN3"/>
    </cfdi:Complemento>
</cfdi:Comprobante>
XML;

        $uuidTraslado = '88888888-8888-4888-8888-888888888888';
        $xmlCartaPorte = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<cfdi:Comprobante xmlns:cfdi="http://www.sat.gob.mx/cfd/4" xmlns:tfd="http://www.sat.gob.mx/TimbreFiscalDigital" xmlns:cartaporte31="http://www.sat.gob.mx/CartaPorte31"
    Version="4.0" Serie="CP" Folio="9" Fecha="2026-12-16T12:00:00" SubTotal="0" Moneda="XXX" Total="0" TipoDeComprobante="T">
    <cfdi:Emisor Rfc="PEAJ890521XXX" Nombre="EMISOR" RegimenFiscal="612"/>
    <cfdi:Receptor Rfc="PEAJ890521XXX" Nombre="EMISOR" UsoCFDI="S01"/>
    <cfdi:Conceptos><cfdi:Concepto ClaveProdServ="78101800" Cantidad="1" ClaveUnidad="E48" Descripcion="Traslado de mercancía" ValorUnitario="0" Importe="0"/></cfdi:Conceptos>
    <cfdi:Complemento>
        <cartaporte31:CartaPorte Version="3.1" TranspInternac="No"/>
        <tfd:TimbreFiscalDigital UUID="{$uuidTraslado}" FechaTimbrado="2026-12-16T12:00:05" RfcProvCertif="SAT970701NN3"/>
    </cfdi:Complemento>
</cfdi:Comprobante>
XML;

        $cfdiPago = $service->importCfdiXml($user, $xmlPago, SatDescargaMasivaService::ALCANCE_EMITIDOS);
        $this->assertEquals('P', $cfdiPago->tipo_comprobante_sat);
        $this->assertEquals('pagos', $cfdiPago->complemento);
        $this->assertEquals(11600.00, (float) $cfdiPago->monto_pagado);
        $this->assertFalse($cfdiPago->es_deducible);

        $cfdiNomina = $service->importCfdiXml($user, $xmlNominaRecibida, SatDescargaMasivaService::ALCANCE_RECIBIDOS);
        $this->assertEquals('N', $cfdiNomina->tipo_comprobante_sat);
        $this->assertEquals('nomina', $cfdiNomina->complemento);
        $this->assertEquals(1800.00, (float) $cfdiNomina->isr_retenido);
        $this->assertFalse($cfdiNomina->es_deducible);

        $cfdiCarta = $service->importCfdiXml($user, $xmlCartaPorte, SatDescargaMasivaService::ALCANCE_EMITIDOS);
        $this->assertEquals('T', $cfdiCarta->tipo_comprobante_sat);
        $this->assertEquals('cartaporte', $cfdiCarta->complemento);
        $this->assertFalse($cfdiCarta->es_deducible);

        // Metadata with estatus=0 marks existing XML CFDI as cancelado without erasing its XML path
        $metaCancelado = new MetadataItem([
            'uuid' => $uuidPago,
            'rfcEmisor' => 'PEAJ890521XXX',
            'nombreEmisor' => 'EMISOR',
            'rfcReceptor' => 'CLI010101AAA',
            'nombreReceptor' => 'CLIENTE',
            'fechaEmision' => '2026-12-10 12:00:00',
            'monto' => '0',
            'efectoComprobante' => 'P',
            'estatus' => '0',
        ]);
        $updated = $service->importMetadataItem($user, $metaCancelado, SatDescargaMasivaService::ALCANCE_EMITIDOS);
        $this->assertEquals('cancelado', $updated->estado_sat);
        $this->assertNotNull($updated->archivo_xml);
    }

    public function test_sat_status_service_queries_public_soap_and_marks_cancelled(): void
    {
        $user = User::factory()->create(['rfc' => 'PEAJ890521XXX']);
        $cfdi = ComprobanteFiscal::create([
            'user_id' => $user->id,
            'uuid' => '99999999-9999-4999-8999-999999999999',
            'tipo' => 'ingreso',
            'tipo_comprobante_sat' => 'I',
            'emisor_rfc' => 'PEAJ890521XXX',
            'emisor_nombre' => 'EMISOR',
            'receptor_rfc' => 'CLI010101AAA',
            'receptor_nombre' => 'CLIENTE',
            'fecha_emision' => now(),
            'subtotal' => 1000,
            'total' => 1160,
            'concepto_principal' => 'Servicio',
            'mes' => now()->month,
            'anio' => now()->year,
            'estado_sat' => 'vigente',
        ]);

        Http::fake([
            'https://consultaqr.facturaelectronica.sat.gob.mx/ConsultaCFDIService.svc' => Http::response(<<<'XML'
<s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/">
    <s:Body><ConsultaResponse xmlns="http://tempuri.org/"><ConsultaResult xmlns:a="http://schemas.datacontract.org/2004/07/Sat.Cfdi.Negocio.ConsultaCfdi.Servicio">
        <a:CodigoEstatus>S - Comprobante obtenido satisfactoriamente.</a:CodigoEstatus>
        <a:EsCancelable>Cancelable con aceptación</a:EsCancelable>
        <a:Estado>Cancelado</a:Estado>
        <a:EstatusCancelacion>Cancelado con aceptación</a:EstatusCancelacion>
    </ConsultaResult></ConsultaResponse></s:Body>
</s:Envelope>
XML, 200),
        ]);

        $res = app(SatStatusService::class)->checkAndUpdate($cfdi);
        $this->assertEquals('Cancelado', $res['estado']);
        $this->assertEquals('cancelado', $cfdi->fresh()->estado_sat);
    }

    private function createUserWithValidFiel(string $rfc): User
    {
        $user = User::factory()->create(['rfc' => $rfc]);

        $tmpDir = sys_get_temp_dir().'/easytax_sat_'.uniqid('', true);
        mkdir($tmpDir, 0700, true);

        $rawKey = "{$tmpDir}/raw.key";
        $encKey = "{$tmpDir}/enc.key";
        $csr = "{$tmpDir}/req.csr";
        $cer = "{$tmpDir}/cert.cer";
        $cnf = "{$tmpDir}/openssl.cnf";

        file_put_contents($cnf, "[req]\ndistinguished_name=dn\nprompt=no\n[dn]\ncommonName=CONTRIBUYENTE\nx500UniqueIdentifier={$rfc} / 000000000000000000\n");

        exec(sprintf('openssl genrsa -out %s 2048 2>/dev/null', escapeshellarg($rawKey)));
        exec(sprintf('openssl pkcs8 -topk8 -inform PEM -outform DER -v2 aes-256-cbc -in %s -out %s -passout pass:SatPass2026 2>/dev/null', escapeshellarg($rawKey), escapeshellarg($encKey)));
        exec(sprintf('openssl req -new -key %s -out %s -config %s 2>/dev/null', escapeshellarg($rawKey), escapeshellarg($csr), escapeshellarg($cnf)));
        exec(sprintf('openssl x509 -req -in %s -signkey %s -out %s -outform DER -set_serial 100001 -days 365 2>/dev/null', escapeshellarg($csr), escapeshellarg($rawKey), escapeshellarg($cer)));

        app(SatCertificateService::class)->storeForUser(
            $user,
            SatCertificateService::TYPE_FIEL,
            (string) file_get_contents($cer),
            (string) file_get_contents($encKey),
            'SatPass2026'
        );

        array_map('unlink', glob("{$tmpDir}/*") ?: []);
        rmdir($tmpDir);

        return $user->fresh();
    }

    /**
     * @param  array<string, string>  $packagesByRequestId
     */
    private function makeFakeSatWebClient(array $packagesByRequestId): WebClientInterface
    {
        return new class($packagesByRequestId) implements WebClientInterface
        {
            /** @param array<string, string> $packagesByRequestId */
            public function __construct(private readonly array $packagesByRequestId) {}

            public function fireRequest(Request $request): void {}

            public function fireResponse(Response $response): void {}

            public function call(Request $request): Response
            {
                $body = $request->getBody();
                $action = $request->getHeaders()['SOAPAction'] ?? '';

                if (str_contains($action, 'Autentica')) {
                    $expires = gmdate('Y-m-d\TH:i:s\Z', time() + 300);
                    $created = gmdate('Y-m-d\TH:i:s\Z');

                    return new Response(200, <<<XML
<s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/" xmlns:u="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-utility-1.0.xsd">
    <s:Header><o:Security xmlns:o="http://docs.oasis-open.org/wss/2004/01/oasis-200401-wss-wssecurity-secext-1.0.xsd"><u:Timestamp><u:Created>{$created}</u:Created><u:Expires>{$expires}</u:Expires></u:Timestamp></o:Security></s:Header>
    <s:Body><AutenticaResponse xmlns="http://DescargaMasivaTerceros.gob.mx"><AutenticaResult>fake-sat-token</AutenticaResult></AutenticaResponse></s:Body>
</s:Envelope>
XML);
                }

                if (str_contains($action, 'SolicitaDescargaEmitidos')) {
                    return new Response(200, <<<'XML'
<s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/">
    <s:Body><SolicitaDescargaEmitidosResponse xmlns="http://DescargaMasivaTerceros.sat.gob.mx"><SolicitaDescargaEmitidosResult IdSolicitud="REQ-EMITIDOS-1" CodEstatus="5000" Mensaje="Solicitud Aceptada"/></SolicitaDescargaEmitidosResponse></s:Body>
</s:Envelope>
XML);
                }

                if (str_contains($action, 'SolicitaDescargaRecibidos')) {
                    return new Response(200, <<<'XML'
<s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/">
    <s:Body><SolicitaDescargaRecibidosResponse xmlns="http://DescargaMasivaTerceros.sat.gob.mx"><SolicitaDescargaRecibidosResult IdSolicitud="REQ-RECIBIDOS-1" CodEstatus="5000" Mensaje="Solicitud Aceptada"/></SolicitaDescargaRecibidosResponse></s:Body>
</s:Envelope>
XML);
                }

                if (str_contains($action, 'VerificaSolicitudDescarga')) {
                    preg_match('/IdSolicitud="([^"]+)"/', $body, $m);
                    $reqId = $m[1] ?? 'REQ-EMITIDOS-1';
                    $pkgId = 'PKG-'.$reqId;

                    return new Response(200, <<<XML
<s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/">
    <s:Body><VerificaSolicitudDescargaResponse xmlns="http://DescargaMasivaTerceros.sat.gob.mx">
        <VerificaSolicitudDescargaResult CodEstatus="5000" EstadoSolicitud="3" CodigoEstadoSolicitud="5000" NumeroCFDIs="1" Mensaje="Solicitud Aceptada">
            <IdsPaquetes>{$pkgId}</IdsPaquetes>
        </VerificaSolicitudDescargaResult>
    </VerificaSolicitudDescargaResponse></s:Body>
</s:Envelope>
XML);
                }

                if (str_contains($action, 'Descargar')) {
                    preg_match('/IdPaquete="([^"]+)"/', $body, $m);
                    $pkgId = $m[1] ?? '';
                    $reqId = str_replace('PKG-', '', $pkgId);
                    $zipB64 = base64_encode($this->packagesByRequestId[$reqId] ?? '');

                    return new Response(200, <<<XML
<s:Envelope xmlns:s="http://schemas.xmlsoap.org/soap/envelope/">
    <s:Header><h:respuesta xmlns:h="http://DescargaMasivaTerceros.sat.gob.mx" CodEstatus="5000" Mensaje="Solicitud Aceptada"/></s:Header>
    <s:Body><RespuestaDescargaMasivaTercerosSalida xmlns="http://DescargaMasivaTerceros.sat.gob.mx"><Paquete>{$zipB64}</Paquete></RespuestaDescargaMasivaTercerosSalida></s:Body>
</s:Envelope>
XML);
                }

                return new Response(500, '');
            }
        };
    }

    /**
     * @param  array<string, string>  $files
     */
    private function buildZip(array $files): string
    {
        $path = tempnam(sys_get_temp_dir(), 'sat_zip_');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->close();
        $bytes = (string) file_get_contents($path);
        unlink($path);

        return $bytes;
    }

    private function buildCfdiXml(
        string $uuid,
        string $emisorRfc,
        string $receptorRfc,
        float $subtotal,
        float $iva,
        float $isrRet,
        float $total,
        string $concepto
    ): string {
        return <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<cfdi:Comprobante xmlns:cfdi="http://www.sat.gob.mx/cfd/4" xmlns:tfd="http://www.sat.gob.mx/TimbreFiscalDigital"
    Version="4.0" Serie="F" Folio="101" Fecha="2026-12-10T12:00:00"
    FormaPago="03" SubTotal="{$subtotal}" Moneda="MXN" Total="{$total}" TipoDeComprobante="I" MetodoPago="PUE">
    <cfdi:Emisor Rfc="{$emisorRfc}" Nombre="EMISOR PRUEBA SA" RegimenFiscal="612"/>
    <cfdi:Receptor Rfc="{$receptorRfc}" Nombre="RECEPTOR PRUEBA" UsoCFDI="G03"/>
    <cfdi:Conceptos>
        <cfdi:Concepto Cantidad="1" Descripcion="{$concepto}" ValorUnitario="{$subtotal}" Importe="{$subtotal}"/>
    </cfdi:Conceptos>
    <cfdi:Impuestos TotalImpuestosTrasladados="{$iva}">
        <cfdi:Traslados>
            <cfdi:Traslado Base="{$subtotal}" Impuesto="002" TipoFactor="Tasa" TasaOCuota="0.160000" Importe="{$iva}"/>
        </cfdi:Traslados>
        <cfdi:Retenciones>
            <cfdi:Retencion Impuesto="001" Importe="{$isrRet}"/>
        </cfdi:Retenciones>
    </cfdi:Impuestos>
    <cfdi:Complemento>
        <tfd:TimbreFiscalDigital UUID="{$uuid}" FechaTimbrado="2026-12-10T12:00:05" RfcProvCertif="SAT970701NN3"/>
    </cfdi:Complemento>
</cfdi:Comprobante>
XML;
    }
}
