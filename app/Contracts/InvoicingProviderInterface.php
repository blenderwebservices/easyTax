<?php

namespace App\Contracts;

use App\Models\Invoice;

interface InvoicingProviderInterface
{
    public function getDriverName(): string;

    /**
     * Issue an invoice (either automatically via PAC or manually from uploaded XML/PDF).
     *
     * @param  array<string, mixed>  $payload
     */
    public function issue(Invoice $invoice, array $payload = []): Invoice;
}
