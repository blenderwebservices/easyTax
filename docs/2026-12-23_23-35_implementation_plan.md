# Plan de Implementación: Suscripciones, Multi-RFC, Pasarelas de Pago y Facturación CFDI 4.0

**Fecha:** 2026-12-23 23:35  
**Base:** [requerimiento_easytax_suscripciones_pagos_y_cfdi_4_0.md](file:///Users/franciscogomezbarragan/Herd/easyTax/docs/requerimiento_easytax_suscripciones_pagos_y_cfdi_4_0.md)  
**Aplicación:** easyTax (Laravel 13 + Filament 5 + Livewire)

---

## Arquitectura y Decisiones Clave

1. **Desacoplamiento Perfil vs. Suscripción**:
   - `users.profile_type` (`taxpayer`, `accountant`, `firm`, `student`) solo personaliza la experiencia de UI (modo asistido vs. switcher rápido de RFCs y tablas compactas). Nunca restringe funcionalidad ni el número de RFCs.
   - La capacidad de RFCs proviene exclusivamente de `subscriptions -> plans.max_rfcs`.
2. **Transición segura a Multi-RFC (`taxpayers`)**:
   - Actualmente `ComprobanteFiscal`, `DeclaracionMensual`, `SincronizacionSat` y certificados FIEL/CSD viven en `users` / `user_id`.
   - Se introduce `taxpayers` (con `owner_user_id`, certificados FIEL/CSD, `rfc`, `razon_social`, `regimen_fiscal`, `codigo_postal`, `curp`) y una columna nullable `taxpayer_id` en `comprobantes_fiscales`, `declaraciones_mensuales` y `sincronizaciones_sat` (con backfill automático del RFC principal de cada usuario existente para mantener 100% compatibilidad hacia atrás).
   - El `TaxpayerContextService` gestionará el `active_taxpayer_id` en sesión con un switcher en la barra superior de Filament.
3. **Pasarelas de Pago desacopladas (`PaymentGatewayInterface`)**:
   - `StripeGateway` y `MercadoPagoGateway` habilitados independientemente mediante `.env` (`STRIPE_ENABLED`, `MERCADOPAGO_ENABLED`), con verificación criptográfica de webhooks y manejo idempotente de eventos.
4. **Facturación CFDI 4.0 (`InvoicingProviderInterface`)**:
   - Driver configurable (`INVOICING_DRIVER=manual|pac`), iniciando con flujo `manual` (solicitud con snapshot inmutable + validación de mes calendario + carga de XML/PDF por admin + envío por correo) y listo para conectar con un PAC (como Digifact) sin cambiar el núcleo.

---

## Fase 1: Modelo de Datos, Catálogos SAT y Seeder de Planes

1. **Configuración y `.env.example`**:
   - Crear `config/payments.php` (`stripe`, `mercadopago`, `invoicing_driver`).
   - Actualizar `.env.example` con `STRIPE_*`, `MERCADOPAGO_*` e `INVOICING_DRIVER=manual`.
2. **Migraciones**:
   - `add_onboarding_fields_to_users_table`: `phone` (10 dígitos), `country` (default `'MX'`), `profile_type` (`taxpayer|accountant|firm|student`), `referral_code`, `terms_accepted_at`, `is_admin` (boolean).
   - `create_plans_table`: `name`, `slug` (unique), `max_rfcs`, `allows_extra_rfcs` (boolean), `price_annual_mxn`, `price_monthly_mxn`, `features_json`, `is_popular`, `is_active`, `sort_order`.
   - `create_taxpayers_table`: `owner_user_id`, `rfc` (13), `razon_social`, `regimen_fiscal`, `curp`, `codigo_postal`, `sat_sync_connected`, `sat_last_synced_at`, campos `fiel_*` y `csd_*`, `is_active`.
   - `add_taxpayer_id_to_fiscal_tables`: agregar `taxpayer_id` (nullable + FK) a `comprobantes_fiscales`, `declaraciones_mensuales` y `sincronizaciones_sat`.
   - `create_subscriptions_table`: `user_id`, `plan_id`, `status` (`pending_payment|active|past_due|canceled`), `payment_provider` (`stripe|mercadopago`), `provider_customer_id`, `provider_subscription_id`, `extra_rfcs_count`, `starts_at`, `ends_at`.
   - `create_payments_table`: `user_id`, `subscription_id`, `payment_provider`, `provider_payment_id` (unique por proveedor), `amount_mxn`, `currency` (`MXN`), `status` (`pending|approved|failed|refunded`), `paid_at`, `raw_payload_json`.
   - `create_billing_profiles_table`: `user_id`, `rfc`, `legal_name`, `postal_code`, `tax_regime_code`, `cfdi_use_code`, `billing_email`, `is_default`.
   - `create_invoices_table`: `payment_id`, `user_id`, `status` (`pending_issue|issued|error|canceled`), `sat_uuid`, `series`, `folio`, `rfc_snapshot`, `legal_name_snapshot`, `postal_code_snapshot`, `tax_regime_snapshot`, `cfdi_use_snapshot`, `billing_email_snapshot`, `subtotal_mxn`, `iva_mxn`, `total_mxn`, `xml_path`, `pdf_path`, `issued_at`, `error_message`.
3. **Seeder `PlanSeeder`**:
   - Sembrar desde BD los 4 planes: **Personal** (1 RFC, \$1,190), **Emprendedor** (5 RFCs, \$2,990, `is_popular = true`), **Profesional** (10 RFCs, \$4,990) y **Despacho** (25 RFCs + paquetes de +5, \$8,990).
4. **Catálogos SAT CFDI 4.0 (`App\Services\SatCatalogsService`)**:
   - Catálogo `c_RegimenFiscal` segmentado por **Persona Física (RFC 13)** y **Persona Moral (RFC 12)**, y catálogo `c_UsoCFDI` filtrado por compatibilidad de régimen (default `G03`).

---

## Fase 2: Precios en Frontend, Onboarding y Checkout

1. **Sección de Precios en Frontend (`resources/views/landing.blade.php`)**:
   - Cuadrícula responsiva con los 4 planes leídos dinámicamente desde `Plan::active()`.
   - Destacar **Emprendedor (Hasta 5 RFCs)** con badge *"Más popular"*.
   - Mostrar cuota anual + equivalente mensual debajo, nota aclaratoria al pie sobre uso personal/empresarial y botón **"Contratar plan"** hacia `/register?plan={slug}`.
2. **Registro / Onboarding (`/register` — Livewire/Blade)**:
   - Campos: `email`, `rfc` (12/13 chars validado), `name`, `phone` (10 dígitos MX), `country` (default México), `profile_type`, `referral_code` (opcional), `password`, checkbox obligatorio de Términos y Aviso de Privacidad.
   - Al enviar: crea `User`, crea su primer `Taxpayer` con el RFC principal, inicia sesión y redirige al Checkout (`/checkout?plan={slug}`).
3. **Checkout + Facturación CFDI 4.0 (`/checkout`)**:
   - Muestra únicamente las pasarelas activas (`STRIPE_ENABLED`, `MERCADOPAGO_ENABLED`).
   - Checkbox **"Requiero factura (CFDI 4.0)"**: despliega formulario con validación estricta (RFC 12/13 mayúsculas, Razón Social sin régimen societario, CP 5 dígitos, Régimen Fiscal filtrado por longitud de RFC, Uso CFDI compatible, correo de envío) y checkbox **"Guardar estos datos para futuras renovaciones"** (`billing_profiles`).
   - Aviso si no solicita factura: *"Podrás solicitar tu factura desde tu panel en 'Mis Pagos' hasta el último día del mes en curso."*

---

## Fase 3: Pasarelas de Pago (Stripe y Mercado Pago) y Webhooks

1. **Abstracción (`App\Contracts\PaymentGatewayInterface`)**:
   - Métodos: `createCheckoutSession(User $user, Plan $plan, Subscription $subscription, array $options): string` (URL de redirección) y `handleWebhook(Request $request): WebhookResult`.
   - `PaymentGatewayFactory`: resuelve `stripe` o `mercadopago` validando flags de `.env`.
2. **Stripe (`StripeGateway`)**:
   - Instala `stripe/stripe-php`.
   - Crea sesión de Stripe Checkout (suscripción anual o pago anual) + acceso a Stripe Customer Portal.
   - Webhook `POST /webhooks/stripe` (sin CSRF): valida firma `Stripe-Signature`, procesa `checkout.session.completed`, `invoice.paid`, `customer.subscription.deleted`, `invoice.payment_failed`.
3. **Mercado Pago (`MercadoPagoGateway`)**:
   - Instala `mercadopago/dx-php` (o cliente HTTP oficial).
   - Crea preferencia Checkout Pro (tarjeta, SPEI, OXXO, saldo MP).
   - Webhook `POST /webhooks/mercadopago` (sin CSRF): consulta el pago directamente en la API de Mercado Pago antes de actualizar `payments.status` y activar (`approved`) o mantener en `pending_payment` (`pending` para SPEI/OXXO).
4. **Activación Idempotente (`SubscriptionActivationService`)**:
   - Al aprobarse un pago: activa suscripción (`starts_at`, `ends_at = +1 year`), registra `Payment`, y si el usuario marcó factura en checkout, crea `Invoice` (`pending_issue`) con snapshot inmutable y dispara notificación al admin.

---

## Fase 4: Multi-RFC, Validación de Cuota y UX por Perfil en Filament

1. **Contexto Multi-RFC (`TaxpayerContextService`) + Switcher en Topbar**:
   - Hook en `AdminPanelProvider` para mostrar el selector rápido de RFC activo (especialmente destacado para `accountant` / `firm`).
   - Middleware/Policy `EnsureActiveSubscription` y `TaxpayerPolicy`:
     - Valida `activeTaxpayersCount < activeSubscription->maxAllowedRfcs()`.
     - Si alcanza el límite, bloquea el alta del RFC $N+1$ y muestra modal de **Upgrade de Plan** con cálculo de diferencia prorrateada.
2. **Recurso `TaxpayerResource` (Mis RFCs / Clientes)**:
   - CRUD para dar de alta RFCs adicionales dentro del límite del plan, configurar su FIEL/CSD y consultar su estatus fiscal en tabla compacta.
   - Adaptar `SatCertificateService`, `SatDescargaMasivaService`, `FiscalDashboardService` y `AsistenteDeclaracion` para operar sobre el `Taxpayer` activo.
3. **Experiencia por `profile_type`**:
   - `taxpayer` / `student`: activa por defecto guías paso a paso y tooltips explicativos.
   - `accountant` / `firm`: vista directa técnica, switcher en barra superior y tabla compacta por RFC.

---

## Fase 5: Módulo "Facturación y Pagos" y Emisión Manual / PAC

1. **Interfaz `InvoicingProviderInterface`**:
   - `ManualInvoicingProvider` (`INVOICING_DRIVER=manual`) y `PacInvoicingProvider` (listo para Digifact en fase posterior).
2. **Página Usuario `MisPagos` (`Facturación y Pagos`)**:
   - Lista de `payments` del usuario, estado de suscripción, botón a Stripe Customer Portal (si aplica), botón **"Solicitar Factura (CFDI 4.0)"** habilitado **únicamente si `now()->isSameMonth($payment->paid_at)`**; pasado el mes, deshabilitado con el mensaje oficial de cierre de mes calendario.
   - Al solicitar factura: crea `Invoice` con snapshot inmutable de los datos fiscales y `subtotal = round(total / 1.16, 2)`, `iva = total - subtotal`.
   - Botones de descarga segura de **XML** y **PDF** cuando `status === 'issued'`.
3. **Panel Administrativo de Facturas (`InvoiceResource` para `is_admin`)**:
   - Bandeja de facturas `pending_issue` con notificación por correo al administrador.
   - Acción **"Cargar XML y PDF Timbrados"**: valida/guarda ambos archivos en disco privado, cambia estado a `issued`, registra `sat_uuid` y `issued_at`, y envía correo automático al cliente con ambos adjuntos.

---

## Fase 6: Verificación y Pruebas Automatizadas

- **Unit tests**: `SatCatalogsServiceTest` (filtrado Física/Moral y compatibilidad UsoCFDI), `SubscriptionQuotaTest` (límites 1, 5, 10, 25 + upgrade), `InvoiceWindowTest` (límite de mes calendario y snapshot inmutable).
- **Feature tests**: flujo `/register?plan=emprendedor` → `/checkout`, webhooks firmados de Stripe y Mercado Pago (idempotencia, `approved` vs `pending`), bloqueo de RFC $N+1$, cambio dinámico de `.env` (`STRIPE_ENABLED` / `MERCADOPAGO_ENABLED`), solicitud tardía de factura y carga de XML/PDF en modo `manual` con envío de correo (`Mail::fake()`).
