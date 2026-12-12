<?php

namespace App\Services;

use App\Mail\InvoiceMail;
use App\Models\Invoice;
use RuntimeException;

class InvoiceMailSender
{
    public function send(Invoice $invoice, string $recipientEmail, array $ccEmails = []): void
    {
        [$mailer, $fromAddress, $fromName] = TenantSmtpMailer::make(
            'tenant_invoice_smtp',
            'Configure and save this company\'s SMTP settings before sending invoices.'
        );

        $message = $mailer->to($recipientEmail);
        if ($ccEmails !== []) {
            $message->cc($ccEmails);
        }
        $message->send((new InvoiceMail($invoice))->from($fromAddress, $fromName));

        // Remember when (and to whom) this invoice was last emailed.
        try {
            $invoice->forceFill([
                'last_emailed_at' => now(),
                'last_emailed_to' => $recipientEmail,
            ])->saveQuietly();
        } catch (\Throwable $e) {
            logger()->warning('Could not save invoice email log: ' . $e->getMessage());
        }
    }
}
