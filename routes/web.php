<?php

use App\Http\Controllers\DocumentoFiscalController;
use App\Livewire\Auth\RegisterOnboarding;
use App\Livewire\Checkout\PlanCheckout;
use App\Models\ComprobanteFiscal;
use App\Models\DeclaracionMensual;
use App\Models\Invoice;
use App\Models\Plan;
use App\Models\User;
use App\Services\Payments\MercadoPagoGateway;
use App\Services\Payments\StripeGateway;
use App\Services\TaxpayerContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

// Landing page pública con planes de suscripción
Route::get('/', function () {
    $plans = Schema::hasTable('plans') ? Plan::active()->get() : collect();

    return view('landing', compact('plans'));
});

Route::get('/register', RegisterOnboarding::class)->name('register');

Route::get('/aviso-de-privacidad', function () {
    return view('legal.document', [
        'title' => 'Aviso de Privacidad',
        'updatedAt' => 'Diciembre 2026',
        'sections' => [
            [
                'heading' => '1. Responsable del tratamiento',
                'body' => 'AxiaCore Hub S.A.S. de C.V. (operador de easyTax) es responsable del uso y protección de sus datos personales y fiscales conforme a la Ley Federal de Protección de Datos Personales en Posesión de los Particulares (LFPDPPP).',
            ],
            [
                'heading' => '2. Datos recabados y finalidad',
                'body' => 'Recabamos nombre, correo electrónico, teléfono, RFC, datos de facturación CFDI 4.0 y, cuando el usuario los carga voluntariamente, certificados FIEL y CSD exclusivamente para autenticar descargas ante el SAT, calcular declaraciones, emitir comprobantes y gestionar su suscripción.',
            ],
            [
                'heading' => '3. Derechos ARCO y contacto',
                'body' => 'Puede ejercer sus derechos de Acceso, Rectificación, Cancelación u Oposición enviando un correo a soporte@easytax.axiacorehub.com.',
            ],
        ],
    ]);
})->name('legal.privacy');

Route::get('/terminos-de-servicio', function () {
    return view('legal.document', [
        'title' => 'Términos de Servicio',
        'updatedAt' => 'Diciembre 2026',
        'sections' => [
            [
                'heading' => '1. Alcance del servicio',
                'body' => 'easyTax provee herramientas tecnológicas para descarga masiva de CFDIs del SAT, cálculo fiscal orientativo y gestión administrativa por capacidad de RFCs contratados.',
            ],
            [
                'heading' => '2. Suscripciones y facturación',
                'body' => 'Los planes son anuales en MXN y limitan el número de RFCs activos según el plan elegido. La factura CFDI 4.0 de cualquier pago aprobado puede solicitarse en el checkout o desde Mis Pagos dentro del mismo mes calendario del pago.',
            ],
            [
                'heading' => '3. Responsabilidad del contribuyente',
                'body' => 'El usuario es responsable de la veracidad de sus credenciales ante el SAT y de validar sus cifras antes de presentar declaraciones definitivas.',
            ],
        ],
    ]);
})->name('legal.terms');

Route::get('/politica-de-seguridad', function () {
    return view('legal.document', [
        'title' => 'Política de Seguridad',
        'updatedAt' => 'Diciembre 2026',
        'sections' => [
            [
                'heading' => '1. Cifrado AES-256',
                'body' => 'Todas las contraseñas de llaves privadas (.key) de e.Firma y CSD se cifran con AES-256-CBC antes de almacenarse en base de datos. Nunca se guardan ni registran contraseñas en texto plano.',
            ],
            [
                'heading' => '2. Aislamiento estricto por usuario y RFC',
                'body' => 'Los archivos .cer, .key y XMLs descargados se almacenan en directorios privados fuera de la raíz pública web, aislados por usuario y contribuyente.',
            ],
            [
                'heading' => '3. Pagos delegados PCI-DSS',
                'body' => 'easyTax no almacena números de tarjeta; los cobros se procesan directamente en Stripe y Mercado Pago bajo cifrado TLS.',
            ],
        ],
    ]);
})->name('legal.security');

Route::middleware('auth')->group(function () {
    Route::get('/checkout', PlanCheckout::class)->name('checkout.index');

    Route::post('/admin/switch-taxpayer', function (Request $request, TaxpayerContextService $context) {
        $validated = $request->validate([
            'taxpayer_id' => ['required', 'integer'],
        ]);

        $context->setActiveTaxpayer($request->user(), (int) $validated['taxpayer_id']);

        return back();
    })->name('admin.switch-taxpayer');

    Route::get('/invoices/{invoice}/xml', function (Invoice $invoice) {
        abort_unless($invoice->user_id === Auth::id() || Auth::user()->is_admin, 403);
        abort_unless($invoice->xml_path && Storage::disk('local')->exists($invoice->xml_path), 404);

        return response(Storage::disk('local')->get($invoice->xml_path), 200, [
            'Content-Type' => 'application/xml',
            'Content-Disposition' => 'attachment; filename="CFDI-'.($invoice->sat_uuid ?: $invoice->id).'.xml"',
        ]);
    })->name('invoices.download.xml');

    Route::get('/invoices/{invoice}/pdf', function (Invoice $invoice) {
        abort_unless($invoice->user_id === Auth::id() || Auth::user()->is_admin, 403);
        abort_unless($invoice->pdf_path && Storage::disk('local')->exists($invoice->pdf_path), 404);

        return response(Storage::disk('local')->get($invoice->pdf_path), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="CFDI-'.($invoice->sat_uuid ?: $invoice->id).'.pdf"',
        ]);
    })->name('invoices.download.pdf');
});

Route::post('/webhooks/stripe', function (Request $request, StripeGateway $gateway) {
    try {
        return response()->json($gateway->handleWebhook($request));
    } catch (Throwable $e) {
        return response()->json(['error' => $e->getMessage()], 400);
    }
})->name('webhooks.stripe');

Route::post('/webhooks/mercadopago', function (Request $request, MercadoPagoGateway $gateway) {
    return response()->json($gateway->handleWebhook($request));
})->name('webhooks.mercadopago');

// Acceso Demo Rápido de 1 clic al panel Filament
Route::get('/demo-login', function () {
    $user = User::where('email', 'juan.perez@easytax.mx')->first();
    if (! $user) {
        $user = User::first();
    }
    Auth::login($user);

    return redirect('/admin');
})->name('demo.login');

// Acuse oficial de recibo del SAT (PDF / Imprimible)
Route::get('/acuse-sat/{id}', function ($id) {
    $declaracion = DeclaracionMensual::with('user')->findOrFail($id);

    return view('sat.acuse', compact('declaracion'));
})->name('acuse.sat');

// Representación impresa oficial de CFDI 4.0 (PDF / Imprimible)
Route::get('/cfdi/{id}/pdf', function ($id) {
    $cfdi = ComprobanteFiscal::with('user')->findOrFail($id);

    return view('sat.cfdi-pdf', compact('cfdi'));
})->name('cfdi.pdf');

// Descarga de archivo XML CFDI 4.0 (real si fue descargado del SAT, o generado para registros demo)
Route::get('/cfdi/{id}/xml', function ($id) {
    $cfdi = ComprobanteFiscal::with('user')->findOrFail($id);

    if (! empty($cfdi->archivo_xml) && Storage::disk('local')->exists($cfdi->archivo_xml)) {
        $xml = Storage::disk('local')->get($cfdi->archivo_xml);

        return response($xml, 200, [
            'Content-Type' => 'application/xml',
            'Content-Disposition' => "attachment; filename=\"CFDI-{$cfdi->uuid}.xml\"",
        ]);
    }

    $xml = <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<cfdi:Comprobante xmlns:cfdi="http://www.sat.gob.mx/cfd/4" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
    Version="4.0" Serie="{$cfdi->serie}" Folio="{$cfdi->folio}" Fecha="{$cfdi->fecha_emision->format('Y-m-d\TH:i:s')}"
    FormaPago="{$cfdi->forma_pago}" SubTotal="{$cfdi->subtotal}" Descuento="{$cfdi->descuento}"
    Moneda="MXN" Total="{$cfdi->total}" TipoDeComprobante="I" MetodoPago="{$cfdi->metodo_pago}"
    LugarExpedicion="06600">
    <cfdi:Emisor Rfc="{$cfdi->emisor_rfc}" Nombre="{$cfdi->emisor_nombre}" RegimenFiscal="612"/>
    <cfdi:Receptor Rfc="{$cfdi->receptor_rfc}" Nombre="{$cfdi->receptor_nombre}" UsoCFDI="{$cfdi->uso_cfdi}" DomicilioFiscalReceptor="03100" RegimenFiscalReceptor="601"/>
    <cfdi:Conceptos>
        <cfdi:Concepto ClaveProdServ="80141600" Cantidad="1" ClaveUnidad="E48" Descripcion="{$cfdi->concepto_principal}" ValorUnitario="{$cfdi->subtotal}" Importe="{$cfdi->subtotal}">
            <cfdi:Impuestos>
                <cfdi:Traslados>
                    <cfdi:Traslado Base="{$cfdi->subtotal}" Impuesto="002" TipoFactor="Tasa" TasaOCuota="0.160000" Importe="{$cfdi->iva_trasladado}"/>
                </cfdi:Traslados>
            </cfdi:Impuestos>
        </cfdi:Concepto>
    </cfdi:Conceptos>
    <cfdi:Complemento>
        <tfd:TimbreFiscalDigital xmlns:tfd="http://www.sat.gob.mx/TimbreFiscalDigital"
            UUID="{$cfdi->uuid}" FechaTimbrado="{$cfdi->fecha_emision->format('Y-m-d\TH:i:s')}"
            RfcProvCertif="SAT970701NN3" SelloCFD="demo_sello_cfd..." NoCertificadoSAT="00001000000504465028"/>
    </cfdi:Complemento>
</cfdi:Comprobante>
XML;

    return response($xml, 200, [
        'Content-Type' => 'application/xml',
        'Content-Disposition' => "attachment; filename=\"CFDI-{$cfdi->uuid}.xml\"",
    ]);
})->name('cfdi.xml');

Route::middleware('auth')->group(function () {
    Route::post('/theme/front', function (Request $request) {
        $validated = $request->validate([
            'theme' => ['required', 'string', 'in:light,dark,system'],
        ]);

        $request->user()->update(['theme_front' => $validated['theme']]);

        return response()->json(['theme_front' => $validated['theme']]);
    })->name('theme.front.update');

    Route::post('/theme/back', function (Request $request) {
        $validated = $request->validate([
            'theme' => ['required', 'string', 'in:light,dark,system'],
        ]);

        $request->user()->update(['theme_back' => $validated['theme']]);

        return response()->json(['theme_back' => $validated['theme']]);
    })->name('theme.back.update');
});

// Descarga y vista imprimible de documentos fiscales SAT (solo última versión solicitada por usuario)
Route::middleware('auth')->group(function () {
    Route::get('/documentos-fiscales/{tipo}/descargar/{folio}', [DocumentoFiscalController::class, 'descargar'])
        ->name('documentos-fiscales.descargar');

    Route::get('/documentos-fiscales/{tipo}/vista/{folio}', [DocumentoFiscalController::class, 'vista'])
        ->name('documentos-fiscales.vista');
});
