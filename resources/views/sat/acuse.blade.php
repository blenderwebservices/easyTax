<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Acuse de Recibo SAT - {{ $declaracion->folio_recepcion_sat ?? $declaracion->folio_declaracion }}</title>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { font-size: 11px; }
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
            padding: 6px 10px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        th {
            background-color: #f8fafc;
            font-weight: 600;
            color: #334155;
        }
        .amount {
            text-align: right;
            font-family: 'Courier New', Courier, monospace;
            font-weight: bold;
        }
        .capture-box {
            border: 2px dashed #059669;
            background-color: #ecfdf5;
            padding: 16px;
            border-radius: 8px;
            margin: 20px 0;
            text-align: center;
        }
        .capture-code {
            font-size: 22px;
            font-family: monospace;
            font-weight: bold;
            letter-spacing: 2px;
            color: #065f46;
            margin: 10px 0;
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
        .print-btn {
            background-color: #059669;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 6px;
            font-size: 14px;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .print-btn:hover {
            background-color: #047857;
        }
    </style>
</head>
<body>

    <div class="no-print" style="max-width: 800px; margin: 0 auto 15px auto; display: flex; justify-content: space-between; align-items: center;">
        <a href="/admin/declaracion-mensuals" style="color: #475569; text-decoration: none; font-size: 14px; font-weight: bold;">
            ← Regresar al Panel easyTax
        </a>
        <button onclick="window.print()" class="print-btn">
            🖨️ Imprimir / Guardar como PDF
        </button>
    </div>

    <div class="page">
        <!-- Encabezado Oficial -->
        <div class="header">
            <div>
                <strong style="font-size: 18px; color: #0f172a; letter-spacing: -0.5px;">HACIENDA</strong>
                <span style="font-size: 12px; color: #64748b; display: block;">SECRETARÍA DE HACIENDA Y CRÉDITO PÚBLICO</span>
                <strong style="font-size: 14px; color: #059669; display: block; margin-top: 2px;">SAT</strong>
                <span style="font-size: 10px; color: #64748b;">SERVICIO DE ADMINISTRACIÓN TRIBUTARIA</span>
            </div>
            <div class="header-title">
                <h1>Acuse de Recibo</h1>
                <h2>Declaración Provisional o Definitiva de Impuestos Federales</h2>
                <div style="font-size: 11px; margin-top: 4px; font-weight: bold; color: #059669;">
                    FOLIO: {{ $declaracion->folio_recepcion_sat ?? 'OP-83921048' }}
                </div>
            </div>
        </div>

        <!-- Datos del Contribuyente -->
        <div class="section-title">1. Datos de Identificación del Contribuyente</div>
        <table>
            <tr>
                <td style="width: 25%; font-weight: bold;">RFC:</td>
                <td style="width: 25%;">{{ $declaracion->user->rfc ?? 'PEAJ890521XXX' }}</td>
                <td style="width: 25%; font-weight: bold;">CURP:</td>
                <td style="width: 25%;">{{ $declaracion->user->curp ?? 'PEAJ890521HDFRRN09' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Nombre o Razón Social:</td>
                <td colspan="3">{{ $declaracion->user->name ?? 'Juan Pérez' }} ({{ $declaracion->user->razon_social ?? 'JUAN PEREZ ASOCIADOS' }})</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Régimen Fiscal:</td>
                <td colspan="3">{{ $declaracion->user->regimen_nombre ?? 'Actividad Empresarial y Profesional' }}</td>
            </tr>
        </table>

        <!-- Datos de la Declaración -->
        <div class="section-title">2. Datos de la Declaración</div>
        <table>
            <tr>
                <td style="width: 25%; font-weight: bold;">Tipo de Declaración:</td>
                <td style="width: 25%;">{{ strtoupper($declaracion->tipo_declaracion ?? 'NORMAL') }}</td>
                <td style="width: 25%; font-weight: bold;">Periodo:</td>
                <td style="width: 25%;">{{ $declaracion->nombre_periodo ?? 'Octubre 2026' }}</td>
            </tr>
            <tr>
                <td style="font-weight: bold;">Fecha y Hora de Presentación:</td>
                <td>{{ $declaracion->fecha_presentacion ? $declaracion->fecha_presentacion->format('d/m/Y H:i:s') : now()->format('d/m/Y H:i:s') }}</td>
                <td style="font-weight: bold;">Número de Operación SAT:</td>
                <td><strong style="color: #0f172a;">{{ $declaracion->folio_recepcion_sat ?? 'OP-83921048' }}</strong></td>
            </tr>
        </table>

        <!-- Determinación de Impuestos -->
        <div class="section-title">3. Determinación de Impuestos a Pagar</div>
        <table>
            <thead>
                <tr>
                    <th>Concepto Tributario</th>
                    <th>Base Gravable</th>
                    <th>Tasa Aplicada</th>
                    <th style="text-align: right;">A Cargo</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td><strong>Impuesto Sobre la Renta (ISR) Personas Físicas</strong></td>
                    <td class="amount">${{ number_format($declaracion->base_gravable_isr ?? 65000, 2) }}</td>
                    <td>{{ $declaracion->tasa_isr_aplicada ?? 30 }}%</td>
                    <td class="amount">${{ number_format($declaracion->isr_a_pagar ?? 14500, 2) }}</td>
                </tr>
                <tr>
                    <td><strong>Impuesto al Valor Agregado (IVA)</strong></td>
                    <td class="amount">${{ number_format($declaracion->ingresos_totales ?? 150000, 2) }}</td>
                    <td>16% Trasl. - Acred.</td>
                    <td class="amount">${{ number_format($declaracion->iva_a_pagar ?? 10400, 2) }}</td>
                </tr>
                <tr style="background-color: #f8fafc; font-size: 13px;">
                    <td colspan="3" style="font-weight: bold; text-align: right;">TOTAL A ENTERAR / PAGAR:</td>
                    <td class="amount" style="color: #059669; font-size: 15px; font-weight: 800;">
                        ${{ number_format($declaracion->total_a_pagar ?? 24900, 2) }} MXN
                    </td>
                </tr>
            </tbody>
        </table>

        <!-- Línea de Captura para Pago Bancario -->
        <div class="capture-box">
            <div style="font-size: 12px; font-weight: bold; color: #065f46; text-transform: uppercase;">Línea de Captura para Pago en Ventanilla o Portal Bancario</div>
            <div class="capture-code">{{ $declaracion->linea_captura_sat ?? '0226 8923 1184 7291 9302' }}</div>
            <div style="font-size: 12px; color: #334155;">
                Fecha límite de pago: <strong>{{ $declaracion->fecha_limite_pago ? $declaracion->fecha_limite_pago->format('d/m/Y') : now()->addDays(17)->format('d/m/Y') }}</strong> | Importe: <strong>${{ number_format($declaracion->total_a_pagar ?? 24900, 2) }} MXN</strong>
            </div>
            <div style="font-size: 10px; color: #64748b; margin-top: 6px;">
                Bancos autorizados: BBVA Bancomer, Santander, Citibanamex, Banorte, HSBC, Scotiabank, Inbursa.
            </div>
        </div>

        <!-- Sellos Digitales y Cadena Original -->
        <div class="section-title">4. Sello Digital del Contribuyente y Cadena Original SAT</div>
        <div style="margin-bottom: 8px;">
            <span style="font-size: 10px; font-weight: bold; color: #475569;">Cadena Original de la Recepción:</span>
            <div class="digital-stamp">
                {{ $declaracion->cadena_original ?? '||2.0|PEAJ890521XXX|2026|10|24900.00|OP-83921048|2026-10-09T04:15:00||' }}
            </div>
        </div>
        <div>
            <span style="font-size: 10px; font-weight: bold; color: #475569;">Sello Digital del SAT:</span>
            <div class="digital-stamp">
                {{ $declaracion->sello_digital_sat ?? 'Ew1h8A7Z+Xj4v9mK2L0pQwRtYuIoPAsDfGhJkLzXcVbNmQWERTYUIOPASDFGHJKLZXCVBNM1234567890==' }}
            </div>
        </div>

        <div style="margin-top: 25px; border-top: 1px solid #cbd5e1; padding-top: 10px; font-size: 9px; color: #94a3b8; text-align: center;">
            Este documento es una representación impresa del Acuse de Recibo emitido a través de easyTax en enlace con los servicios tributarios del SAT.
        </div>
    </div>

</body>
</html>
