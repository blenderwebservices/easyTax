<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGatewayInterface;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class StripeGateway implements PaymentGatewayInterface
{
    public function __construct(
        private readonly SubscriptionActivationService $activationService,
    ) {}

    public function getName(): string
    {
        return 'stripe';
    }

    public function isEnabled(): bool
    {
        return (bool) config('payments.stripe.enabled');
    }

    public function createCheckoutSession(
        User $user,
        Plan $plan,
        Subscription $subscription,
        array $options = []
    ): string {
        $secret = config('payments.stripe.secret');
        if (empty($secret)) {
            throw new RuntimeException('Stripe no está configurado (falta STRIPE_SECRET).');
        }

        $unitAmountCents = (int) round((float) $plan->price_annual_mxn * 100);
        $successUrl = $options['success_url'] ?? url('/admin?checkout=success');
        $cancelUrl = $options['cancel_url'] ?? url('/checkout?plan='.$plan->slug.'&cancelled=1');

        $payload = [
            'mode' => 'subscription',
            'customer_email' => $user->email,
            'success_url' => $successUrl,
            'cancel_url' => $cancelUrl,
            'client_reference_id' => (string) $subscription->id,
            'metadata[user_id]' => (string) $user->id,
            'metadata[subscription_id]' => (string) $subscription->id,
            'metadata[plan_slug]' => $plan->slug,
            'line_items[0][quantity]' => 1,
            'line_items[0][price_data][currency]' => 'mxn',
            'line_items[0][price_data][unit_amount]' => $unitAmountCents,
            'line_items[0][price_data][recurring][interval]' => 'year',
            'line_items[0][price_data][product_data][name]' => "easyTax Plan {$plan->name} (Hasta {$plan->max_rfcs} RFCs)",
        ];

        if (! empty($options['invoice_snapshot'])) {
            $payload['metadata[invoice_snapshot]'] = json_encode($options['invoice_snapshot']);
        }

        $response = Http::asForm()
            ->withToken($secret)
            ->post('https://api.stripe.com/v1/checkout/sessions', $payload);

        if (! $response->successful()) {
            throw new RuntimeException('Error al crear sesión de pago en Stripe: '.$response->body());
        }

        $url = $response->json('url');
        if (empty($url)) {
            throw new RuntimeException('Stripe no devolvió URL de checkout.');
        }

        return $url;
    }

    public function handleWebhook(Request $request): array
    {
        $payload = $request->getContent();
        $signatureHeader = (string) $request->header('Stripe-Signature', '');
        $secret = (string) config('payments.stripe.webhook_secret', '');

        if ($secret !== '' && ! $this->isValidSignature($payload, $signatureHeader, $secret)) {
            throw new RuntimeException('Firma de webhook Stripe inválida.');
        }

        $event = json_decode($payload, true);
        if (! is_array($event)) {
            return ['handled' => false];
        }

        $type = $event['type'] ?? '';
        $object = $event['data']['object'] ?? [];

        if ($type === 'checkout.session.completed') {
            $subscriptionId = $object['metadata']['subscription_id'] ?? $object['client_reference_id'] ?? null;
            $subscription = $subscriptionId ? Subscription::with('user')->find($subscriptionId) : null;

            if ($subscription && $subscription->user) {
                $subscription->update([
                    'provider_customer_id' => $object['customer'] ?? $subscription->provider_customer_id,
                    'provider_subscription_id' => $object['subscription'] ?? $subscription->provider_subscription_id,
                ]);

                $invoiceSnapshot = null;
                if (! empty($object['metadata']['invoice_snapshot'])) {
                    $decoded = json_decode((string) $object['metadata']['invoice_snapshot'], true);
                    if (is_array($decoded)) {
                        $invoiceSnapshot = $decoded;
                    }
                }

                $amountMxn = ((float) ($object['amount_total'] ?? 0)) / 100;
                $providerPaymentId = (string) ($object['payment_intent'] ?? $object['id'] ?? uniqid('stripe_'));

                $this->activationService->activateApprovedPayment(
                    $subscription->user,
                    $subscription,
                    'stripe',
                    $providerPaymentId,
                    $amountMxn > 0 ? $amountMxn : (float) ($subscription->plan?->price_annual_mxn ?? 0),
                    $event,
                    $invoiceSnapshot
                );
            }

            return ['handled' => true, 'event' => $type, 'status' => 'active'];
        }

        if ($type === 'invoice.paid') {
            $providerSubId = $object['subscription'] ?? null;
            $subscription = $providerSubId
                ? Subscription::with('user', 'plan')->where('provider_subscription_id', $providerSubId)->first()
                : null;

            if ($subscription && $subscription->user) {
                $amountMxn = ((float) ($object['amount_paid'] ?? 0)) / 100;
                $this->activationService->activateApprovedPayment(
                    $subscription->user,
                    $subscription,
                    'stripe',
                    (string) ($object['payment_intent'] ?? $object['id'] ?? uniqid('stripe_inv_')),
                    $amountMxn,
                    $event
                );
            }

            return ['handled' => true, 'event' => $type, 'status' => 'active'];
        }

        if ($type === 'invoice.payment_failed') {
            $providerSubId = $object['subscription'] ?? null;
            if ($providerSubId) {
                Subscription::where('provider_subscription_id', $providerSubId)
                    ->update(['status' => Subscription::STATUS_PAST_DUE]);
            }

            return ['handled' => true, 'event' => $type, 'status' => Subscription::STATUS_PAST_DUE];
        }

        if ($type === 'customer.subscription.deleted') {
            $providerSubId = $object['id'] ?? null;
            if ($providerSubId) {
                Subscription::where('provider_subscription_id', $providerSubId)
                    ->update(['status' => Subscription::STATUS_CANCELED]);
            }

            return ['handled' => true, 'event' => $type, 'status' => Subscription::STATUS_CANCELED];
        }

        return ['handled' => false, 'event' => $type];
    }

    private function isValidSignature(string $payload, string $header, string $secret): bool
    {
        if ($header === '') {
            return false;
        }

        $parts = [];
        foreach (explode(',', $header) as $segment) {
            if (str_contains($segment, '=')) {
                [$k, $v] = explode('=', trim($segment), 2);
                $parts[$k] = $v;
            }
        }

        if (empty($parts['t']) || empty($parts['v1'])) {
            return false;
        }

        $expected = hash_hmac('sha256', "{$parts['t']}.{$payload}", $secret);

        return hash_equals($expected, $parts['v1']);
    }
}
