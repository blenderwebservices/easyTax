<?php

namespace App\Services\Invoicing;

use App\Contracts\InvoicingProviderInterface;
use App\Models\Invoice;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Throwable;

class ManualInvoicingProvider implements InvoicingProviderInterface
{
    private const DISK = 'local';

    public function getDriverName(): string
    {
        return 'manual';
    }

    /**
     * Attach admin-uploaded XML & PDF, mark invoice as issued, and email the customer.
     *
     * @param  array{sat_uuid: string, xml_contents: string, pdf_contents: string, series?: ?string, folio?: ?string}  $payload
     */
    public function issue(Invoice $invoice, array $payload = []): Invoice
    {
        $xmlPath = "invoices/users/{$invoice->user_id}/{$invoice->id}.xml";
        $pdfPath = "invoices/users/{$invoice->user_id}/{$invoice->id}.pdf";

        $disk = Storage::disk(self::DISK);
        $disk->put($xmlPath, $payload['xml_contents']);
        $disk->put($pdfPath, $payload['pdf_contents']);

        $invoice->update([
            'status' => Invoice::STATUS_ISSUED,
            'sat_uuid' => strtolower(trim($payload['sat_uuid'])),
            'series' => $payload['series'] ?? null,
            'folio' => $payload['folio'] ?? null,
            'xml_path' => $xmlPath,
            'pdf_path' => $pdfPath,
            'issued_at' => now(),
            'error_message' => null,
        ]);

        $invoice->refresh();

        $this->sendIssuedEmail($invoice);

        return $invoice;
    }

    private function sendIssuedEmail(Invoice $invoice): void
    {
        if (empty($invoice->billing_email_snapshot)) {
            return;
        }

        $disk = Storage::disk(self::DISK);

        try {
            Mail::raw(
                "Tu factura CFDI 4.0 (UUID: {$invoice->sat_uuid}) por \${$invoice->total_mxn} MXN ha sido emitida. Adjuntamos el XML y PDF correspondientes.",
                function ($message) use ($invoice, $disk): void {
                    $message->to($invoice->billing_email_snapshot)
                        ->subject("easyTax: Factura CFDI 4.0 Emitida ({$invoice->rfc_snapshot})");

                    if ($invoice->xml_path && $disk->exists($invoice->xml_path)) {
                        $message->attachData($disk->get($invoice->xml_path), "CFDI-{$invoice->sat_uuid}.xml", [
                            'mime' => 'application/xml',
                        ]);
                    }

                    if ($invoice->pdf_path && $disk->exists($invoice->pdf_path)) {
                        $message->attachData($disk->get($invoice->pdf_path), "CFDI-{$invoice->sat_uuid}.pdf", [
                            'mime' => 'application/pdf',
                        ]);
                    }
                }
            );
        } catch (Throwable $e) {
            Log::warning('No se pudo enviar el correo con la factura emitida.', [
                'invoice_id' => $invoice->id,
                'error' => $e->getMessage(),
            ]);
        }
    }
}
