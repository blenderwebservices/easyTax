<?php

namespace App\Filament\Pages;

use App\Models\BillingProfile;
use App\Models\Payment;
use App\Models\User;
use App\Services\Payments\SubscriptionActivationService;
use App\Services\SatCatalogsService;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Auth;
use UnitEnum;

class MisPagos extends Page
{
    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-credit-card';

    protected static ?string $navigationLabel = 'Facturación y Pagos';

    protected static ?string $title = 'Facturación y Pagos (CFDI 4.0)';

    protected static string|UnitEnum|null $navigationGroup = 'Configuración SAT';

    protected static ?int $navigationSort = 20;

    protected string $view = 'filament.pages.mis-pagos';

    public ?int $requestingPaymentId = null;

    public string $rfc = '';

    public string $legal_name = '';

    public string $postal_code = '';

    public string $tax_regime_code = '';

    public string $cfdi_use_code = 'G03';

    public string $billing_email = '';

    public bool $save_profile = true;

    public function abrirSolicitudFactura(int $paymentId, SatCatalogsService $catalogs): void
    {
        $user = Auth::user();
        if (! $user) {
            return;
        }

        $payment = Payment::where('user_id', $user->id)->findOrFail($paymentId);
        if (! $payment->canRequestInvoice()) {
            Notification::make()
                ->title('No es posible facturar este pago')
                ->body('El periodo para facturar este pago (mes calendario) ha concluido o ya cuenta con factura.')
                ->danger()
                ->send();

            return;
        }

        $profile = $user->billingProfiles()->where('is_default', true)->first();
        $this->requestingPaymentId = $payment->id;
        $this->rfc = strtoupper($profile?->rfc ?? $user->rfc ?? '');
        $this->legal_name = strtoupper($profile?->legal_name ?? $user->razon_social ?? $user->name ?? '');
        $this->postal_code = $profile?->postal_code ?? $user->codigo_postal ?? '';
        $this->billing_email = $profile?->billing_email ?? $user->email ?? '';
        $this->cfdi_use_code = $profile?->cfdi_use_code ?? 'G03';

        $regimenes = $catalogs->getRegimenesForRfc($this->rfc);
        $this->tax_regime_code = $profile?->tax_regime_code
            ?? (array_key_exists('612', $regimenes) ? '612' : (string) (array_key_first($regimenes) ?? ''));
    }

    public function updatedRfc(SatCatalogsService $catalogs): void
    {
        $this->rfc = strtoupper(trim($this->rfc));
        $regimenes = $catalogs->getRegimenesForRfc($this->rfc);
        if (! array_key_exists($this->tax_regime_code, $regimenes)) {
            $this->tax_regime_code = (string) (array_key_first($regimenes) ?? '');
        }
    }

    public function enviarSolicitudFactura(
        SatCatalogsService $catalogs,
        SubscriptionActivationService $activationService
    ): void {
        $user = Auth::user();
        if (! $user || ! $this->requestingPaymentId) {
            return;
        }

        $payment = Payment::where('user_id', $user->id)->findOrFail($this->requestingPaymentId);
        if (! $payment->canRequestInvoice()) {
            Notification::make()
                ->title('Periodo de facturación cerrado')
                ->body('El periodo para facturar este pago (mes calendario) ha concluido.')
                ->danger()
                ->send();

            $this->requestingPaymentId = null;

            return;
        }

        $this->rfc = strtoupper(preg_replace('/[\s-]+/', '', $this->rfc) ?? '');
        $this->legal_name = strtoupper(trim($this->legal_name));

        $this->validate([
            'rfc' => [
                'required',
                'string',
                'min:12',
                'max:13',
                function (string $attribute, mixed $value, \Closure $fail) use ($catalogs): void {
                    if (! $catalogs->isValidRfcFormat((string) $value)) {
                        $fail('El RFC debe tener formato válido del SAT (12 o 13 caracteres).');
                    }
                },
            ],
            'legal_name' => ['required', 'string', 'max:255'],
            'postal_code' => ['required', 'regex:/^[0-9]{5}$/'],
            'tax_regime_code' => ['required', 'string'],
            'cfdi_use_code' => ['required', 'string'],
            'billing_email' => ['required', 'email', 'max:255'],
        ]);

        $snapshot = [
            'rfc' => $this->rfc,
            'legal_name' => $this->legal_name,
            'postal_code' => $this->postal_code,
            'tax_regime_code' => $this->tax_regime_code,
            'cfdi_use_code' => $this->cfdi_use_code,
            'billing_email' => $this->billing_email,
        ];

        if ($this->save_profile) {
            BillingProfile::updateOrCreate(
                ['user_id' => $user->id, 'rfc' => $this->rfc],
                array_merge($snapshot, ['is_default' => true])
            );
        }

        $activationService->createPendingInvoice($payment, $user, $snapshot);
        $this->requestingPaymentId = null;

        Notification::make()
            ->title('Solicitud de Factura Registrada')
            ->body('Tu factura CFDI 4.0 está en proceso de emisión y se enviará a tu correo en cuanto quede timbrada.')
            ->success()
            ->send();
    }

    public function getViewData(): array
    {
        /** @var User|null $user */
        $user = Auth::user();
        $catalogs = app(SatCatalogsService::class);

        return [
            'user' => $user,
            'subscription' => $user?->activeSubscription(),
            'payments' => $user
                ? $user->payments()->with(['subscription.plan', 'invoice'])->latest('id')->get()
                : collect(),
            'regimenesOptions' => $catalogs->getRegimenesForRfc($this->rfc),
            'usosCfdiOptions' => $catalogs->getUsosCfdiForRegimen($this->tax_regime_code),
        ];
    }
}
