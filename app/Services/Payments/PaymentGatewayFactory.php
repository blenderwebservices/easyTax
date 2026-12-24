<?php

namespace App\Services\Payments;

use App\Contracts\PaymentGatewayInterface;
use InvalidArgumentException;

class PaymentGatewayFactory
{
    public function __construct(
        private readonly StripeGateway $stripe,
        private readonly MercadoPagoGateway $mercadoPago,
    ) {}

    /**
     * @return array<string, PaymentGatewayInterface>
     */
    public function enabledGateways(): array
    {
        $enabled = [];

        if ($this->stripe->isEnabled()) {
            $enabled['stripe'] = $this->stripe;
        }

        if ($this->mercadoPago->isEnabled()) {
            $enabled['mercadopago'] = $this->mercadoPago;
        }

        return $enabled;
    }

    public function make(string $provider): PaymentGatewayInterface
    {
        $gateway = match ($provider) {
            'stripe' => $this->stripe,
            'mercadopago' => $this->mercadoPago,
            default => throw new InvalidArgumentException("Pasarela no soportada: {$provider}"),
        };

        if (! $gateway->isEnabled()) {
            throw new InvalidArgumentException("La pasarela {$provider} está deshabilitada.");
        }

        return $gateway;
    }
}
