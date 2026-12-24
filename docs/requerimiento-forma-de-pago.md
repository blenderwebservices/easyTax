--

# Requerimiento Funcional y Técnico: Sistema de Registro Pagado, Perfiles y Gestión Multi-RFC

## 1. Objetivo General

Implementar un sistema de registro, suscripción pagada y gestión multi-RFC en **EasyTax**. El modelo de negocio cobrará por **capacidad de RFCs gestionados** (esquema anual accesible) y **no** por el rol del usuario. Cualquier usuario registrado podrá administrar uno o múltiples RFCs según su plan activo.

## 2. Arquitectura de Perfiles vs. Suscripciones (Desacoplamiento)

* **Perfil de Usuario (`user_profile`):** Se captura en el registro únicamente para fines de analítica, segmentación comercial y personalización de la experiencia de usuario (ej. mostrar guías paso a paso y lenguaje simplificado a un *Contribuyente/Empresario*, o una vista directa y técnica a un *Contador/Despacho*). **No restringe el acceso a funciones ni la capacidad de agregar múltiples RFCs.**
* **Plan de Suscripción (`subscription_plan`):** Define el límite máximo de RFCs activos (`max_rfcs`) que la cuenta puede administrar simultáneamente, así como el acceso a módulos (declaraciones, gestión de CFDIs y bóveda de documentos).

## 3. Estructura de Planes y Cuotas Sugeridas (MXN)

Todos los planes incluyen las mismas herramientas base (cálculo/preparación de declaraciones, descarga y gestión de CFDIs, y repositorio de documentos fiscales). La diferencia radica en la cantidad de RFCs permitidos y herramientas de colaboración:

| Plan | RFCs Incluidos | Cuota Anual Sugerida (MXN) | Equivalente Mensual | Público Objetivo Típico |
| --- | --- | --- | --- | --- |
| **Personal** | 1 RFC | $1,190 / año | ~$99 / mes | Contribuyente independiente (RESICO, Sueldos, Actividad Empresarial). |
| **Emprendedor** *(Más popular)* | Hasta 5 RFCs | $2,990 / año | ~$249 / mes | Dueños de negocio (RFC personal + S.A.S./S.A. de C.V.), familias o contadores iniciando. |
| **Profesional** | Hasta 10 RFCs | $4,990 / año | ~$416 / mes | Contadores independientes o administradores de múltiples razones sociales. |
| **Despacho** | Hasta 25 RFCs *(+ adicionales)* | $8,990 / año | ~$749 / mes | Despachos contables. Permite comprar paquetes de +5 RFCs adicionales. |

*(Nota técnica: Configurar los precios y límites desde base de datos para permitir ajustes futuros o promociones sin redesplegar código).*

## 4. Flujo de Registro (Onboarding)

Basado en la referencia visual proporcionada, el formulario de creación de cuenta debe incluir los siguientes campos:

* **Correo electrónico*** (requerido, único, usado para notificaciones y recuperación).
* **RFC principal*** (requerido, validación de formato SAT 12 o 13 caracteres; puede fungir como identificador inicial o primer RFC registrado en el workspace).
* **Nombre completo*** (requerido).
* **Teléfono celular*** (requerido, formato 10 dígitos México).
* **País*** (por defecto: México).
* **Perfil de usuario (`¿Cuál es tu perfil?`)*** — Selector desplegable con opciones:
* *Contribuyente / Empresario* (autogestión)
* *Contador independiente*
* *Despacho contable*
* *Estudiante*


* **Código de distribuidor / referido** (opcional, útil para alianzas comerciales).
* **Contraseña*** (requerida, con reglas de seguridad).
* **Checkbox de Términos y Condiciones / Aviso de Privacidad*** (obligatorio).
* **Botón principal:** "Crear cuenta y continuar al pago" (o "Iniciar prueba / Contratar").



## 5. Sección de Precios en el Frontend (Landing Page)

Crear una sección pública de precios en la página principal de EasyTax con los siguientes elementos:

1. **Encabezado claro:** Explicar que todos los planes incluyen declaraciones, gestión de CFDIs y bóveda documental, pagando solo por los RFCs que necesites.
2. **Tarjetas de Planes (Pricing Cards):** Mostrar los 4 planes en una cuadrícula responsiva, destacando visualmente el plan **Emprendedor (Hasta 5 RFCs)** con una etiqueta de *"Más popular"*.
3. **Toggle de facturación (Opcional):** Mostrar el precio anual por defecto (con el desglose mensual equivalente debajo para reducir fricción psicológica).
4. **Botón de Contratación (CTA):** Cada tarjeta debe incluir un botón **"Contratar plan"** que redirija al formulario de registro pasando el `plan_id` seleccionado en la URL (ej. `/register?plan=emprendedor`) para preseleccionarlo automáticamente en el flujo de checkout.
5. **Nota aclaratoria al pie:** *"¿Eres contribuyente y manejas tu RFC personal y el de tu empresa? No necesitas ser contador; elige el plan según el número de RFCs que quieras administrar."*

## 6. Reglas de Negocio y Modelo de Datos (Backend)

* **Entidades principales:**
* `users`: `id`, `name`, `email`, `phone`, `country`, `profile_type` (enum: `taxpayer`, `accountant`, `firm`, `student`), `referral_code`, `password`.
* `plans`: `id`, `name`, `slug`, `max_rfcs`, `price_annual_mxn`, `price_monthly_mxn`, `features_json`, `is_active`.
* `subscriptions`: `id`, `user_id`, `plan_id`, `status` (`pending_payment`, `active`, `past_due`, `canceled`), `starts_at`, `ends_at`, `payment_provider_id` (Stripe / Mercado Pago / Conekta).
* `taxpayers` (RFCs gestionados): `id`, `owner_user_id`, `rfc`, `razon_social`, `regimen_fiscal`, `is_active`.


* **Validación de Cuota (Middleware / Policy):**
* Antes de permitir registrar un nuevo RFC en la tabla `taxpayers`, el sistema debe verificar: `count(user.active_taxpayers) < user.active_subscription.plan.max_rfcs`.
* Si el usuario alcanza el límite, mostrar un modal amigable invitándolo a hacer **upgrade** al siguiente plan pagando únicamente la diferencia prorrateada.


* **Experiencia según perfil (`profile_type`):**
* Si es `taxpayer`, activar por defecto un modo "Asistido" (tooltips explicativos en términos fiscales y checklist guiado).
* Si es `accountant` o `firm`, abrir directamente el selector rápido de RFCs (switcher en la barra superior) y tablas compactas de estatus fiscal por cliente.



## 7. Criterios de Aceptación

1. Un usuario registrado como *Contribuyente / Empresario* con el plan **Emprendedor** puede dar de alta y gestionar hasta 5 RFCs distintos sin restricciones de rol.
2. Al hacer clic en "Contratar plan" desde la sección de precios del frontend, el sistema conserva el plan elegido durante el registro y lo lleva al paso de pago.
3. El sistema bloquea la creación del RFC número $N+1$ cuando se alcanza el límite del plan y ofrece el botón directo de actualización de plan.

---

Sí, **Mercado Pago México permite cuentas para Persona Moral (incluyendo S.A.S.)**, y en **Stripe** puedes empezar a programar hoy mismo sin haber activado la cuenta fiscal.

Antes del requerimiento para Antigravity, aquí tienes la ruta práctica para resolver el tema fiscal y de cuentas:

### 1. Qué hacer con Mercado Pago (Persona Moral)

No conviene mezclar tu cuenta personal con la operación de EasyTax. Lo más limpio es crear una **cuenta nueva de tipo Empresa** usando un correo corporativo (ej. `pagos@axiacorehub.com`).

* **Requisitos habituales:** Acto constitutivo de la S.A.S. (de la Secretaría de Economía), Constancia de Situación Fiscal (CSF) de la empresa, INE del Administrador Único / Representante Legal y una **CLABE bancaria a nombre de la Persona Moral**.
* **Si la cuenta bancaria de la empresa aún no está lista:** Puedes salir a producción temporalmente con tu cuenta de Persona Física (siempre que declares esos ingresos y emitas tus CFDIs como Persona Física) y, cuando tengas la cuenta empresarial, solo reemplazas las llaves en el `.env` de EasyTax.

### 2. Qué hacer con Stripe (si aún no tienes cuenta)

* **Para desarrollar hoy:** Crea tu cuenta en Stripe y quédate en **Modo de Pruebas (Test Mode)**. Stripe te da llaves de prueba (`pk_test_...` y `sk_test_...`) de inmediato sin pedirte documentos fiscales ni cuenta bancaria. Con eso puedes dejar toda la integración lista en Antigravity.
* **Para producción:** Actívala directamente como **Persona Moral** en cuanto tengas la cuenta bancaria de la S.A.S. (Stripe es muy estricto con la coincidencia entre el RFC, la razón social y el titular de la cuenta bancaria).
* **Estrategia de lanzamiento:** Configura ambas pasarelas con interruptores (`feature flags`) en el `.env`. Así puedes lanzar EasyTax cobrando solo con Mercado Pago (`MERCADOPAGO_ENABLED=true`, `STRIPE_ENABLED=false`) y encender Stripe en cuanto quede verificado.

---

### Requerimiento adicional para Google Antigravity (Pasarelas de Pago)

Copia y pega este bloque como extensión del requerimiento anterior:

```markdown
## 8. Integración de Pasarelas de Pago (Stripe y Mercado Pago)

### 8.1 Arquitectura Desacoplada (Patrón Adapter / Strategy)
Implementar una capa de abstracción de pagos (`PaymentGatewayInterface`) para que el núcleo de suscripciones de EasyTax sea independiente del proveedor. Esto permitirá:
- Activar o desactivar cada pasarela de forma independiente mediante variables de entorno (`STRIPE_ENABLED`, `MERCADOPAGO_ENABLED`).
- Cambiar credenciales (ej. de cuenta de Persona Física a Persona Moral, o de Sandbox a Producción) modificando únicamente el archivo `.env`, sin alterar código.

### 8.2 Flujo en el Checkout (Frontend)
En el paso de pago posterior al registro (o al hacer upgrade de plan):
- Mostrar únicamente las pasarelas habilitadas en configuración.
- **Opción 1: Tarjeta de Crédito / Débito (Stripe)** — Ideal para cobros recurrentes automáticos y gestión de facturas/upgrades.
- **Opción 2: Mercado Pago (Tarjeta, SPEI, OXXO, Saldo MP)** — Ideal para usuarios en México que prefieren transferencia o pago en efectivo.

### 8.3 Especificaciones Técnicas por Pasarela
1. **Stripe:**
   - Usar **Stripe Checkout** (modo suscripción o pago anual) y **Stripe Customer Portal** para que el usuario gestione su método de pago y renovaciones.
   - Implementar endpoint de Webhook (`/webhooks/stripe`) verificando la firma (`Stripe-Signature`) para escuchar:
     - `checkout.session.completed` → Activar suscripción (`status = active`) y establecer `starts_at` / `ends_at`.
     - `invoice.paid` → Extender vigencia en renovaciones.
     - `customer.subscription.deleted` / `invoice.payment_failed` → Cambiar estado a `past_due` o `canceled`.
2. **Mercado Pago:**
   - Usar **Checkout Pro** (para pago anual único con tarjeta, SPEI u OXXO) o **Suscripciones (`preapproval`)**.
   - Implementar endpoint de Webhook (`/webhooks/mercadopago`) validando la notificación contra la API de Mercado Pago antes de activar la cuenta:
     - Si el pago es `approved` → Activar suscripción (`status = active`).
     - Si el pago es `pending` (ej. ficha de OXXO o SPEI en proceso) → Mantener suscripción en `pending_payment` y mostrar aviso al usuario de que su cuenta se activará al acreditarse el pago.

### 8.4 Actualización del Modelo de Datos
Extender la tabla `subscriptions` y crear una tabla `payments` para trazabilidad fiscal:
- **`subscriptions`:** agregar `payment_provider` (`stripe` | `mercadopago`), `provider_customer_id`, `provider_subscription_id`.
- **`payments`:** `id`, `user_id`, `subscription_id`, `payment_provider`, `provider_payment_id`, `amount_mxn`, `currency` (`MXN`), `status` (`pending`, `approved`, `failed`, `refunded`), `paid_at`, `raw_payload_json` (para auditoría y conciliación contable).

### 8.5 Variables de Entorno (.env)
Configurar soporte para:
- `STRIPE_ENABLED=false`
- `STRIPE_KEY=`
- `STRIPE_SECRET=`
- `STRIPE_WEBHOOK_SECRET=`
- `MERCADOPAGO_ENABLED=true`
- `MERCADOPAGO_PUBLIC_KEY=`
- `MERCADOPAGO_ACCESS_TOKEN=`
- `MERCADOPAGO_WEBHOOK_SECRET=`

```

Aquí tienes el bloque **9** listo para añadir al requerimiento en **Google Antigravity**, diseñado bajo las reglas de validación del **CFDI 4.0 del SAT** y con un modo híbrido (manual al inicio, automatizable con PAC después) para que no frene tu lanzamiento.

```markdown
## 9. Módulo de Facturación (CFDI 4.0) en Checkout y Portal de Usuario

### 9.1 Flujo en el Checkout (Frontend)
Para evitar fricción en la compra, los datos de facturación serán opcionales durante el pago:
- Incluir un checkbox **"Requiero factura (CFDI 4.0)"** (desmarcado por defecto).
- Si el usuario lo marca, desplegar el formulario de datos fiscales. Si el usuario ya capturó su RFC en el registro, prellenar ese campo automáticamente.
- Incluir un checkbox adicional **"Guardar estos datos para futuras renovaciones"**.
- Si el usuario no solicita factura en el checkout, mostrar un aviso claro: *"Podrás solicitar tu factura desde tu panel en 'Mis Pagos' hasta el último día del mes en curso."*

### 9.2 Campos Obligatorios y Validaciones CFDI 4.0
El formulario debe aplicar validaciones estrictas para evitar rechazos de timbrado del SAT:
1. **RFC***: Mayúsculas, sin espacios ni guiones. Validar longitud (12 caracteres = Persona Moral, 13 caracteres = Persona Física).
2. **Nombre o Razón Social***: Convertir automáticamente a mayúsculas. Mostrar texto de ayuda: *"Ingrésalo exactamente como aparece en tu Constancia de Situación Fiscal, sin régimen societario (ej. sin S.A. de C.V. o S.A.S.)"*.
3. **Código Postal fiscal***: Exactamente 5 dígitos numéricos (debe coincidir con la CSF).
4. **Régimen Fiscal***: Selector basado en el catálogo `c_RegimenFiscal` del SAT, **filtrado dinámicamente** según si el RFC ingresado es Persona Física (13 caracteres) o Persona Moral (12 caracteres).
5. **Uso de CFDI***: Selector basado en el catálogo `c_UsoCFDI` del SAT (valor por defecto: `G03 - Gastos en general`), filtrado según la compatibilidad con el Régimen Fiscal seleccionado.
6. **Correo de envío***: Prellenado con el email del usuario (editable para enviar copia al departamento contable).

### 9.3 Reglas de Negocio y Ventana de Facturación
- **Límite de mes calendario:** Un pago en estado `approved` solo puede solicitar factura si la fecha actual corresponde al mismo mes y año del pago (`paid_at`). Pasado el mes, el botón se deshabilita con el mensaje *"El periodo para facturar este pago (mes calendario) ha concluido"* (ya que el ingreso se integra en la factura global del mes).
- **Snapshot inmutable:** Al solicitar la factura de un pago, guardar una copia (snapshot) de los datos fiscales en la tabla `invoices`. Si el usuario edita después su perfil fiscal, las facturas históricas no deben alterarse.
- **Descarga en el portal:** En la sección **"Facturación y Pagos"** del dashboard, el usuario podrá ver el historial de pagos, solicitar factura (si está en plazo) y descargar los archivos **PDF y XML** una vez emitida.

### 9.4 Arquitectura de Emisión (Modo Manual → PAC Automático)
Implementar una interfaz `InvoicingProviderInterface` controlada por variable de entorno (`INVOICING_DRIVER=manual|facturapi|facturama`):
- **Modo `manual` (MVP / Lanzamiento):** Al aprobarse un pago con solicitud de factura, el sistema crea el registro en estado `pending_issue` y notifica por correo al administrador. En el panel de administración, el admin podrá ver los datos fiscales del pago y subir manualmente el `.xml` y `.pdf`, cambiando el estado a `issued` y enviándolos automáticamente al correo del cliente.
- **Modo `pac` (Automatización futura):** Conectar con un PAC (ej. Facturapi, Facturama o SW Sapien) para timbrar automáticamente al recibir el webhook de pago aprobado (`claveProdServ`: `81112100` o `43232400` - Servicios de software en la nube / SaaS, `claveUnidad`: `E48` - Unidad de servicio, `formaPago` mapeada según Stripe/Mercado Pago, `metodoPago`: `PUE`).

### 9.5 Actualización del Modelo de Datos
Agregar las siguientes tablas:
- **`billing_profiles`**: `id`, `user_id`, `rfc`, `legal_name`, `postal_code`, `tax_regime_code`, `cfdi_use_code`, `billing_email`, `is_default`, `created_at`, `updated_at`.
- **`invoices`**: `id`, `payment_id`, `user_id`, `status` (`pending_issue`, `issued`, `error`, `canceled`), `sat_uuid` (nullable), `series`, `folio`, `rfc_snapshot`, `legal_name_snapshot`, `postal_code_snapshot`, `tax_regime_snapshot`, `cfdi_use_snapshot`, `subtotal_mxn`, `iva_mxn`, `total_mxn`, `xml_path`, `pdf_path`, `issued_at`, `error_message`.

### 9.6 Criterios de Aceptación
1. El selector de Régimen Fiscal muestra solo regímenes de Persona Moral al ingresar un RFC de 12 caracteres, y solo de Persona Física al ingresar uno de 13.
2. Un usuario que pagó sin solicitar factura puede capturar sus datos fiscales en el portal y solicitarla dentro del mismo mes calendario; el sistema bloquea la solicitud si el pago es de un mes anterior.
3. En modo `manual`, al subir el XML y PDF desde el panel administrativo, el estatus cambia a `issued`, los archivos quedan descargables en la cuenta del usuario y se dispara el correo de notificación con ambos adjuntos.

```

Con el modo `manual` activado al inicio, puedes salir a cobrar con tu plataforma sin contratar un PAC desde el día uno y timbrar las primeras suscripciones directamente en el portal del SAT o tu facturador habitual, subiendo el XML/PDF en el panel de admin de EasyTax. ¿Quieres consolidar los 9 puntos en un solo archivo Markdown o Google Doc listo para tu repositorio, o así por bloques te funciona mejor para Antigravity?