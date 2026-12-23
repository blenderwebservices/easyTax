## Lineamientos Fiscales y Declaraciones SAT (easyTax)

### 1. Integraciones Oficiales vs. Alcance del Portal SAT

- **Descarga Masiva de CFDIs**: Se conecta directamente al WebService SOAP oficial del SAT mediante `phpcfdi/sat-ws-descarga-masiva` usando la e.Firma (FIEL) real del usuario almacenada de forma privada por usuario.
- **Validación de Certificados (FIEL y CSD)**: Se realiza criptográficamente con `phpcfdi/credentials` verificando formato X.509/PKCS#8, correspondencia `.cer`/`.key`, tipo de certificado, vigencia y coincidencia de RFC.
- **Emisión y Timbrado CFDI 4.0 (Factura Global)**: Para timbrado oficial ante el SAT se requiere integración vía API con un **PAC autorizado** utilizando el CSD del contribuyente.
- **Declaraciones Mensuales (DyP)**: El SAT **no expone un API/WebService público** para enviar declaraciones provisionales o definitivas directamente desde aplicaciones de terceros. La presentación oficial ocurre en el portal de *Declaraciones y Pagos* del SAT.

### 2. Reglas de Cálculo Fiscal (ISR e IVA)

- **RESICO (Personas Físicas)**:
  - Base en flujo de efectivo (ingresos efectivamente cobrados: PUE + Complementos de Pago / REP).
  - Aplicar la tabla mensual oficial de tasas (**1.00% a 2.50%** según ingresos cobrados), restando el ISR retenido por personas morales y compensaciones/estímulos aplicables.
- **Actividad Empresarial y Profesional**:
  - El cálculo provisional de ISR es **acumulativo desde enero hasta el mes declarado** (ingresos acumulados menos deducciones autorizadas acumuladas, PTU pagada y pérdidas fiscales).
  - Aplicar la **tarifa progresiva mensual acumulada del Art. 106 LISR**, restando pagos provisionales de meses anteriores y retenciones acumuladas.
- **IVA (Pago Definitivo Mensual)**:
  - Calcular por flujo de efectivo (actos cobrados al 16%, 8%, 0% y exentos): `IVA trasladado cobrado - IVA acreditable pagado - IVA retenido - saldos a favor de periodos anteriores`.
- **Comprobantes válidos**: Considerar únicamente CFDIs con `estado_sat = 'vigente'` (excluyendo cancelados) y validar `es_deducible = true` para deducciones.

### 3. Flujo de Declaración y Acuse

- El asistente de declaración debe generar la **hoja de trabajo exacta** alineada a los campos del portal del SAT (y exportables aplicables como `.txt` para DIOT), firmando la `cadena_original` con la e.Firma real del usuario cuando esté configurada.
- No presentar folios o líneas de captura generadas localmente como si hubieran sido recibidas por el WebService del SAT; habilitar el registro/adjunto del **Acuse de Recibo PDF** y **Línea de Captura** oficiales obtenidos del portal del SAT.

## Declaracion enviada al SAT

¿Qué espera y qué recibe el SAT en una declaración mensual real?

A diferencia de la Descarga Masiva de CFDIs (que sí tiene WebService SOAP oficial) o del timbrado de CFDI 4.0 (vía PAC autorizado), el SAT no ofrece un API/WebService público para presentar declaraciones mensuales directamente desde aplicaciones de terceros. El envío oficial se hace a través del portal de Declaraciones y Pagos (DyP) del SAT.

Cuando se presenta una declaración mensual real ante el SAT, el paquete de datos que se declara y firma contiene:

Encabezado e identificación

RFC del contribuyente, Ejercicio (año), Periodicidad (Mensual), Periodo (mes) y Tipo de declaración (Normal o Complementaria).

ISR (según el régimen)

RESICO (Personas Físicas): ingresos efectivamente cobrados del periodo (PUE + Complementos de Pago/REP), tasa mensual según tabla oficial (1.00% a 2.50%, no fija al 1.5%), ISR causado, ISR retenido por personas morales, compensaciones/estímulos y total a cargo o saldo a favor.
Actividad Empresarial y Profesional: es acumulativo de enero al mes que declaras (no aislado por mes). Requiere ingresos acumulados, deducciones autorizadas acumuladas (efectivamente pagadas + depreciación de inversiones), PTU/pérdidas fiscales, cálculo con la tarifa progresiva mensual acumulada del Art. 106 LISR (no 30% fijo), menos pagos provisionales de meses anteriores y retenciones acumuladas.

IVA (pago definitivo mensual)

Actos gravados cobrados (16%, 8%, 0% y exentos), IVA trasladado cobrado, IVA acreditable efectivamente pagado (con prorrateo si hay actos exentos), IVA retenido y acreditamiento de saldos a favor de periodos anteriores.

Firma y respuesta oficial del SAT

Se firma la cadena de la declaración con la e.Firma (FIEL).
El SAT devuelve el Acuse de Recibo (número de operación oficial y sello del SAT) y la Línea de Captura bancaria (20 dígitos + fecha límite de pago).
¿Cómo llevarlo a producción de forma real en easyTax?
Motor fiscal exacto + Hoja de trabajo para el portal del SAT (lo más sólido y permitido):
Ajustar el cálculo a las reglas reales del SAT (flujo de efectivo PUE/PPD, tabla RESICO 1%–2.5%, acumulado anual + tarifa Art. 106 LISR, saldos a favor de IVA) y generar la hoja de trabajo exacta campo por campo (e incluso el archivo .txt oficial para la DIOT), permitiendo subir el Acuse PDF y Línea de Captura reales emitidos por el SAT.
Timbrado real de Factura Global (CSD) con un PAC:
A diferencia de las declaraciones, emitir la Factura Global con el CSD sí tiene integración oficial vía API de un PAC autorizado (Finkok, SW Sapien, Facturama, Facturapi, etc.).
Automatización por navegador (RPA):
Algunos despachos automatizan el llenado en el portal web del SAT con la FIEL del cliente mediante navegador headless, aunque es frágil ante cambios del portal o CAPTCHAs del SAT.

Si quieres, podemos empezar por ajustar el motor de cálculo a las tablas oficiales del SAT (tarifa Art. 106 LISR, tabla RESICO y acumulado anual) o por integrar el timbrado real de CFDIs con un PAC.