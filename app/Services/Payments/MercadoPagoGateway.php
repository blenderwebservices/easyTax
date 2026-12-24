<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MercadoPagoGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly SubscriptionActivationService $activationService,
    ) {}

    public function getName(): string
    {
        return 'mercadopago';
    }

    public function isEnabled(): bool
    {
        return (bool) config('payments.mercadopago.enabled');
    }

    public function createCheckoutSession(
        User $user,
        Plan $plan,
        Subscription $subscription,
        array $options = []
    ): string {
        $accessToken = config('payments.mercadopago.access_token');
        if (empty($accessToken)) {
            throw new RuntimeException('Mercado Pago no está configurado (falta MERCADOPAGO_ACCESS_TOKEN).');
        }

        $successUrl = $options['success_url'] ?? url('/admin?checkout=success');
        $pendingUrl = $options['pending_url'] ?? url('/checkout?plan='.$plan->slug.'&pending=1');
        $failureUrl = $options['cancel_url'] ?? url('/checkout?plan='.$plan->slug.'&cancelled=1');

        $metadata = [
            'user_id' => $user->id,
            'subscription_id' => $subscription->id,
            'plan_slug' => $plan->slug,
        ];

        if (! empty($options['invoice_snapshot'])) {
            $metadata['invoice_snapshot'] = $options['invoice_snapshot'];
        }

        $response = Http::withToken($accessToken)
            ->post('https://api.mercadopago.com/checkout/preferences', [
                'items' => [
                    [
                        'id' => $plan->slug,
                        'title' => "easyTax Plan {$plan->name} (Hasta {$plan->max_rfcs} RFCs - Anual)",
                        'quantity' => 1,
                        'currency_id' => 'MXN',
                        'unit_price' => (float) $plan->price_annual_mxn,
                    ],
                ],
                'payer' => [
                    'name' => $user->name,
                    'email' => $user->email,
                ],
                'external_reference' => (string) $subscription->id,
                'metadata' => $metadata,
                'back_urls' => [
                    'success' => $successUrl,
                    'pending' => $pendingUrl,
                    'failure' => $failureUrl,
                ],
                'auto_return' => 'approved',
                'notification_url' => route('webhooks.mercadopago'),
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Error al crear preferencia en Mercado Pago: '.$response->body());
        }

        $initPoint = $response->json('init_point') ?? $response->json('sandbox_init_point');
        if (empty($initPoint)) {
            throw new RuntimeException('Mercado Pago no devolvió URL de pago.');
        }

        return $initPoint;
    }

    public function handleWebhook(Request $request): array
    {
        $accessToken = config('payments.mercadopago.access_token');
        $paymentId = $request->input('data.id') ?? $request->input('id');

        if (empty($paymentId) || empty($accessToken)) {
            return ['handled' => false];
        }

        // Verify payment directly against Mercado Pago API
        $response = Http::withToken($accessToken)
            ->get("https://api.mercadopago.com/v1/payments/{$paymentId}");

        if (! $response->successful()) {
            return ['handled' => false];
        }

        $mpPayment = $response->json();
        if (! is_array($mpPayment)) {
            return ['handled' => false];
        }

        $subscriptionId = $mpPayment['external_reference']
            ?? $mpPayment['metadata']['subscription_id']
            ?? null;
        $subscription = $subscriptionId ? Subscription::with('user')->find($subscriptionId) : null;

        if (! $subscription || ! $subscription->user) {
            return ['handled' => false];
        }

        $mpStatus = (string) ($mpPayment['status'] ?? '');
        $amount = (float) ($mpPayment['transaction_amount'] ?? $subscription->plan?->price_annual_mxn ?? 0);

        if ($mpStatus === 'approved') {
            $invoiceSnapshot = $mpPayment['metadata']['invoice_snapshot'] ?? null;
            if (is_string($invoiceSnapshot)) {
                $invoiceSnapshot = json_decode($invoiceSnapshot, true);
            }

            $this->activationService->activateApprovedPayment(
                $subscription->user,
                $subscription,
                'mercadopago',
                (string) $paymentId,
                $amount,
                $mpPayment,
                is_array($invoiceSnapshot) ? $invoiceSnapshot : null
            );

            return ['handled' => true, 'status' => 'active'];
        }

        if (in_array($mpStatus, ['pending', 'in_process'], true)) {
            $this->activationService->recordPendingPayment(
                $subscription->user,
                $subscription,
                'mercadopago',
                (string) $paymentId,
                $amount,
                $mpPayment
            );

            return ['handled' => true, 'status' => Subscription::STATUS_PENDING_PAYMENT];
        }

        return ['handled' => true, 'status' => $mpStatus];
    }
}
