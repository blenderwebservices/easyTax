# Plan de Implementación: Clasificación Completa de CFDIs SAT (I, E, P, N, T, Complementos y Cancelados)

**Fecha:** 2026-12-24 01:45  
**Aplicación:** easyTax

---

## Objetivo
Clasificar con precisión todos los comprobantes descargados del SAT —**Facturas (`I`)**, **Notas de Crédito (`E`)**, **Complementos de Pago (`P` / REP)**, **Nómina (`N`)**, **Traslado / Carta Porte (`T`)** y **Cancelados**— tanto en almacenamiento como en UI y en el motor de cálculo fiscal (`ISR` / `IVA`).

---

## Fase 1: Migración y Modelo `ComprobanteFiscal`
1. **Nueva migración `add_sat_classification_to_comprobantes_fiscales_table`**:
   - `tipo_comprobante_sat` (`string(2)->default('I')`): `'I'`, `'E'`, `'P'`, `'N'`, `'T'`.
   - `complemento` (`string(30)->nullable()`): `'pagos'`, `'nomina'`, `'cartaporte'`, etc.
   - `monto_pagado` (`decimal(14,2)->nullable()`): para extraer `MontoTotalPagos` en Complementos de Pago (`P`).
   - Índices en `(user_id, tipo_comprobante_sat)` y `(user_id, estado_sat)`.
2. **Backfill y casts en `ComprobanteFiscal`**:
   - Casts para `monto_pagado` y helpers/accessors para etiqueta y color de badge según `tipo_comprobante_sat` y `complemento`.

---

## Fase 2: Parser XML y Detección de Cancelados (`SatDescargaMasivaService`)
1. **`importCfdiXml()`**:
   - Leer `TipoDeComprobante` del nodo raíz `<cfdi:Comprobante>`.
   - Detectar nodos de complemento dentro de `<cfdi:Complemento>`:
     - **Pagos (`P`)**: `pago20:Pagos` / `pago10:Pagos` → `complemento = 'pagos'`, extraer `Totales/@MontoTotalPagos` en `monto_pagado`, `es_deducible = false`.
     - **Nómina (`N`)**: `nomina12:Nomina` → `complemento = 'nomina'`, extraer ISR retenido (`TotalImpuestosRetenidos`), `es_deducible` = `true` solo si es emitida por el patrón (`emisor_rfc === user->rfc`) y `false` si es recibida (sueldos).
     - **Carta Porte / Traslado (`T` o `I` con complemento)**: `cartaporte31:CartaPorte` / `30` / `20` → `complemento = 'cartaporte'`; si es `T`, `es_deducible = false`.
     - **Egreso / Nota de Crédito (`E`)**: conservar `tipo_comprobante_sat = 'E'` para que reste en cálculo fiscal.
2. **Detección real de Cancelados**:
   - `importMetadataItem()`: al importar Metadatos, actualizar `estado_sat` (`vigente` / `cancelado`) y `tipo_comprobante_sat` si ya existe el UUID en BD (sin borrar su `archivo_xml` si ya estaba descargado).
   - **Opción en descarga masiva**: al descargar XMLs emitidos con `"Vigentes y Cancelados"`, lanzar opcionalmente una solicitud paralela de **Metadatos** para sincronizar el `estado_sat` real de los cancelados.
   - **Consulta individual de Estatus SAT (`SatStatusService`)**: acción en tabla para consultar el WebService público `ConsultaCFDIService` del SAT por UUID/Emisor/Receptor/Total y actualizar `estado_sat` (`Vigente` / `Cancelado`) en tiempo real.

---

## Fase 3: Ajuste del Motor Fiscal (`FiscalDashboardService`)
1. **Ingresos (`tipo = 'ingreso'`)**:
   - Sumar comprobantes `vigente` con `tipo_comprobante_sat = 'I'`.
   - Restar Notas de Crédito emitidas (`vigente`, `tipo = 'ingreso'`, `tipo_comprobante_sat = 'E'`).
   - Excluir `P` (REP) y `T` (Traslado) de la suma directa de subtotales.
2. **Deducciones (`tipo = 'egreso'`)**:
   - Sumar comprobantes `vigente` con `es_deducible = true` (`tipo_comprobante_sat = 'I'` o `N` emitida por patrón).
   - Restar Notas de Crédito recibidas de proveedores (`vigente`, `tipo = 'egreso'`, `tipo_comprobante_sat = 'E'`).
   - Excluir `P` (REP), `T` (Traslado) y `N` recibida (sueldos) de deducciones de Actividad Empresarial.

---

## Fase 4: Interfaz en `Facturas y CFDI 4.0` (`ComprobanteFiscalsTable`)
1. **Badges y columnas**:
   - Mostrar etiqueta clara por tipo real (*Factura (I)*, *Nota de Crédito (E)*, *Comp. de Pago (P)*, *Nómina (N)*, *Carta Porte / Traslado (T)*) y badge de complemento si aplica (`Carta Porte`, `Pagos 2.0`, `Nómina 1.2`).
   - Mostrar `monto_pagado` cuando sea `P` (REP).
2. **Filtros y acciones**:
   - Agregar `SelectFilter` para `tipo_comprobante_sat`, `complemento` y `estado_sat` (`Vigente` / `Cancelado`).
   - Agregar acción de fila **"Verificar Estatus SAT"** para validar si una factura sigue vigente o fue cancelada en el SAT.

---

## Fase 5: Pruebas Automatizadas
- Tests con XMLs CFDI 4.0 reales de tipo `I`, `E`, `P` (Pagos 2.0), `N` (Nómina 1.2), `T` (Carta Porte 3.1) y cruce de cancelados vía Metadatos, validando clasificación, tabla Filament y cálculo exacto en `FiscalDashboardService`.
