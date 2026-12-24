<?php

namespace App\Services\Payments;

use App\Models\Invoice;
use App\Models\Payment;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SubscriptionActivationService
{
    /**
     * Idempotently record an approved payment, activate or renew the subscription,
     * and create a pending invoice if requested at checkout.
     *
     * @param  array<string, mixed>  $rawPayload
     * @param  array<string, string>|null  $invoiceSnapshot
     */
    public function activateApprovedPayment(
        User $user,
        Subscription $subscription,
        string $provider,
        string $providerPaymentId,
        float $amountMxn,
        array $rawPayload = [],
        ?array $invoiceSnapshot = null,
    ): Payment {
        $payment = Payment::firstOrCreate(
            [
                'payment_provider' => $provider,
                'provider_payment_id' => $providerPaymentId,
            ],
            [
                'user_id' => $user->id,
                'subscription_id' => $subscription->id,
                'amount_mxn' => $amountMxn,
                'currency' => 'MXN',
                'status' => Payment::STATUS_APPROVED,
                'paid_at' => now(),
                'raw_payload_json' => $rawPayload,
            ]
        );

        if ($payment->status !== Payment::STATUS_APPROVED) {
            $payment->update([
                'status' => Payment::STATUS_APPROVED,
                'paid_at' => $payment->paid_at ?? now(),
                'raw_payload_json' => $rawPayload ?: $payment->raw_payload_json,
            ]);
        }

        $startsAt = $subscription->starts_at ?? now();
        $baseEnd = ($subscription->ends_at && $subscription->ends_at->isFuture())
            ? $subscription->ends_at
            : now();

        $subscription->update([
            'status' => Subscription::STATUS_ACTIVE,
            'payment_provider' => $provider,
            'starts_at' => $startsAt,
            'ends_at' => $baseEnd->copy()->addYear(),
        ]);

        if ($invoiceSnapshot !== null && ! $payment->invoice()->exists()) {
            $this->createPendingInvoice($payment, $user, $invoiceSnapshot);
        }

        return $payment;
    }

    /**
     * Record a pending payment (e.g. OXXO or SPEI awaiting accreditation).
     *
     * @param  array<string, mixed>  $rawPayload
     */
    public function recordPendingPayment(
        User $user,
        Subscription $subscription,
        string $provider,
        string $providerPaymentId,
        float $amountMxn,
        array $rawPayload = [],
    ): Payment {
        $payment = Payment::updateOrCreate(
            [
                'payment_provider' => $provider,
                'provider_payment_id' => $providerPaymentId,
            ],
            [
                'user_id' => $user->id,
                'subscription_id' => $subscription->id,
                'amount_mxn' => $amountMxn,
                'currency' => 'MXN',
                'status' => Payment::STATUS_PENDING,
                'raw_payload_json' => $rawPayload,
            ]
        );

        $subscription->update([
            'status' => Subscription::STATUS_PENDING_PAYMENT,
            'payment_provider' => $provider,
        ]);

        return $payment;
    }

    /**
     * Create an immutable billing snapshot invoice for a paid payment.
     *
     * @param  array<string, string>  $snapshot
     */
    public function createPendingInvoice(Payment $payment, User $user, array $snapshot): Invoice
    {
        $total = round((float) $payment->amount_mxn, 2);
        $subtotal = round($total / 1.16, 2);
        $iva = round($total - $subtotal, 2);

        $invoice = Invoice::create([
            'payment_id' => $payment->id,
            'user_id' => $user->id,
            'status' => Invoice::STATUS_PENDING_ISSUE,
            'rfc_snapshot' => strtoupper(trim($snapshot['rfc'])),
            'legal_name_snapshot' => strtoupper(trim($snapshot['legal_name'])),
            'postal_code_snapshot' => trim($snapshot['postal_code']),
            'tax_regime_snapshot' => $snapshot['tax_regime_code'],
            'cfdi_use_snapshot' => $snapshot['cfdi_use_code'] ?? 'G03',
            'billing_email_snapshot' => $snapshot['billing_email'],
            'subtotal_mxn' => $subtotal,
            'iva_mxn' => $iva,
            'total_mxn' => $total,
        ]);

        $adminEmail = config('payments.invoicing.admin_email');
        if (! empty($adminEmail)) {
            try {
                Mail::raw(
                    "Nueva solicitud de factura CFDI 4.0 (#{$invoice->id}) para {$invoice->rfc_snapshot} ({$invoice->legal_name_snapshot}) por \${$invoice->total_mxn} MXN.",
                    function ($message) use ($adminEmail, $invoice): void {
                        $message->to($adminEmail)
                            ->subject("easyTax: Nueva solicitud de factura CFDI 4.0 (#{$invoice->id})");
                    }
                );
            } catch (Throwable $e) {
                Log::warning('No se pudo enviar correo de notificación al admin por factura pendiente.', [
                    'invoice_id' => $invoice->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $invoice;
    }
}
