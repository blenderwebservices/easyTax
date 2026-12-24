<?php

namespace App\Contracts;

use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;

interface PaymentGatewayInterface
{
    public function getName(): string;

    public function isEnabled(): bool;

    /**
     * Create a checkout session/preference and return the redirect URL.
     *
     * @param  array<string, mixed>  $options
     */
    public function createCheckoutSession(
        User $user,
        Plan $plan,
        Subscription $subscription,
        array $options = []
    ): string;

    /**
     * Process an incoming webhook request from the provider.
     *
     * @return array{handled: bool, event?: string, status?: string}
     */
    public function handleWebhook(Request $request): array;
}
