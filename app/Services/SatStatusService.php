<?php

namespace App\Services;

use App\Models\ComprobanteFiscal;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class SatStatusService
{
    private const ENDPOINT = 'https://consultaqr.facturaelectronica.sat.gob.mx/ConsultaCFDIService.svc';

    /**
     * Query SAT's public ConsultaCFDIService and update the ComprobanteFiscal's estado_sat.
     *
     * @return array{estado: string, es_cancelable: string, estatus_cancelacion: string, codigo_estatus: string}
     */
    public function checkAndUpdate(ComprobanteFiscal $cfdi): array
    {
        $total = number_format((float) $cfdi->total, 6, '.', '');
        $expresion = sprintf(
            '?re=%s&amp;rr=%s&amp;tt=%s&amp;id=%s',
            htmlspecialchars(strtoupper($cfdi->emisor_rfc), ENT_XML1),
            htmlspecialchars(strtoupper($cfdi->receptor_rfc), ENT_XML1),
            $total,
            htmlspecialchars(strtoupper($cfdi->uuid), ENT_XML1)
        );

        $soapEnvelope = <<<XML
<soapenv:Envelope xmlns:soapenv="http://schemas.xmlsoap.org/soap/envelope/" xmlns:tem="http://tempuri.org/">
    <soapenv:Header/>
    <soapenv:Body>
        <tem:Consulta>
            <tem:expresionImpresa>{$expresion}</tem:expresionImpresa>
        </tem:Consulta>
    </soapenv:Body>
</soapenv:Envelope>
XML;

        $response = Http::timeout(15)
            ->withHeaders([
                'Content-Type' => 'text/xml; charset=utf-8',
                'SOAPAction' => 'http://tempuri.org/IConsultaCFDIService/Consulta',
            ])
            ->withBody($soapEnvelope, 'text/xml; charset=utf-8')
            ->post(self::ENDPOINT);

        if (! $response->successful()) {
            throw new RuntimeException('No se pudo consultar el estatus del CFDI en el SAT.');
        }

        $body = $response->body();

        preg_match('/<[^:>]*:?Estado>([^<]+)</i', $body, $mEstado);
        preg_match('/<[^:>]*:?CodigoEstatus>([^<]+)</i', $body, $mCodigo);
        preg_match('/<[^:>]*:?EsCancelable>([^<]*)</i', $body, $mCancelable);
        preg_match('/<[^:>]*:?EstatusCancelacion>([^<]*)</i', $body, $mEstCancel);

        $estado = trim($mEstado[1] ?? '');
        if ($estado === '') {
            throw new RuntimeException('El SAT no devolvió un estado válido para el CFDI.');
        }

        $nuevoEstado = strtolower($estado) === 'cancelado' ? 'cancelado' : 'vigente';
        if ($cfdi->estado_sat !== $nuevoEstado) {
            $cfdi->update(['estado_sat' => $nuevoEstado]);
        }

        return [
            'estado' => $estado,
            'codigo_estatus' => trim($mCodigo[1] ?? ''),
            'es_cancelable' => trim($mCancelable[1] ?? ''),
            'estatus_cancelacion' => trim($mEstCancel[1] ?? ''),
        ];
    }
}
