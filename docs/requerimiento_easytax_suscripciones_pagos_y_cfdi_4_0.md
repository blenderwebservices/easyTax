# Requerimiento Funcional y Técnico: Sistema de Registro Pagado, Gestión Multi-RFC, Pasarelas de Pago y Facturación (CFDI 4.0)

**Aplicación:** EasyTax (`https://easytax.axiacorehub.com`)  
**Entorno de desarrollo:** Google Antigravity  

---

## 1. Objetivo General
Implementar un sistema de registro, suscripción pagada, gestión multi-RFC, pasarelas de pago (Stripe y Mercado Pago) y solicitud de factura (CFDI 4.0) en **EasyTax**. El modelo de negocio cobrará por **capacidad de RFCs gestionados** (esquema anual accesible) y **no** por el rol del usuario. Cualquier usuario registrado podrá administrar uno o múltiples RFCs según su plan activo.

---

## 2. Arquitectura de Perfiles vs. Suscripciones (Desacoplamiento)
* **Perfil de Usuario (`profile_type`):** Se captura en el registro únicamente para fines de analítica, segmentación comercial y personalización de la experiencia de usuario (ej. mostrar guías paso a paso y lenguaje simplificado a un *Contribuyente/Empresario*, o una vista directa y técnica a un *Contador/Despacho*). **No restringe el acceso a funciones ni la capacidad de agregar múltiples RFCs.**
* **Plan de Suscripción (`subscription_plan`):** Define el límite máximo de RFCs activos (`max_rfcs`) que la cuenta puede administrar simultáneamente, así como el acceso a módulos (declaraciones, gestión de CFDIs y bóveda de documentos).

---

## 3. Estructura de Planes y Cuotas Sugeridas (MXN)
Todos los planes incluyen las mismas herramientas base (cálculo/preparación de declaraciones, descarga y gestión de CFDIs, y repositorio de documentos fiscales). La diferencia radica en la cantidad de RFCs permitidos:

| Plan | RFCs Incluidos | Cuota Anual Sugerida | Equivalente Mensual | Público Objetivo Típico |
| :--- | :--- | :--- | :--- | :--- |
| **Personal** | 1 RFC | 1,190 MXN / año | ~99 MXN / mes | Contribuyente independiente (RESICO, Sueldos, Actividad Empresarial). |
| **Emprendedor** *(Más popular)* | Hasta 5 RFCs | 2,990 MXN / año | ~249 MXN / mes | Dueños de negocio (RFC personal + S.A.S./S.A. de C.V.), familias o contadores iniciando. |
| **Profesional** | Hasta 10 RFCs | 4,990 MXN / año | ~416 MXN / mes | Contadores independientes o administradores de múltiples razones sociales. |
| **Despacho** | Hasta 25 RFCs *(+ adicionales)* | 8,990 MXN / año | ~749 MXN / mes | Despachos contables. Permite comprar paquetes de +5 RFCs adicionales. |

*(Nota técnica: Configurar los precios y límites desde base de datos para permitir ajustes futuros o promociones sin redesplegar código).*

---

## 4. Flujo de Registro (Onboarding)
El formulario de creación de cuenta debe incluir los siguientes campos:
* **Correo electrónico*** (requerido, único, usado para notificaciones y recuperación).
* **RFC principal*** (requerido, validación de formato SAT 12 o 13 caracteres; funge como identificador inicial o primer RFC registrado en el workspace).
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
* **Botón principal:** "Crear cuenta y continuar al pago".

---

## 5. Sección de Precios en el Frontend (Landing Page)
Crear una sección pública de precios en la página principal de EasyTax con los siguientes elementos:
1. **Encabezado claro:** Explicar que todos los planes incluyen declaraciones, gestión de CFDIs y bóveda documental, pagando solo por los RFCs que se necesiten.
2. **Tarjetas de Planes (Pricing Cards):** Mostrar los 4 planes en una cuadrícula responsiva, destacando visualmente el plan **Emprendedor (Hasta 5 RFCs)** con una etiqueta de *"Más popular"*.
3. **Desglose de precio:** Mostrar el precio anual por defecto con el equivalente mensual debajo para reducir fricción psicológica.
4. **Botón de Contratación (CTA):** Cada tarjeta debe incluir un botón **"Contratar plan"** que redirija al formulario de registro pasando el `plan_id` o `slug` en la URL (ej. `/register?plan=emprendedor`) para preseleccionarlo automáticamente en el checkout.
5. **Nota aclaratoria al pie:** *"¿Eres contribuyente y manejas tu RFC personal y el de tu empresa? No necesitas ser contador; elige el plan según el número de RFCs que quieras administrar."*

---

## 6. Reglas de Negocio y Experiencia por Perfil (Backend / UI)
* **Validación de Cuota (Middleware / Policy):**
  * Antes de permitir registrar un nuevo RFC en la tabla `taxpayers`, el sistema debe verificar: `count(user.active_taxpayers) < user.active_subscription.plan.max_rfcs`.
  * Si el usuario alcanza el límite, mostrar un modal amigable invitándolo a hacer **upgrade** al siguiente plan pagando únicamente la diferencia prorrateada.
* **Experiencia según perfil (`profile_type`):**
  * Si es `taxpayer`, activar por defecto un modo "Asistido" (tooltips explicativos en términos fiscales y checklist guiado).
  * Si es `accountant` o `firm`, abrir directamente el selector rápido de RFCs (switcher en la barra superior) y tablas compactas de estatus fiscal por cliente.

---

## 7. Integración de Pasarelas de Pago (Stripe y Mercado Pago)

### 7.1 Arquitectura Desacoplada (Patrón Adapter / Strategy)
Implementar una capa de abstracción de pagos (`PaymentGatewayInterface`) para que el núcleo de suscripciones de EasyTax sea independiente del proveedor. Esto permitirá:
* Activar o desactivar cada pasarela de forma independiente mediante variables de entorno (`STRIPE_ENABLED`, `MERCADOPAGO_ENABLED`).
* Cambiar credenciales (ej. de cuenta de Persona Física a Persona Moral, o de Sandbox a Producción) modificando únicamente el archivo `.env`, sin alterar código.

### 7.2 Flujo en el Checkout (Frontend)
En el paso de pago posterior al registro (o al hacer upgrade de plan):
* Mostrar únicamente las pasarelas habilitadas en configuración.
* **Opción 1: Tarjeta de Crédito / Débito (Stripe)** — Cobros recurrentes automáticos y portal de gestión de suscripción.
* **Opción 2: Mercado Pago (Tarjeta, SPEI, OXXO, Saldo MP)** — Ideal para usuarios en México que prefieren transferencia o pago en efectivo.

### 7.3 Especificaciones Técnicas por Pasarela
1. **Stripe:**
   * Usar **Stripe Checkout** (modo suscripción o pago anual) y **Stripe Customer Portal** para que el usuario gestione su método de pago y renovaciones.
   * Implementar endpoint de Webhook (`/webhooks/stripe`) verificando la firma (`Stripe-Signature`) para escuchar:
     * `checkout.session.completed` → Activar suscripción (`status = active`) y establecer `starts_at` / `ends_at`.
     * `invoice.paid` → Extender vigencia en renovaciones.
     * `customer.subscription.deleted` / `invoice.payment_failed` → Cambiar estado a `past_due` o `canceled`.
2. **Mercado Pago:**
   * Usar **Checkout Pro** (para pago anual único con tarjeta, SPEI u OXXO) o **Suscripciones (`preapproval`)**.
   * Implementar endpoint de Webhook (`/webhooks/mercadopago`) validando la notificación contra la API de Mercado Pago antes de activar la cuenta:
     * Si el pago es `approved` → Activar suscripción (`status = active`).
     * Si el pago es `pending` (ej. ficha de OXXO o SPEI en proceso) → Mantener suscripción en `pending_payment` y mostrar aviso al usuario de que su cuenta se activará al acreditarse el pago.

---

## 8. Módulo de Facturación (CFDI 4.0) en Checkout y Portal de Usuario

### 8.1 Flujo en el Checkout (Frontend)
* Incluir un checkbox **"Requiero factura (CFDI 4.0)"** (desmarcado por defecto).
* Si el usuario lo marca, desplegar el formulario de datos fiscales (prellenando el RFC si ya fue capturado en el registro).
* Incluir un checkbox adicional **"Guardar estos datos para futuras renovaciones"**.
* Si el usuario no solicita factura en el checkout, mostrar el aviso: *"Podrás solicitar tu factura desde tu panel en 'Mis Pagos' hasta el último día del mes en curso."*

### 8.2 Campos Obligatorios y Validaciones CFDI 4.0
1. **RFC***: Mayúsculas, sin espacios ni guiones. Validar longitud (12 caracteres = Persona Moral, 13 caracteres = Persona Física).
2. **Nombre o Razón Social***: Convertir automáticamente a mayúsculas. Texto de ayuda: *"Ingrésalo exactamente como aparece en tu Constancia de Situación Fiscal, sin régimen societario (ej. sin S.A. de C.V. o S.A.S.)"*.
3. **Código Postal fiscal***: Exactamente 5 dígitos numéricos.
4. **Régimen Fiscal***: Selector basado en el catálogo `c_RegimenFiscal` del SAT, **filtrado dinámicamente** según si el RFC es Persona Física (13 caracteres) o Persona Moral (12 caracteres).
5. **Uso de CFDI***: Selector basado en el catálogo `c_UsoCFDI` del SAT (valor por defecto: `G03 - Gastos en general`), filtrado según compatibilidad con el Régimen Fiscal.
6. **Correo de envío***: Prellenado con el email del usuario (editable).

### 8.3 Reglas de Negocio y Ventana de Facturación
* **Límite de mes calendario:** Un pago en estado `approved` solo puede solicitar factura si la fecha actual corresponde al mismo mes y año de `paid_at`. Pasado el mes, deshabilitar el botón con el mensaje *"El periodo para facturar este pago (mes calendario) ha concluido"*.
* **Snapshot inmutable:** Al solicitar la factura de un pago, guardar una copia (snapshot) de los datos fiscales en la tabla `invoices` para que futuras ediciones del perfil fiscal no alteren facturas históricas.
* **Descarga en el portal:** En **"Facturación y Pagos"** del dashboard, el usuario podrá ver su historial, solicitar factura (si está en plazo) y descargar los archivos **PDF y XML**.

### 8.4 Arquitectura de Emisión (Modo Manual → PAC Automático)
Implementar una interfaz `InvoicingProviderInterface` controlada por variable de entorno (`INVOICING_DRIVER=manual|facturapi|facturama`):
* **Modo `manual` (MVP / Lanzamiento):** Al aprobarse un pago con solicitud de factura, el sistema crea el registro en estado `pending_issue` y notifica por correo al administrador. Desde el panel administrativo, el admin sube el `.xml` y `.pdf`, cambiando el estado a `issued` y enviándolos automáticamente al cliente.
* **Modo `pac` (Automatización futura):** Conectar con un PAC para timbrar automáticamente al recibir el webhook de pago aprobado (`claveProdServ`: `81112100` o `43232400`, `claveUnidad`: `E48`, `metodoPago`: `PUE`).

---

## 9. Modelo de Datos Consolidado y Variables de Entorno

### 9.1 Entidades Principales
* **`users`**: `id`, `name`, `email`, `phone`, `country`, `profile_type` (`taxpayer`, `accountant`, `firm`, `student`), `referral_code`, `password`.
* **`plans`**: `id`, `name`, `slug`, `max_rfcs`, `price_annual_mxn`, `price_monthly_mxn`, `features_json`, `is_active`.
* **`subscriptions`**: `id`, `user_id`, `plan_id`, `status` (`pending_payment`, `active`, `past_due`, `canceled`), `payment_provider` (`stripe` | `mercadopago`), `provider_customer_id`, `provider_subscription_id`, `starts_at`, `ends_at`.
* **`taxpayers`** (RFCs gestionados): `id`, `owner_user_id`, `rfc`, `razon_social`, `regimen_fiscal`, `is_active`.
* **`payments`**: `id`, `user_id`, `subscription_id`, `payment_provider`, `provider_payment_id`, `amount_mxn`, `currency` (`MXN`), `status` (`pending`, `approved`, `failed`, `refunded`), `paid_at`, `raw_payload_json`.
* **`billing_profiles`**: `id`, `user_id`, `rfc`, `legal_name`, `postal_code`, `tax_regime_code`, `cfdi_use_code`, `billing_email`, `is_default`, `created_at`, `updated_at`.
* **`invoices`**: `id`, `payment_id`, `user_id`, `status` (`pending_issue`, `issued`, `error`, `canceled`), `sat_uuid`, `series`, `folio`, `rfc_snapshot`, `legal_name_snapshot`, `postal_code_snapshot`, `tax_regime_snapshot`, `cfdi_use_snapshot`, `subtotal_mxn`, `iva_mxn`, `total_mxn`, `xml_path`, `pdf_path`, `issued_at`, `error_message`.

### 9.2 Variables de Entorno (`.env`)
```env
# Pasarelas de Pago
STRIPE_ENABLED=false
STRIPE_KEY=
STRIPE_SECRET=
STRIPE_WEBHOOK_SECRET=

MERCADOPAGO_ENABLED=true
MERCADOPAGO_PUBLIC_KEY=
MERCADOPAGO_ACCESS_TOKEN=
MERCADOPAGO_WEBHOOK_SECRET=

# Facturación CFDI 4.0
INVOICING_DRIVER=manual
```

---

## 10. Criterios de Aceptación Globales
1. Un usuario registrado como *Contribuyente / Empresario* con el plan **Emprendedor** puede dar de alta y gestionar hasta 5 RFCs distintos sin restricciones de rol.
2. Al hacer clic en "Contratar plan" desde la sección de precios del frontend, el sistema conserva el plan elegido durante el registro y lo lleva al checkout con las pasarelas habilitadas.
3. El sistema bloquea la creación del RFC número $N+1$ cuando se alcanza el límite del plan y ofrece el botón directo de actualización de plan.
4. Al activar/desactivar `STRIPE_ENABLED` o `MERCADOPAGO_ENABLED` en el `.env`, el checkout refleja el cambio sin errores ni despliegues de código.
5. El selector de Régimen Fiscal filtra automáticamente por Persona Moral (RFC 12 caracteres) o Persona Física (RFC 13 caracteres).
6. Un usuario que pagó sin solicitar factura puede solicitarla desde el portal dentro del mismo mes calendario; el sistema bloquea la solicitud si el pago es de un mes anterior.
7. En modo `manual`, al subir el XML y PDF desde el panel administrativo, el estatus cambia a `issued`, los archivos quedan descargables en la cuenta del usuario y se envía el correo con ambos adjuntos.