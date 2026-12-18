<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $documento->titulo }} - {{ $documento->folio }}</title>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { font-size: 11px; background: #ffffff; padding: 0; }
            .page { border: none !important; box-shadow: none !important; padding: 0 !important; }
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            background-color: #f1f5f9;
            color: #1e293b;
            margin: 0;
            padding: 20px;
        }
        .page {
            max-width: 800px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
            padding: 40px;
            border-radius: 8px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .header-title {
            text-align: right;
        }
        .header-title h1 {
            font-size: 16px;
            margin: 0;
            color: #0f172a;
            text-transform: uppercase;
        }
        .header-title h2 {
            font-size: 12px;
            margin: 4px 0 0 0;
            color: #475569;
            font-weight: normal;
        }
        .section-title {
            background-color: #f8fafc;
            border-left: 4px solid #059669;
            padding: 6px 12px;
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
            margin: 20px 0 10px 0;
            text-transform: uppercase;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 12px;
            margin-bottom: 15px;
        }
        th, td {
            padding: 7px 10px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        th {
            background-color: #f8fafc;
            font-weight: 600;
            color: #334155;
        }
        .verdict-box {
            border: 2px solid #059669;
            background-color: #ecfdf5;
            padding: 18px;
            border-radius: 8px;
            margin: 18px 0;
        }
        .verdict-box.negativa {
            border-color: #d97706;
            background-color: #fffbeb;
        }
        .digital-stamp {
            font-family: monospace;
            font-size: 9px;
            word-break: break-all;
            color: #64748b;
            background: #f8fafc;
            padding: 8px;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
        }
        .action-btn {
            background-color: #059669;
            color: white;
            border: none;
            padding: 9px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }
        .action-btn.secondary {
            background-color: #0f172a;
        }
    </style>
</head>
<body>
    <div class="no-print" style="max-width: 800px; margin: 0 auto 15px auto; display: flex; justify-content: space-between; align-items: center; gap: 12px;">
        <a href="{{ url('/admin/documentos-fiscales') }}" style="color: #475569; text-decoration: none; font-size: 14px; font-weight: bold;">
            ← Regresar a Documentos SAT
        </a>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('documentos-fiscales.descargar', ['tipo' => $documento->tipo, 'folio' => $documento->folio]) }}" class="action-btn">
                Descargar PDF Oficial
            </a>
            <button onclick="window.print()" class="action-btn secondary">
                Imprimir
            </button>
        </div>
    </div>

    <div class="page">
        <div class="header">
            <div>
                <strong style="font-size: 18px; color: #0f172a; letter-spacing: -0.5px;">HACIENDA</strong>
                <span style="font-size: 12px; color: #64748b; display: block;">SECRETARÍA DE HACIENDA Y CRÉDITO PÚBLICO</span>
                <strong style="font-size: 14px; color: #059669; display: block; margin-top: 2px;">SAT</strong>
                <span style="font-size: 10px; color: #64748b;">SERVICIO DE ADMINISTRACIÓN TRIBUTARIA</span>
            </div>
            <div class="header-title">
                <h1>{{ $documento->titulo }}</h1>
                <h2>Última versión emitida (#{{ $documento->version }})</h2>
                <div style="font-size: 11px; margin-top: 4px; font-weight: bold; color: #059669;">
                    FOLIO: {{ $documento->folio }}
                </div>
            </div>
        </div>

        <div class="section-title">1. Datos de Identificación del Contribuyente</div>
        <table>
            <tr>
                <td style="width: 25%; font-weight: bold;">RFC:</td>
                <td style="width: 25%;">{{ $snapshot['rfc'] ?? '' }}</td>
                <td style="width: 25%; font-weight: bold;">CURP:</td>
                <td style="width: 25%;">{{ $snapshot['curp'] ?? '' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Nombre / Razón Social:</td>
                <td colspan="3">{{ $snapshot['razon_social'] ?? '' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Régimen Fiscal:</td>
                <td colspan="3">{{ $snapshot['regimen_clave'] ?? '612' }} - {{ $snapshot['regimen_nombre'] ?? '' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Código Postal Fiscal:</td>
                <td>{{ $snapshot['codigo_postal'] ?? '' }}</td>
                <td style="font-weight: bold;">idCIF / Estatus:</td>
                <td>{{ $snapshot['id_cif'] ?? '' }} ({{ $snapshot['estatus_padron'] ?? 'ACTIVO' }})</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Fecha y Hora de Emisión:</td>
                <td colspan="3">{{ $documento->solicitado_at?->format('d/m/Y H:i:s') }}</td>
            </tr>
        </table>

        @if($documento->tipo === \App\Models\DocumentoFiscal::TIPO_CONSTANCIA)
            <div class="section-title">2. Obligaciones Fiscales Vigentes Registradas</div>
            <table>
                <thead>
                    <tr>
                        <th>Descripción de la Obligación</th>
                        <th>Fecha de Vencimiento</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach(($snapshot['obligaciones'] ?? []) as $obligacion)
                        <tr>
                            <td><strong>{{ $obligacion['descripcion'] ?? '' }}</strong></td>
                            <td>{{ $obligacion['vencimiento'] ?? '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>

            <div class="verdict-box">
                <strong style="color: #065f46; font-size: 13px; display: block; margin-bottom: 4px;">
                    CÉDULA DE IDENTIFICACIÓN FISCAL (CIF) VERIFICADA
                </strong>
                <span style="font-size: 12px; color: #334155;">
                    El contribuyente con RFC <strong>{{ $snapshot['rfc'] ?? '' }}</strong> cuenta con situación fiscal <strong>ACTIVA</strong> ante el Registro Federal de Contribuyentes.
                </span>
            </div>
        @else
            <div class="section-title">2. Respuesta de Opinión de Cumplimiento (Art. 32-D CFF)</div>
            <div class="verdict-box {{ $documento->sentido === 'negativa' ? 'negativa' : '' }}">
                <strong style="font-size: 14px; display: block; margin-bottom: 6px; color: {{ $documento->sentido === 'negativa' ? '#92400e' : '#065f46' }};">
                    SENTIDO DE LA OPINIÓN: {{ strtoupper($documento->sentido) }}
                </strong>
                @if($documento->sentido === 'positiva')
                    <p style="font-size: 12px; margin: 0; color: #1e293b; line-height: 1.5;">
                        En los controles electrónicos institucionales del Servicio de Administración Tributaria se observa que en el momento en que se realiza esta revisión, el contribuyente se encuentra <strong>al corriente en el cumplimiento</strong> de las obligaciones fiscales a que hace referencia el artículo 32-D del Código Fiscal de la Federación.
                    </p>
                @else
                    <p style="font-size: 12px; margin: 0; color: #1e293b; line-height: 1.5;">
                        Se detectaron obligaciones de declaraciones provisionales o definitivas vencidas pendientes de presentación para los siguientes periodos:
                        <strong>{{ implode(', ', $snapshot['periodos_pendientes'] ?? []) }}</strong>.
                    </p>
                @endif
                <div style="font-size: 11px; color: #475569; margin-top: 10px;">
                    Declaraciones presentadas registradas: <strong>{{ $snapshot['declaraciones_presentadas'] ?? 0 }}</strong> |
                    Vigencia de esta opinión (30 días): <strong>hasta {{ $snapshot['vigente_hasta'] ?? '' }}</strong>
                </div>
            </div>
        @endif

        <div class="section-title">3. Cadena Original y Sello Digital</div>
        <div style="margin-bottom: 8px;">
            <span style="font-size: 10px; font-weight: bold; color: #475569;">Cadena Original:</span>
            <div class="digital-stamp">{{ $documento->cadena_original }}</div>
        </div>
        <div>
            <span style="font-size: 10px; font-weight: bold; color: #475569;">
                Sello Digital ({{ $documento->firmado_con_fiel ? 'Firmado con e.Firma FIEL' : 'Recepción SAT' }}):
            </span>
            <div class="digital-stamp">{{ $documento->sello_digital }}</div>
        </div>

        <div style="margin-top: 25px; border-top: 1px solid #cbd5e1; padding-top: 10px; font-size: 9.5px; color: #94a3b8; text-align: center;">
            Representación emitida en easyTax. Únicamente se almacena y mantiene disponible la última versión solicitada de este documento.
        </div>
    </div>
</body>
</html>
