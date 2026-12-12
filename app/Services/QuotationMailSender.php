<?php

namespace App\Services;

use App\Mail\QuotationMail;
use App\Models\Quotation;
use RuntimeException;

class QuotationMailSender
{
    public function send(Quotation $quotation, string $recipientEmail, array $ccEmails = []): void
    {
        [$mailer, $fromAddress, $fromName] = TenantSmtpMailer::make(
            'tenant_quotation_smtp',
            'Configure and save this company\'s SMTP settings before sending quotations.'
        );

        $message = $mailer->to($recipientEmail);
        if ($ccEmails !== []) {
            $message->cc($ccEmails);
        }
        $message->send((new QuotationMail($quotation))->from($fromAddress, $fromName));
    }
}
