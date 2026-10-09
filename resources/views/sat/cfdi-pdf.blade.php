<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CFDI 4.0 - {{ $cfdi->serie }}{{ $cfdi->folio }} - {{ $cfdi->uuid }}</title>
    <style>
        @media print {
            .no-print { display: none !important; }
            body { font-size: 10px; background: white; padding: 0; }
            .cfdi-page { border: none !important; box-shadow: none !important; padding: 0 !important; max-width: 100% !important; }
        }
        body {
            font-family: Arial, Helvetica, sans-serif;
            background-color: #f8fafc;
            color: #0f172a;
            margin: 0;
            padding: 20px;
            font-size: 11px;
        }
        .cfdi-page {
            max-width: 820px;
            margin: 0 auto;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
            padding: 30px;
            border-radius: 8px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #059669;
            padding-bottom: 15px;
            margin-bottom: 15px;
        }
        .badge-type {
            display: inline-block;
            background-color: #ecfdf5;
            color: #065f46;
            border: 1px solid #a7f3d0;
            padding: 3px 8px;
            border-radius: 4px;
            font-weight: bold;
            font-size: 11px;
            text-transform: uppercase;
        }
        .grid-2 {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-bottom: 15px;
        }
        .box {
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 12px;
            background-color: #ffffff;
        }
        .box-title {
            font-size: 10px;
            font-weight: bold;
            color: #059669;
            text-transform: uppercase;
            border-bottom: 1px solid #f1f5f9;
            padding-bottom: 4px;
            margin-bottom: 6px;
            letter-spacing: 0.5px;
        }
        .data-row {
            margin-bottom: 3px;
            line-height: 1.35;
        }
        .label {
            font-weight: bold;
            color: #475569;
            font-size: 10px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5px;
            margin: 15px 0;
        }
        th, td {
            padding: 7px 8px;
            text-align: left;
            border-bottom: 1px solid #e2e8f0;
        }
        th {
            background-color: #f1f5f9;
            color: #334155;
            font-weight: bold;
            font-size: 10px;
            text-transform: uppercase;
        }
        .text-right { text-align: right; }
        .text-center { text-align: center; }
        .amount {
            font-family: 'Courier New', Courier, monospace;
            font-weight: bold;
        }
        .totales-container {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 20px;
            margin: 15px 0;
        }
        .totales-table {
            width: 320px;
            margin: 0;
        }
        .totales-table td {
            padding: 4px 8px;
        }
        .grand-total {
            background-color: #ecfdf5;
            color: #065f46;
            font-weight: bold;
            font-size: 13px;
        }
        .stamp-box {
            display: flex;
            gap: 15px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            padding: 12px;
            border-radius: 6px;
            margin-top: 15px;
            font-size: 8.5px;
        }
        .qr-placeholder {
            width: 105px;
            height: 105px;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            font-size: 8px;
            color: #64748b;
            text-align: center;
            padding: 4px;
            shrink-0;
        }
        .stamp-text {
            word-break: break-all;
            font-family: monospace;
            color: #475569;
            line-height: 1.25;
            flex-grow: 1;
        }
        .print-btn {
            background-color: #059669;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 13px;
            font-weight: bold;
            cursor: pointer;
            box-shadow: 0 1px 3px rgba(0,0,0,0.1);
        }
        .print-btn:hover { background-color: #047857; }
    </style>
</head>
<body>

    <div class="no-print" style="max-width: 820px; margin: 0 auto 12px auto; display: flex; justify-content: space-between; align-items: center;">
        <a href="/admin/comprobante-fiscals" style="color: #475569; text-decoration: none; font-size: 13px; font-weight: bold;">
            ← Regresar al Catálogo de CFDI
        </a>
        <div style="display: flex; gap: 8px;">
            <a href="{{ route('cfdi.xml', ['id' => $cfdi->id]) }}" style="background: #ffffff; border: 1px solid #cbd5e1; color: #334155; padding: 7px 12px; border-radius: 6px; text-decoration: none; font-weight: bold; font-size: 13px;">
                Descargar XML
            </a>
            <button onclick="window.print()" class="print-btn">
                🖨️ Imprimir / Guardar como PDF
            </button>
        </div>
    </div>

    <div class="cfdi-page">
        <!-- Encabezado -->
        <div class="header">
            <div>
                <span class="badge-type">CFDI 4.0 — Tipo {{ $cfdi->tipo === 'egreso' ? 'E (Egreso / Gasto)' : ($cfdi->tipo === 'retencion' ? 'R (Retención)' : 'I (Ingreso)') }}</span>
                <h1 style="margin: 6px 0 2px 0; font-size: 18px; color: #0f172a;">{{ $cfdi->emisor_nombre }}</h1>
                <div class="data-row"><span class="label">RFC Emisor:</span> <strong style="font-family: monospace;">{{ $cfdi->emisor_rfc }}</strong> | Régimen Fiscal: 612 Personas Físicas con Actividades Empresariales</div>
                <div class="data-row"><span class="label">Lugar de Expedición:</span> C.P. 06600 | <span class="label">Fecha Emisión:</span> {{ $cfdi->fecha_emision->format('d/m/Y') }} 12:00:00</div>
            </div>
            <div style="text-align: right; min-width: 260px;">
                <div style="font-size: 14px; font-weight: bold; color: #059669; font-family: monospace;">
                    {{ $cfdi->serie ? $cfdi->serie . '-' : '' }}{{ $cfdi->folio }}
                </div>
                <div style="margin-top: 4px; font-size: 9.5px; color: #475569;">
                    <div><span class="label">Folio Fiscal (UUID SAT):</span></div>
                    <div style="font-family: monospace; font-weight: bold; color: #0f172a; word-break: break-all;">{{ $cfdi->uuid }}</div>
                    <div><span class="label">No. Certificado CSD:</span> 30001000000500003412</div>
                    <div><span class="label">No. Certificado SAT:</span> 00001000000504465028</div>
                </div>
            </div>
        </div>

        <!-- Emisor y Receptor -->
        <div class="grid-2">
            <div class="box">
                <div class="box-title">Datos del Emisor</div>
                <div class="data-row"><strong>{{ $cfdi->emisor_nombre }}</strong></div>
                <div class="data-row"><span class="label">RFC:</span> {{ $cfdi->emisor_rfc }}</div>
                <div class="data-row"><span class="label">Efecto Comprobante:</span> {{ $cfdi->tipo === 'egreso' ? 'Egreso' : 'Ingreso' }}</div>
                <div class="data-row"><span class="label">Exportación:</span> 01 No aplica</div>
            </div>
            <div class="box">
                <div class="box-title">Datos del Receptor</div>
                <div class="data-row"><strong>{{ $cfdi->receptor_nombre }}</strong></div>
                <div class="data-row"><span class="label">RFC:</span> {{ $cfdi->receptor_rfc }}</div>
                <div class="data-row"><span class="label">Uso del CFDI:</span> {{ $cfdi->uso_cfdi }} (Gastos en general)</div>
                <div class="data-row"><span class="label">Domicilio Fiscal:</span> 03100 | Régimen: 601 General de Ley</div>
            </div>
        </div>

        <!-- Conceptos / Partidas -->
        <table>
            <thead>
                <tr>
                    <th style="width: 12%;">Clave / Cant</th>
                    <th>Descripción del Concepto o Servicio</th>
                    <th class="text-right" style="width: 14%;">P. Unitario</th>
                    <th class="text-right" style="width: 12%;">IVA (16%)</th>
                    <th class="text-right" style="width: 16%;">Importe</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div style="font-weight: bold; font-family: monospace;">80141600</div>
                        <div style="color: #64748b; font-size: 9px;">1.00 E48 Servicio</div>
                    </td>
                    <td>
                        <div style="font-weight: bold;">{{ $cfdi->concepto_principal }}</div>
                        <div style="font-size: 9px; color: #64748b;">Objeto de impuesto: 02 Sí objeto de impuesto</div>
                    </td>
                    <td class="text-right amount">${{ number_format($cfdi->subtotal, 2) }}</td>
                    <td class="text-right amount">${{ number_format($cfdi->iva_trasladado, 2) }}</td>
                    <td class="text-right amount">${{ number_format($cfdi->subtotal, 2) }}</td>
                </tr>
            </tbody>
        </table>

        <!-- Totales y Métodos de Pago -->
        <div class="totales-container">
            <div class="box" style="flex-grow: 1;">
                <div class="box-title">Forma y Condiciones de Pago</div>
                <div class="data-row"><span class="label">Método de Pago:</span> {{ $cfdi->metodo_pago }} - {{ $cfdi->metodo_pago === 'PUE' ? 'Pago en una sola exhibición' : 'Pago en parcialidades o diferido' }}</div>
                <div class="data-row"><span class="label">Forma de Pago:</span> {{ $cfdi->forma_pago }} - Transferencia electrónica de fondos</div>
                <div class="data-row"><span class="label">Moneda:</span> MXN (Peso Mexicano) | <span class="label">Tipo de Cambio:</span> 1.0000</div>
                <div class="data-row" style="margin-top: 8px; font-weight: bold; font-size: 10px; color: #059669;">
                    Importe con letra: {{ strtoupper(\Illuminate\Support\Number::spell($cfdi->total, 'es')) }} PESOS {{ sprintf('%02d', round(($cfdi->total - floor($cfdi->total)) * 100)) }}/100 M.N.
                </div>
            </div>

            <table class="totales-table">
                <tr>
                    <td>Subtotal:</td>
                    <td class="text-right amount">${{ number_format($cfdi->subtotal, 2) }}</td>
                </tr>
                <tr>
                    <td>IVA Trasladado (16.00%):</td>
                    <td class="text-right amount">${{ number_format($cfdi->iva_trasladado, 2) }}</td>
                </tr>
                @if($cfdi->isr_retenido > 0)
                <tr>
                    <td>(-) Retención ISR:</td>
                    <td class="text-right amount" style="color: #e11d48;">-${{ number_format($cfdi->isr_retenido, 2) }}</td>
                </tr>
                @endif
                @if($cfdi->iva_retenido > 0)
                <tr>
                    <td>(-) Retención IVA:</td>
                    <td class="text-right amount" style="color: #e11d48;">-${{ number_format($cfdi->iva_retenido, 2) }}</td>
                </tr>
                @endif
                <tr class="grand-total">
                    <td>TOTAL (MXN):</td>
                    <td class="text-right amount">${{ number_format($cfdi->total, 2) }}</td>
                </tr>
            </table>
        </div>

        <!-- Timbre Fiscal Digital (TFD) y Sellos -->
        <div class="stamp-box">
            <div class="qr-placeholder">
                <strong style="color: #0f172a; margin-bottom: 2px;">SAT CFDI 4.0</strong>
                <svg style="width: 60px; height: 60px; color: #0f172a;" viewBox="0 0 24 24" fill="currentColor">
                    <path d="M3 3h8v8H3V3zm2 2v4h4V5H5zm8-2h8v8h-8V3zm2 2v4h4V5h-4zM3 13h8v8H3v-8zm2 2v4h4v-4H5zm13-2h3v2h-3v-2zm-5 0h2v3h-2v-3zm3 3h2v2h-2v-2zm-3 2h2v3h-2v-3zm5 0h3v3h-3v-3z"/>
                </svg>
                <span style="font-size: 7px; margin-top: 2px;">Verificar ante SAT</span>
            </div>
            <div class="stamp-text">
                <div><span class="label">Cadena Original del Timbre Fiscal Digital del SAT:</span></div>
                <div style="margin-bottom: 4px;">||1.1|{{ $cfdi->uuid }}|{{ $cfdi->fecha_emision->format('Y-m-d\TH:i:s') }}|SAT970701NN3|eW1oOEE3WitYajR2OW1LMkwwcFF3UnRZ...|00001000000504465028||</div>

                <div><span class="label">Sello Digital del Emisor (Sellado con CSD):</span></div>
                <div style="margin-bottom: 4px;">K2L0pQwRtYuIoPAsDfGhJkLzXcVbNmQWERTYUIOPASDFGHJKLZXCVBNM1234567890abcdefghijklmnopqrstuvwxyz==</div>

                <div><span class="label">Sello Digital del SAT:</span></div>
                <div>mK2L0pQwRtYuIoPAsDfGhJkLzXcVbNmQWERTYUIOPASDFGHJKLZXCVBNM0987654321zyxwvutsrqponmlkjihgfedcba==</div>
                <div style="margin-top: 4px; color: #94a3b8; font-size: 8px;">
                    RFC Prov. Certificación: SAT970701NN3 | Este documento es una representación impresa de un CFDI 4.0 generada en easyTax.
                </div>
            </div>
        </div>
    </div>

</body>
</html>
