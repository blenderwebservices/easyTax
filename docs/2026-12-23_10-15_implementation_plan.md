# Propuesta Técnica: Motor de Cálculo SAT Oficial y Timbrado Real CFDI 4.0

**Fecha:** 2026-12-23 10:15  
**Proyecto:** easyTax

---

## Tópico 1: Motor de Cálculo Oficial del SAT (Art. 106 LISR, Tabla RESICO y Acumulado Anual)

### Situación actual
- `FiscalDashboardService`, `DeclaracionMensual` y `AsistenteDeclaracion` calculan ISR con tasas fijas simplificadas (`30%` sobre utilidad del mes en Actividad Empresarial y `1.5%` en RESICO) sin acumulación anual ni tarifas progresivas oficiales.

### Cambios propuestos
1. **Tablas fiscales oficiales (`SatTaxTablesService` / `config/sat_tables.php`)**:
   - **RESICO Personas Físicas (Art. 113-E LISR)**: tabla mensual de 5 rangos (`1.00%` hasta \$25,000; `1.10%` hasta \$50,000; `1.50%` hasta \$83,333.33; `2.00%` hasta \$208,333.33; `2.50%` hasta \$3,500,000).
   - **Actividad Empresarial y Profesional (Art. 106 LISR / Anexo 8 RMF)**: tabla mensual de 11 tramos (`limite_inferior`, `limite_superior`, `cuota_fija`, `porcentaje_excedente`) escalada dinámicamente por el número de mes ($m \in [1, 12]$) para obtener la tarifa acumulada de enero a $m$.
2. **Cálculo acumulativo anual en `FiscalDashboardService` y `DeclaracionMensual`**:
   - Sumar `ingresos`, `deducciones` (`es_deducible = true`) y `retenciones_isr` de comprobantes `vigente` desde enero hasta el mes declarado ($1 \dots m$).
   - Descontar **pagos provisionales de ISR ya enterados** en declaraciones previas del mismo ejercicio (`estado` en `['presentada', 'pagada']`).
   - Fórmulas:
     - `BaseAcumulada = max(0, IngresosAcum - DeduccionesAcum)`
     - `ISRCausadoAcum = CuotaFija(m) + (BaseAcumulada - LimiteInferior(m)) * PorcentajeExcedente`
     - `ISRAPagar = max(0, ISRCausadoAcum - PagosProvisionalesPrevios - RetencionesAcum)`
   - **IVA definitivo mensual**: mantener cálculo mensual (no acumulativo) con soporte opcional para `saldo_a_favor_anterior`.
3. **Transparencia en UI (`AsistenteDeclaracion`)**:
   - Desglosar en el Paso 2: acumulado anual, pagos provisionales previos, límite inferior, cuota fija y tasa sobre excedente aplicados, dejando listo el resumen para captura en el portal DyP del SAT.

---

## Tópico 2: Timbrado Real de CFDI 4.0 con un PAC Autorizado

### Situación actual
- `SatCertificateService` ya valida y almacena de forma privada por usuario el **CSD real** (`.cer`, `.key`, contraseña cifrada y `csd_numero_serie`).
- La acción `Emitir Factura Global (CSD)` en `ListComprobanteFiscals.php` genera un registro y UUID local simulado, sin timbrado ante PAC.

### Cambios propuestos
1. **Generación y sellado de XML CFDI 4.0 (`CfdiBuilderService`)**:
   - Incorporar `phpcfdi/cfdi` (del mismo ecosistema ya instalado) para construir el XML CFDI 4.0 conforme al Anexo 20 del SAT.
   - Para **Factura Global**: incluir nodo `<cfdi:InformacionGlobal>` (`Periodicidad`, `Meses`, `Año`), `Receptor` `XAXX010101000` (`RegimenFiscalReceptor="616"`, `UsoCFDI="S01"`) y conceptos con clave `01010101` / unidad `ACT`.
   - Sellar el XML (`NoCertificado`, `Certificado`, `Sello`) usando el CSD real del usuario desde `SatCertificateService`.
2. **Capa de integración PAC (`PacProviderInterface`)**:
   - Configurar driver en `.env` (`SAT_PAC_DRIVER`, `SAT_PAC_SANDBOX=true`, credenciales del PAC).
   - Driver recomendado: **SW Sapien** o **Finkok** (reciben el XML ya sellado con el CSD del usuario y devuelven el `TimbreFiscalDigital` oficial).
   - Persistir el XML timbrado real en `storage/app/private/cfdis/users/{user_id}/{uuid}.xml` y actualizar el PDF (`cfdi-pdf.blade.php`) con el código QR oficial de verificación del SAT.
3. **Cancelación ante el SAT**:
   - Acción en `ComprobanteFiscalsTable` para cancelar CFDIs ante el PAC/SAT con motivo (`01`–`04`) y actualizar `estado_sat = 'cancelado'`.

---

## Recomendación de Orden de Implementación
1. **Primero Tópico 1 (Motor de Cálculo SAT)**: no requiere cuentas ni contratos externos con un PAC, corrige de inmediato las cifras para contribuyentes y despachos, y es 100% verificable con pruebas unitarias contra casos reales del Anexo 8 RMF.
2. **Segundo Tópico 2 (Timbrado con PAC)**: una vez definidas las credenciales sandbox del PAC elegido (Finkok, SW Sapien o Facturapi), se conecta sobre el CSD real que ya está operativo.
