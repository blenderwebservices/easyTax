<?php

namespace Tests\Feature;

use App\Filament\Pages\MisPagos;
use App\Livewire\Auth\RegisterOnboarding;
use App\Livewire\Checkout\PlanCheckout;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\Taxpayer;
use App\Models\User;
use App\Services\Invoicing\ManualInvoicingProvider;
use App\Services\SatCatalogsService;
use Database\Seeders\PlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class SubscriptionsAndBillingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(PlanSeeder::class);
        Storage::fake('local');
    }

    public function test_landing_displays_all_four_plans_with_emprendedor_popular(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Personal');
        $response->assertSee('Emprendedor');
        $response->assertSee('Más popular');
        $response->assertSee('Profesional');
        $response->assertSee('Despacho');
        $response->assertSee(route('register', ['plan' => 'emprendedor']), false);
    }

    public function test_onboarding_registers_user_creates_primary_taxpayer_and_redirects_to_checkout(): void
    {
        Livewire::test(RegisterOnboarding::class, ['plan' => 'emprendedor'])
            ->set('email', 'nuevo@easytax.mx')
            ->set('rfc', 'peaj890521xxx')
            ->set('name', 'Carlos Ruiz')
            ->set('phone', '5512345678')
            ->set('country', 'México')
            ->set('profile_type', 'taxpayer')
            ->set('password', 'SecretPass2026!')
            ->set('password_confirmation', 'SecretPass2026!')
            ->set('terms', true)
            ->call('register')
            ->assertRedirect(route('checkout.index', ['plan' => 'emprendedor']));

        $user = User::where('email', 'nuevo@easytax.mx')->firstOrFail();
        $this->assertEquals('PEAJ890521XXX', $user->rfc);
        $this->assertEquals('taxpayer', $user->profile_type);
        $this->assertDatabaseHas('taxpayers', [
            'owner_user_id' => $user->id,
            'rfc' => 'PEAJ890521XXX',
        ]);
    }

    public function test_sat_catalogs_filter_regimes_by_rfc_length_and_usos_cfdi(): void
    {
        $catalogs = app(SatCatalogsService::class);

        $moral = $catalogs->getRegimenesForRfc('AAA010101AAA');
        $this->assertArrayHasKey('601', $moral);
        $this->assertArrayNotHasKey('612', $moral);

        $fisica = $catalogs->getRegimenesForRfc('PEAJ890521XXX');
        $this->assertArrayHasKey('612', $fisica);
        $this->assertArrayNotHasKey('601', $fisica);

        $usos = $catalogs->getUsosCfdiForRegimen('612');
        $this->assertArrayHasKey('G03', $usos);
    }

    public function test_checkout_reflects_enabled_payment_gateways_from_config(): void
    {
        $user = User::factory()->create(['rfc' => 'PEAJ890521XXX']);

        config()->set('payments.stripe.enabled', true);
        config()->set('payments.mercadopago.enabled', false);

        Livewire::actingAs($user)
            ->test(PlanCheckout::class, ['plan' => 'emprendedor'])
            ->assertSee('Tarjeta (Stripe)')
            ->assertDontSee('Mercado Pago');

        config()->set('payments.stripe.enabled', false);
        config()->set('payments.mercadopago.enabled', true);

        Livewire::actingAs($user)
            ->test(PlanCheckout::class, ['plan' => 'emprendedor'])
            ->assertSee('Mercado Pago')
            ->assertDontSee('Tarjeta (Stripe)');
    }

    public function test_stripe_webhook_verifies_signature_activates_subscription_and_creates_invoice_idempotently(): void
    {
        Mail::fake();
        config()->set('payments.stripe.enabled', true);
        config()->set('payments.stripe.webhook_secret', 'whsec_test_secret');

        $user = User::factory()->create(['rfc' => 'PEAJ890521XXX']);
        $plan = Plan::where('slug', 'emprendedor')->firstOrFail();
        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => Subscription::STATUS_PENDING_PAYMENT,
            'payment_provider' => 'stripe',
        ]);

        $payload = json_encode([
            'type' => 'checkout.session.completed',
            'data' => [
                'object' => [
                    'id' => 'cs_test_123',
                    'payment_intent' => 'pi_test_999',
                    'customer' => 'cus_123',
                    'subscription' => 'sub_123',
                    'amount_total' => 299000,
                    'metadata' => [
                        'subscription_id' => (string) $subscription->id,
                        'invoice_snapshot' => json_encode([
                            'rfc' => 'PEAJ890521XXX',
                            'legal_name' => 'JUAN PEREZ',
                            'postal_code' => '06600',
                            'tax_regime_code' => '612',
                            'cfdi_use_code' => 'G03',
                            'billing_email' => 'facturas@easytax.mx',
                        ]),
                    ],
                ],
            ],
        ]);

        $timestamp = time();
        $sig = hash_hmac('sha256', "{$timestamp}.{$payload}", 'whsec_test_secret');
        $header = "t={$timestamp},v1={$sig}";

        // Invalid signature rejected
        $this->call('POST', route('webhooks.stripe'), [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => 't=123,v1=bad',
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertStatus(400);

        // Valid signature activates subscription & creates pending invoice
        $this->call('POST', route('webhooks.stripe'), [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => $header,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        // Duplicate webhook delivery stays idempotent
        $this->call('POST', route('webhooks.stripe'), [], [], [], [
            'HTTP_STRIPE_SIGNATURE' => $header,
            'CONTENT_TYPE' => 'application/json',
        ], $payload)->assertOk();

        $subscription->refresh();
        $this->assertEquals(Subscription::STATUS_ACTIVE, $subscription->status);
        $this->assertTrue($subscription->isActive());
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseHas('invoices', [
            'user_id' => $user->id,
            'status' => Invoice::STATUS_PENDING_ISSUE,
            'rfc_snapshot' => 'PEAJ890521XXX',
        ]);
    }

    public function test_mercadopago_webhook_handles_pending_and_approved_payments(): void
    {
        config()->set('payments.mercadopago.enabled', true);
        config()->set('payments.mercadopago.access_token', 'mp_test_token');

        $user = User::factory()->create(['rfc' => 'PEAJ890521XXX']);
        $plan = Plan::where('slug', 'personal')->firstOrFail();
        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => Subscription::STATUS_PENDING_PAYMENT,
            'payment_provider' => 'mercadopago',
        ]);

        Http::fake([
            'https://api.mercadopago.com/v1/payments/mp_pending_1' => Http::response([
                'id' => 'mp_pending_1',
                'status' => 'pending',
                'transaction_amount' => 1190.00,
                'external_reference' => (string) $subscription->id,
            ], 200),
            'https://api.mercadopago.com/v1/payments/mp_approved_1' => Http::response([
                'id' => 'mp_approved_1',
                'status' => 'approved',
                'transaction_amount' => 1190.00,
                'external_reference' => (string) $subscription->id,
            ], 200),
        ]);

        $this->postJson(route('webhooks.mercadopago'), ['data' => ['id' => 'mp_pending_1']])->assertOk();
        $this->assertEquals(Subscription::STATUS_PENDING_PAYMENT, $subscription->fresh()->status);

        $this->postJson(route('webhooks.mercadopago'), ['data' => ['id' => 'mp_approved_1']])->assertOk();
        $this->assertEquals(Subscription::STATUS_ACTIVE, $subscription->fresh()->status);
    }

    public function test_multi_rfc_quota_enforces_plan_limit_regardless_of_profile_type(): void
    {
        $user = User::factory()->create(['profile_type' => 'taxpayer']);
        $plan = Plan::where('slug', 'emprendedor')->firstOrFail(); // max 5 RFCs

        Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'status' => Subscription::STATUS_ACTIVE,
            'starts_at' => now(),
            'ends_at' => now()->addYear(),
        ]);

        for ($i = 1; $i <= 5; $i++) {
            $this->assertTrue($user->canAddTaxpayer());
            Taxpayer::create([
                'owner_user_id' => $user->id,
                'rfc' => "PEAJ89052{$i}XX{$i}",
                'razon_social' => "EMPRESA {$i}",
                'is_active' => true,
            ]);
        }

        // 6th RFC must be blocked
        $this->assertFalse($user->canAddTaxpayer());
        $this->assertFalse($user->can('create', Taxpayer::class));
    }

    public function test_calendar_month_invoice_window_and_manual_issue_flow(): void
    {
        Mail::fake();
        $user = User::factory()->create(['rfc' => 'PEAJ890521XXX']);

        $currentMonthPayment = Payment::create([
            'user_id' => $user->id,
            'payment_provider' => 'mercadopago',
            'provider_payment_id' => 'pay_curr_1',
            'amount_mxn' => 2990.00,
            'status' => Payment::STATUS_APPROVED,
            'paid_at' => now(),
        ]);

        $lastMonthPayment = Payment::create([
            'user_id' => $user->id,
            'payment_provider' => 'mercadopago',
            'provider_payment_id' => 'pay_old_1',
            'amount_mxn' => 2990.00,
            'status' => Payment::STATUS_APPROVED,
            'paid_at' => now()->subMonthNoOverflow(),
        ]);

        $this->assertTrue($currentMonthPayment->canRequestInvoice());
        $this->assertFalse($lastMonthPayment->canRequestInvoice());

        Livewire::actingAs($user)
            ->test(MisPagos::class)
            ->call('abrirSolicitudFactura', $currentMonthPayment->id)
            ->set('rfc', 'PEAJ890521XXX')
            ->set('legal_name', 'JUAN PEREZ')
            ->set('postal_code', '06600')
            ->set('tax_regime_code', '612')
            ->set('cfdi_use_code', 'G03')
            ->set('billing_email', 'cliente@easytax.mx')
            ->call('enviarSolicitudFactura')
            ->assertHasNoErrors();

        $invoice = Invoice::where('payment_id', $currentMonthPayment->id)->firstOrFail();
        $this->assertEquals(Invoice::STATUS_PENDING_ISSUE, $invoice->status);

        app(ManualInvoicingProvider::class)->issue($invoice, [
            'sat_uuid' => 'aaaaaaaa-bbbb-4ccc-8ddd-eeeeeeeeeeee',
            'series' => 'F',
            'folio' => '100',
            'xml_contents' => '<xml>timbrado</xml>',
            'pdf_contents' => '%PDF-1.4 fake',
        ]);

        $invoice->refresh();
        $this->assertEquals(Invoice::STATUS_ISSUED, $invoice->status);
        Storage::disk('local')->assertExists($invoice->xml_path);
        Storage::disk('local')->assertExists($invoice->pdf_path);

        $this->actingAs($user)->get(route('invoices.download.xml', ['invoice' => $invoice->id]))->assertOk();
        $this->actingAs($user)->get(route('invoices.download.pdf', ['invoice' => $invoice->id]))->assertOk();

        $otherUser = User::factory()->create();
        $this->actingAs($otherUser)->get(route('invoices.download.xml', ['invoice' => $invoice->id]))->assertForbidden();
    }
}
