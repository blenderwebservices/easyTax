<?php

namespace App\Livewire\Checkout;

use App\Models\BillingProfile;
use App\Models\Plan;
use App\Models\Subscription;
use App\Services\Payments\PaymentGatewayFactory;
use App\Services\SatCatalogsService;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

#[Layout('layouts.public', ['title' => 'Checkout y Facturación — easyTax'])]
class PlanCheckout extends Component
{
    #[Url]
    public string $plan = 'emprendedor';

    public string $selectedGateway = '';

    // Invoice CFDI 4.0 request fields
    public bool $requireInvoice = false;

    public bool $saveBillingProfile = true;

    public string $billingRfc = '';

    public string $billingLegalName = '';

    public string $billingPostalCode = '';

    public string $billingTaxRegime = '';

    public string $billingCfdiUse = 'G03';

    public string $billingEmail = '';

    public ?string $errorMessage = null;

    public function mount(PaymentGatewayFactory $gatewayFactory, SatCatalogsService $catalogs): void
    {
        $user = Auth::user();
        $enabled = array_keys($gatewayFactory->enabledGateways());
        $this->selectedGateway = $enabled[0] ?? '';

        if (! Plan::active()->where('slug', $this->plan)->exists()) {
            $this->plan = Plan::active()->where('is_popular', true)->value('slug') ?? 'personal';
        }

        if ($user) {
            $defaultBilling = $user->billingProfiles()->where('is_default', true)->first();
            $this->billingRfc = strtoupper($defaultBilling?->rfc ?? $user->rfc ?? '');
            $this->billingLegalName = strtoupper($defaultBilling?->legal_name ?? $user->razon_social ?? $user->name ?? '');
            $this->billingPostalCode = $defaultBilling?->postal_code ?? $user->codigo_postal ?? '';
            $this->billingEmail = $defaultBilling?->billing_email ?? $user->email ?? '';
            $this->billingCfdiUse = $defaultBilling?->cfdi_use_code ?? 'G03';

            $regimenes = $catalogs->getRegimenesForRfc($this->billingRfc);
            $this->billingTaxRegime = $defaultBilling?->tax_regime_code
                ?? (array_key_exists('612', $regimenes) ? '612' : (array_key_first($regimenes) ?? ''));
        }
    }

    public function updatedBillingRfc(SatCatalogsService $catalogs): void
    {
        $this->billingRfc = strtoupper(trim($this->billingRfc));
        $regimenes = $catalogs->getRegimenesForRfc($this->billingRfc);

        if (! array_key_exists($this->billingTaxRegime, $regimenes)) {
            $this->billingTaxRegime = (string) (array_key_first($regimenes) ?? '');
            $this->updatedBillingTaxRegime($catalogs);
        }
    }

    public function updatedBillingTaxRegime(SatCatalogsService $catalogs): void
    {
        $usos = $catalogs->getUsosCfdiForRegimen($this->billingTaxRegime);
        if (! array_key_exists($this->billingCfdiUse, $usos)) {
            $this->billingCfdiUse = array_key_exists('G03', $usos)
                ? 'G03'
                : (string) (array_key_first($usos) ?? 'G03');
        }
    }

    public function proceedToPayment(PaymentGatewayFactory $gatewayFactory, SatCatalogsService $catalogs): mixed
    {
        $this->errorMessage = null;
        $user = Auth::user();
        $planModel = Plan::active()->where('slug', $this->plan)->firstOrFail();

        if (! array_key_exists($this->selectedGateway, $gatewayFactory->enabledGateways())) {
            $this->errorMessage = 'Selecciona una pasarela de pago habilitada.';

            return null;
        }

        $invoiceSnapshot = null;

        if ($this->requireInvoice) {
            $this->billingRfc = strtoupper(preg_replace('/[\s-]+/', '', $this->billingRfc) ?? '');
            $this->billingLegalName = strtoupper(trim($this->billingLegalName));

            $this->validate([
                'billingRfc' => [
                    'required',
                    'string',
                    'min:12',
                    'max:13',
                    function (string $attribute, mixed $value, \Closure $fail) use ($catalogs): void {
                        if (! $catalogs->isValidRfcFormat((string) $value)) {
                            $fail('El RFC debe tener formato oficial SAT (12 caracteres Moral o 13 Física).');
                        }
                    },
                ],
                'billingLegalName' => ['required', 'string', 'max:255'],
                'billingPostalCode' => ['required', 'regex:/^[0-9]{5}$/'],
                'billingTaxRegime' => ['required', 'string'],
                'billingCfdiUse' => ['required', 'string'],
                'billingEmail' => ['required', 'email', 'max:255'],
            ], [
                'billingPostalCode.regex' => 'El código postal fiscal debe tener exactamente 5 dígitos numéricos.',
            ]);

            $invoiceSnapshot = [
                'rfc' => $this->billingRfc,
                'legal_name' => $this->billingLegalName,
                'postal_code' => $this->billingPostalCode,
                'tax_regime_code' => $this->billingTaxRegime,
                'cfdi_use_code' => $this->billingCfdiUse,
                'billing_email' => $this->billingEmail,
            ];

            if ($this->saveBillingProfile && $user) {
                BillingProfile::updateOrCreate(
                    ['user_id' => $user->id, 'rfc' => $this->billingRfc],
                    array_merge($invoiceSnapshot, ['is_default' => true])
                );
            }
        }

        $subscription = Subscription::create([
            'user_id' => $user->id,
            'plan_id' => $planModel->id,
            'status' => Subscription::STATUS_PENDING_PAYMENT,
            'payment_provider' => $this->selectedGateway,
        ]);

        try {
            $gateway = $gatewayFactory->make($this->selectedGateway);
            $redirectUrl = $gateway->createCheckoutSession($user, $planModel, $subscription, [
                'invoice_snapshot' => $invoiceSnapshot,
            ]);

            return $this->redirect($redirectUrl);
        } catch (Throwable $e) {
            $this->errorMessage = $e->getMessage();

            return null;
        }
    }

    public function render(PaymentGatewayFactory $gatewayFactory, SatCatalogsService $catalogs)
    {
        return view('livewire.checkout.plan-checkout', [
            'plans' => Plan::active()->get(),
            'selectedPlan' => Plan::active()->where('slug', $this->plan)->firstOrFail(),
            'enabledGateways' => $gatewayFactory->enabledGateways(),
            'regimenesOptions' => $catalogs->getRegimenesForRfc($this->billingRfc),
            'usosCfdiOptions' => $catalogs->getUsosCfdiForRegimen($this->billingTaxRegime),
        ]);
    }
}
